package com.adammonsen.fonzie

import android.content.ContentResolver
import android.database.Cursor
import android.net.Uri
import android.provider.Telephony
import android.util.Log
import com.adammonsen.fonzie.UploadPlan.State

/**
 * Reads the phone's own SMS/MMS store, which the default messaging app
 * writes to. We never write to it.
 */
class PhoneStore(private val resolver: ContentResolver) {
    enum class Table(val prefix: String, val uri: Uri, val stateColumn: String) {
        SMS("sms", Telephony.Sms.CONTENT_URI, Telephony.Sms.TYPE),
        MMS("mms", Telephony.Mms.CONTENT_URI, Telephony.Mms.MESSAGE_BOX),
    }

    /** The next rows after [afterId], oldest first, reduced to what UploadPlan needs. */
    fun rows(table: Table, afterId: Long, limit: Int = 200): List<UploadPlan.Row> {
        val columns = if (table == Table.MMS) arrayOf("_id", "date", table.stateColumn, Telephony.Mms.MESSAGE_TYPE)
        else arrayOf("_id", "date", table.stateColumn)
        return resolver.query(table.uri, columns, "_id > ?", arrayOf("$afterId"), "_id ASC LIMIT $limit")?.use { c ->
            c.map {
                val date = toMillis(table, c.getLong(1))
                val state = if (table == Table.MMS) mmsState(c.getInt(2), c.getInt(3)) else smsState(c.getInt(2))
                UploadPlan.Row(c.getLong(0), state, date)
            }
        } ?: emptyList()
    }

    /** The newest row from before [millis], or ID 0 if there's none. */
    fun lastRowBefore(table: Table, millis: Long): UploadCursor {
        val date = if (table == Table.MMS) millis / 1000 else millis
        return resolver.query(table.uri, arrayOf("_id", "date"), "date < ?", arrayOf("$date"), "_id DESC LIMIT 1")
            ?.use { c -> if (c.moveToFirst()) UploadCursor(c.getLong(0), toMillis(table, c.getLong(1))) else null }
            ?: UploadCursor(0, 0)
    }

    /** Null if there's no such row. */
    fun dateOf(table: Table, id: Long): Long? =
        resolver.query(table.uri, arrayOf("date"), "_id = ?", arrayOf("$id"), null)
            ?.use { c -> if (c.moveToFirst()) toMillis(table, c.getLong(0)) else null }

    private fun toMillis(table: Table, date: Long) = if (table == Table.MMS) date * 1000 else date

    fun messages(table: Table, ids: List<Long>): List<PhoneMessage> {
        if (ids.isEmpty()) return emptyList()
        val threads = threadParticipants()
        return if (table == Table.SMS) sms(ids, threads) else mms(ids, threads)
    }

    private fun sms(ids: List<Long>, threads: Map<Long, List<String>>): List<PhoneMessage> =
        resolver.query(
            Telephony.Sms.CONTENT_URI, arrayOf("_id", "thread_id", "address", "type", "date", "body"),
            "_id IN (${ids.joinToString()})", null, "_id ASC",
        )?.use { c ->
            c.map {
                val address = c.getString(2).orEmpty()
                val incoming = c.getInt(3) == Telephony.Sms.MESSAGE_TYPE_INBOX
                PhoneMessage(
                    "sms:${c.getLong(0)}",
                    threads[c.getLong(1)] ?: listOf(address),
                    incoming,
                    if (incoming) address else null,
                    c.getString(5).orEmpty(),
                    c.getLong(4),
                )
            }
        } ?: emptyList()

    private fun mms(ids: List<Long>, threads: Map<Long, List<String>>): List<PhoneMessage> =
        resolver.query(
            Telephony.Mms.CONTENT_URI, arrayOf("_id", "thread_id", "msg_box", "date"),
            "_id IN (${ids.joinToString()})", null, "_id ASC",
        )?.use { c ->
            c.map {
                val id = c.getLong(0)
                val incoming = c.getInt(2) == Telephony.Mms.MESSAGE_BOX_INBOX
                val parts = mmsParts(id)
                PhoneMessage(
                    "mms:$id",
                    threads[c.getLong(1)] ?: emptyList(),
                    incoming,
                    if (incoming) mmsSender(id) else null,
                    parts.filter { it.contentType == "text/plain" }.joinToString("\n") { it.data.decodeToString() },
                    c.getLong(3) * 1000,
                    parts.filter { it.contentType != "text/plain" },
                )
            }
        } ?: emptyList()

    private fun mmsSender(id: Long): String? =
        resolver.query(Uri.parse("content://mms/$id/addr"), arrayOf("address"), "type = $ADDR_FROM", null, null)
            ?.use { c -> if (c.moveToFirst()) c.getString(0) else null }

    /**
     * Skips SMIL (slide layout we don't use). Parts are usually stored as
     * files, but some apps keep small ones inline in the text column, with
     * no file behind them.
     */
    private fun mmsParts(id: Long): List<Attachment> =
        resolver.query(
            Uri.parse("content://mms/part"), arrayOf("_id", "ct", "text", "name", "cl"),
            "mid = ? AND ct != 'application/smil'", arrayOf("$id"), "_id ASC",
        )?.use { c ->
            c.map {
                val type = c.getString(1).orEmpty()
                val text = c.getString(2)
                val data = if (type == "text/plain") text.orEmpty().toByteArray()
                else runCatching { resolver.openInputStream(Uri.parse("content://mms/part/${c.getLong(0)}"))?.use { it.readBytes() } }
                    .onFailure { Log.w(TAG, "mms:$id part ${c.getLong(0)} ($type) has no file: ${it.message}") }
                    .getOrNull() ?: text?.toByteArray()
                data?.let { Attachment(type, c.getString(3) ?: c.getString(4), it) }
            }.filterNotNull()
        } ?: emptyList()

    /** Each thread's other participants (Android leaves me out). */
    private fun threadParticipants(): Map<Long, List<String>> {
        val addresses = mutableMapOf<String, String>()
        resolver.query(Uri.parse("content://mms-sms/canonical-addresses"), arrayOf("_id", "address"), null, null, null)?.use { c ->
            while (c.moveToNext()) addresses[c.getString(0)] = c.getString(1)
        }
        // Without simple=true this URI lists each thread's latest message, not the threads table.
        val threads = Telephony.Threads.CONTENT_URI.buildUpon().appendQueryParameter("simple", "true").build()
        return resolver.query(threads, arrayOf("_id", "recipient_ids"), null, null, null)?.use { c ->
            c.map { c.getLong(0) to c.getString(1).orEmpty().split(" ").mapNotNull { addresses[it] } }.toMap()
        } ?: emptyMap()
    }

    private fun smsState(type: Int) = when (type) {
        Telephony.Sms.MESSAGE_TYPE_INBOX, Telephony.Sms.MESSAGE_TYPE_SENT -> State.DONE
        Telephony.Sms.MESSAGE_TYPE_OUTBOX, Telephony.Sms.MESSAGE_TYPE_QUEUED -> State.IN_FLIGHT
        else -> State.SKIP
    }

    private fun mmsState(box: Int, type: Int) = when {
        // A notification that an MMS is waiting; the downloaded message replaces it.
        type == M_NOTIFICATION_IND -> State.IN_FLIGHT
        box == Telephony.Mms.MESSAGE_BOX_INBOX || box == Telephony.Mms.MESSAGE_BOX_SENT -> State.DONE
        box == Telephony.Mms.MESSAGE_BOX_OUTBOX -> State.IN_FLIGHT
        else -> State.SKIP
    }

    private fun <T> Cursor.map(row: () -> T): List<T> = buildList { while (moveToNext()) add(row()) }

    private companion object {
        const val TAG = "fonzie"
        const val ADDR_FROM = 137
        const val M_NOTIFICATION_IND = 130
    }
}
