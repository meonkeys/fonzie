package com.adammonsen.fonzie

import android.app.Activity
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.net.Uri
import android.os.Handler
import android.os.Looper
import android.telephony.SmsManager
import java.io.File

/**
 * Sends outbox items through the phone's own SMS/MMS service. Android stores
 * the sent copy, so it shows up in the phone's messaging app (and then gets
 * uploaded like any other message).
 *
 * The result arrives later as a broadcast: SyncService passes it to [onSent].
 * Android doesn't always send one (seen: a retry it queued and then dropped),
 * so after [RESULT_TIMEOUT_MILLIS] we report a failure rather than wait forever.
 */
class Sender(private val context: Context, private val onResult: (Result) -> Unit) {
    class Result(val itemId: Long, val phoneId: String?, val error: String?)

    /** Multipart SMS report once per part; the item is done when every part has. */
    private class Pending(var partsLeft: Int, var phoneId: String? = null, var error: String? = null)

    private val pending = mutableMapOf<Long, Pending>()
    private val sms = context.getSystemService(SmsManager::class.java)
    private val main = Handler(Looper.getMainLooper())

    fun send(item: OutboxItem) {
        try {
            if (item.participants.size == 1 && item.attachments.isEmpty()) sendSms(item) else sendMms(item)
            main.postDelayed({ finish(item.id, "no result from the phone's SMS service; it may or may not have been sent") }, RESULT_TIMEOUT_MILLIS)
        } catch (e: Exception) {
            synchronized(pending) { pending.getOrPut(item.id) { Pending(0) } }
            finish(item.id, "couldn't send: ${e.message}")
        }
    }

    private fun sendSms(item: OutboxItem) {
        val parts = sms.divideMessage(item.body)
        synchronized(pending) { pending[item.id] = Pending(parts.size) }
        val intents = parts.map { sentIntent(item.id) }
        sms.sendMultipartTextMessage(item.participants.single(), null, parts, ArrayList(intents), null)
    }

    private fun sendMms(item: OutboxItem) {
        val parts = buildList {
            if (item.body.isNotEmpty()) add(MmsPdu.Part("text/plain", "text.txt", item.body.toByteArray()))
            item.attachments.forEachIndexed { i, a -> add(MmsPdu.Part(a.contentType, a.name ?: "part$i", a.data)) }
        }
        val pdu = MmsPdu.sendReq(item.participants, parts, transactionId = "T${System.currentTimeMillis()}")
        val file = File(context.cacheDir, "outbox-${item.id}.pdu").apply { writeBytes(pdu) }
        synchronized(pending) { pending[item.id] = Pending(1) }
        sms.sendMultimediaMessage(context, PduProvider.uriFor(file), null, null, sentIntent(item.id))
    }

    /** Called with each sent-result broadcast. */
    fun onSent(intent: Intent, resultCode: Int) {
        val itemId = intent.data?.schemeSpecificPart?.toLongOrNull() ?: return
        synchronized(pending) {
            val p = pending[itemId] ?: return
            p.partsLeft--
            if (resultCode != Activity.RESULT_OK) {
                val http = intent.getIntExtra(SmsManager.EXTRA_MMS_HTTP_STATUS, 0)
                p.error = "send failed (code $resultCode${if (http != 0) ", carrier HTTP $http" else ""})"
            }
            p.phoneId = p.phoneId ?: phoneIdOf(intent.getStringExtra("uri"))
            if (p.partsLeft > 0) return
        }
        finish(itemId)
    }

    /** Reports the item once, whichever comes first: its last result, a timeout, or an exception. */
    private fun finish(itemId: Long, error: String? = null) {
        val p = synchronized(pending) { pending.remove(itemId) } ?: return
        File(context.cacheDir, "outbox-$itemId.pdu").delete()
        onResult(Result(itemId, p.phoneId, p.error ?: error))
    }

    /**
     * Android treats two PendingIntents as the same one unless their action,
     * data, etc. differ: extras don't count. So the item ID goes in the data
     * URI. Otherwise a new item's callback could take over one Android still
     * holds for an older send (seen after an app restart).
     */
    private fun sentIntent(itemId: Long): PendingIntent = PendingIntent.getBroadcast(
        context, 0,
        Intent(ACTION_SENT, Uri.fromParts(SCHEME, "$itemId", null)).setPackage(context.packageName),
        // Mutable: the system adds the stored message's URI and error details.
        PendingIntent.FLAG_MUTABLE or PendingIntent.FLAG_UPDATE_CURRENT,
    )

    companion object {
        private const val ACTION_SENT = "com.adammonsen.fonzie.SENT"
        private const val SCHEME = "fonzie-outbox"

        /** What SyncService listens for: a filter must name the data scheme to match intents that have one. */
        val sentFilter get() = IntentFilter(ACTION_SENT).apply { addDataScheme(SCHEME) }
        private const val RESULT_TIMEOUT_MILLIS = 5 * 60_000L

        /**
         * Android usually says where it stored what we sent ("uri" extra,
         * e.g. content://sms/123). It isn't documented, so it may be absent.
         */
        fun phoneIdOf(uri: String?): String? {
            val segments = uri?.let { Uri.parse(it).pathSegments } ?: return null
            val table = Uri.parse(uri).authority
            return if (table in setOf("sms", "mms") && segments.size == 1) "$table:${segments[0]}" else null
        }
    }
}
