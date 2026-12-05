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

    /** Per phone table; null before the first upload, or if saved by a version that kept no date. */
    fun cursor(table: PhoneStore.Table): UploadCursor? {
        val id = "cursor.${table.prefix}"
        val date = "cursorDate.${table.prefix}"
        return if (prefs.contains(id) && prefs.contains(date)) UploadCursor(prefs.getLong(id, 0), prefs.getLong(date, 0)) else null
    }

    fun setCursor(table: PhoneStore.Table, cursor: UploadCursor) = prefs.edit()
        .putLong("cursor.${table.prefix}", cursor.id)
        .putLong("cursorDate.${table.prefix}", cursor.dateMillis)
        .apply()

    /** One line for the main screen: what the background sync last did. */
    var status: String
        get() = prefs.getString("status", "") ?: ""
        set(value) = prefs.edit().putString("status", value).apply()
}

class Account(val server: String, val loginName: String, val appPassword: String)
