package com.adammonsen.fonzie

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.Service
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.pm.ServiceInfo
import android.database.ContentObserver
import android.net.Uri
import android.os.Handler
import android.os.Looper
import android.util.Log
import java.text.DateFormat
import java.util.Date
import java.util.concurrent.Executors

/**
 * Runs while logged in, as a foreground service so Android doesn't stop it:
 * - uploads new messages whenever the phone's message store changes
 * - long-polls the server's outbox and sends what it finds
 */
class SyncService : Service() {
    private lateinit var settings: Settings
    private lateinit var server: Server
    private lateinit var uploader: Uploader
    private lateinit var sender: Sender
    private lateinit var connectivity: Connectivity

    /** One thread for uploads and reports, so they never race each other. */
    private val worker = Executors.newSingleThreadExecutor()
    private val main = Handler(Looper.getMainLooper())
    private var outboxThread: Thread? = null
    @Volatile private var running = false

    private val observer = object : ContentObserver(main) {
        override fun onChange(selfChange: Boolean) = scheduleUpload()
    }

    private val sentReceiver = object : BroadcastReceiver() {
        override fun onReceive(context: Context, intent: Intent) = sender.onSent(intent, resultCode)
    }

    override fun onBind(intent: Intent?) = null

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        startForeground(NOTIFICATION_ID, notification(), ServiceInfo.FOREGROUND_SERVICE_TYPE_REMOTE_MESSAGING)
        if (running) return START_STICKY

        settings = Settings(this)
        val account = settings.account ?: return START_NOT_STICKY.also { stopSelf() }
        server = Server(account)
        uploader = Uploader(PhoneStore(contentResolver), server, settings)
        sender = Sender(this) { result -> worker.execute { report(result) } }
        connectivity = Connectivity(this, ::onConnectivityChange)
        running = true

        if (!connectivity.online) status(connectivity.offlineStatus())
        connectivity.start(main)
        registerReceiver(sentReceiver, Sender.sentFilter, RECEIVER_NOT_EXPORTED)
        contentResolver.registerContentObserver(Uri.parse("content://mms-sms/"), true, observer)
        scheduleUpload()
        outboxThread = Thread(::pollOutbox, "fonzie-outbox").apply { start() }
        return START_STICKY
    }

    override fun onDestroy() {
        running = false
        outboxThread?.interrupt()
        connectivity.stop()
        contentResolver.unregisterContentObserver(observer)
        runCatching { unregisterReceiver(sentReceiver) }
        main.removeCallbacksAndMessages(null)
        worker.shutdownNow()
        super.onDestroy()
    }

    private fun onConnectivityChange(online: Boolean) {
        if (online) scheduleUpload() else status(connectivity.offlineStatus())
    }

    /** The store changes several times per message (e.g. MMS parts): wait for it to settle. */
    private fun scheduleUpload() {
        main.removeCallbacks(uploadNow)
        main.postDelayed(uploadNow, 2000)
    }

    private val uploadNow = Runnable {
        if (!connectivity.online) return@Runnable
        worker.execute {
            try {
                uploader.run()
                status("Up to date")
            } catch (e: Exception) {
                if (!connectivity.online) return@execute
                status("Upload failed, retrying in a minute: ${e.message}")
                main.postDelayed({ scheduleUpload() }, 60_000)
            }
        }
    }

    private fun pollOutbox() {
        var backoffMillis = INITIAL_BACKOFF_MILLIS
        while (running) {
            try {
                connectivity.awaitOnline()
                server.outbox(waitSeconds = 30).forEach(sender::send)
                backoffMillis = INITIAL_BACKOFF_MILLIS
            } catch (e: InterruptedException) {
                return
            } catch (e: Exception) {
                if (!connectivity.online) continue
                status("Can't reach Nextcloud, retrying: ${e.message}")
                try {
                    connectivity.sleep(backoffMillis)
                } catch (e: InterruptedException) {
                    return
                }
                backoffMillis = (backoffMillis * 2).coerceAtMost(MAX_BACKOFF_MILLIS)
            }
        }
    }

    /**
     * If this never gets through, the item stays "claimed" in Nextcloud. The
     * message was still sent, and its upload shows it in the conversation.
     */
    private fun report(result: Sender.Result) {
        val json = if (result.error == null) ApiJson.sent(result.phoneId, System.currentTimeMillis()) else ApiJson.failed(result.error)
        repeat(REPORT_ATTEMPTS) { attempt ->
            try {
                server.report(result.itemId, json)
                return
            } catch (e: Exception) {
                Log.w(TAG, "report ${result.itemId} failed (attempt ${attempt + 1})", e)
                Thread.sleep(10_000)
            }
        }
    }

    private fun status(text: String) {
        val time = DateFormat.getTimeInstance(DateFormat.SHORT).format(Date())
        settings.status = "$time: $text"
        Log.i(TAG, text)
    }

    private fun notification(): Notification {
        val manager = getSystemService(NotificationManager::class.java)
        manager.createNotificationChannel(NotificationChannel(CHANNEL, "Syncing", NotificationManager.IMPORTANCE_LOW))
        return Notification.Builder(this, CHANNEL)
            .setSmallIcon(android.R.drawable.stat_notify_chat)
            .setContentTitle("Syncing texts with Nextcloud")
            .setOngoing(true)
            .build()
    }

    companion object {
        private const val TAG = "fonzie"
        private const val CHANNEL = "sync"
        private const val NOTIFICATION_ID = 1
        private const val INITIAL_BACKOFF_MILLIS = 5_000L
        private const val MAX_BACKOFF_MILLIS = 300_000L
        private const val REPORT_ATTEMPTS = 5

        fun start(context: Context) {
            context.startForegroundService(Intent(context, SyncService::class.java))
        }

        fun stop(context: Context) {
            context.stopService(Intent(context, SyncService::class.java))
        }
    }
}
