package com.adammonsen.fonzie

import android.content.Context
import android.net.ConnectivityManager
import android.net.Network
import android.os.Handler
import android.provider.Settings.Global

/**
 * Tracks whether the phone has a network, so syncing can wait for one
 * instead of failing and retrying.
 */
class Connectivity(private val context: Context, private val onChange: (online: Boolean) -> Unit) {
    private val manager = context.getSystemService(ConnectivityManager::class.java)
    private val lock = Object()

    @Volatile var online = manager.activeNetwork != null
        private set

    private val callback = object : ConnectivityManager.NetworkCallback() {
        // Also called for the new network when the default switches, e.g. Wi-Fi to mobile data.
        override fun onAvailable(network: Network) = update(true)

        // For the default network, only called when no other network can take over.
        override fun onLost(network: Network) = update(false)
    }

    fun start(handler: Handler) = manager.registerDefaultNetworkCallback(callback, handler)

    fun stop() {
        runCatching { manager.unregisterNetworkCallback(callback) }
    }

    private fun update(nowOnline: Boolean) {
        if (nowOnline == online) return
        online = nowOnline
        synchronized(lock) { lock.notifyAll() }
        onChange(nowOnline)
    }

    fun awaitOnline() = synchronized(lock) {
        while (!online) lock.wait()
    }

    /** Sleeps up to [millis], waking early if the network comes or goes. */
    fun sleep(millis: Long) = synchronized(lock) { lock.wait(millis) }

    fun offlineStatus() = offlineStatus(Global.getInt(context.contentResolver, Global.AIRPLANE_MODE_ON, 0) == 1)

    companion object {
        fun offlineStatus(airplaneMode: Boolean) =
            "Offline - ${if (airplaneMode) "airplane mode" else "no network"}. Not attempting sync."
    }
}
