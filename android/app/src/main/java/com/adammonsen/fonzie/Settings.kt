package com.adammonsen.fonzie

import android.content.Context

/**
 * App-private storage. The app password can only reach Fonzie's own data and
 * can be revoked from Nextcloud's Security settings.
 */
class Settings(context: Context) {
    private val prefs = context.getSharedPreferences("fonzie", Context.MODE_PRIVATE)

    var account: Account?
        get() {
            val server = prefs.getString("server", null) ?: return null
            return Account(server, prefs.getString("loginName", "")!!, prefs.getString("appPassword", "")!!)
        }
        set(value) = prefs.edit().apply {
            if (value == null) clear()
            else putString("server", value.server).putString("loginName", value.loginName).putString("appPassword", value.appPassword)
        }.apply()

    /** Highest row ID already uploaded, per phone table; null before the first upload. */
    fun cursor(table: PhoneStore.Table): Long? =
        if (prefs.contains("cursor.${table.prefix}")) prefs.getLong("cursor.${table.prefix}", 0) else null

    fun setCursor(table: PhoneStore.Table, id: Long) = prefs.edit().putLong("cursor.${table.prefix}", id).apply()

    /** One line for the main screen: what the background sync last did. */
    var status: String
        get() = prefs.getString("status", "") ?: ""
        set(value) = prefs.edit().putString("status", value).apply()
}

class Account(val server: String, val loginName: String, val appPassword: String)
