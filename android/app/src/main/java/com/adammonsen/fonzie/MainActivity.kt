package com.adammonsen.fonzie

import android.Manifest
import android.app.Activity
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Bundle
import android.text.InputType
import android.view.View
import android.view.WindowInsets
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.TextView

/**
 * Setup and status. Everything else happens in SyncService.
 */
class MainActivity : Activity() {
    private lateinit var settings: Settings
    private lateinit var serverField: EditText
    private lateinit var loginButton: Button
    private lateinit var permissionsButton: Button
    private lateinit var logoutButton: Button
    private lateinit var status: TextView
    @Volatile private var loggingIn = false

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        settings = Settings(this)
        serverField = EditText(this).apply {
            hint = "https://cloud.example.com"
            inputType = InputType.TYPE_CLASS_TEXT or InputType.TYPE_TEXT_VARIATION_URI
        }
        loginButton = button("Log in to Nextcloud") { logIn() }
        permissionsButton = button("Allow access to texts") { requestPermissions(PERMISSIONS, 1) }
        logoutButton = button("Log out") { logOut() }
        status = TextView(this).apply { setTextIsSelectable(true) }

        setContentView(LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(32, 32, 32, 32)
            listOf(serverField, loginButton, permissionsButton, logoutButton, status).forEach(::addView)
            // Android 15+ draws apps edge-to-edge: keep content out from under the system bars.
            setOnApplyWindowInsetsListener { v, insets ->
                val bars = insets.getInsets(WindowInsets.Type.systemBars() or WindowInsets.Type.displayCutout())
                v.setPadding(bars.left + 32, bars.top + 32, bars.right + 32, bars.bottom + 32)
                insets
            }
        })
    }

    override fun onResume() {
        super.onResume()
        refresh()
    }

    override fun onRequestPermissionsResult(requestCode: Int, permissions: Array<String>, results: IntArray) {
        refresh()
    }

    private fun refresh() {
        val account = settings.account
        val permitted = PERMISSIONS.all { checkSelfPermission(it) == PackageManager.PERMISSION_GRANTED }
        serverField.visibility = visibleIf(account == null && !loggingIn)
        loginButton.visibility = visibleIf(account == null && !loggingIn)
        permissionsButton.visibility = visibleIf(account != null && !permitted)
        logoutButton.visibility = visibleIf(account != null)
        status.text = when {
            loggingIn -> "Finish logging in in your browser, then come back here."
            account == null -> "Enter your Nextcloud address to get started."
            !permitted -> "Logged in as ${account.loginName}. Fonzie needs access to your texts to sync them."
            else -> "Logged in as ${account.loginName} at ${account.server}\n\n${settings.status}"
        }
        if (account != null && permitted) SyncService.start(this)
    }

    private fun logIn() {
        val server = serverField.text.toString().trim().trimEnd('/')
        if (server.isEmpty()) return
        loggingIn = true
        refresh()
        Thread {
            val result = runCatching {
                val flow = LoginFlow(server)
                val started = flow.start()
                runOnUiThread { startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(started.loginUrl))) }
                flow.await(started) { !isDestroyed }
            }
            runOnUiThread {
                loggingIn = false
                result.onSuccess { account -> settings.account = account }
                result.onFailure { status.text = "Couldn't log in: ${it.message}" }
                if (result.isSuccess) refresh()
            }
        }.start()
    }

    private fun logOut() {
        val account = settings.account ?: return
        SyncService.stop(this)
        settings.account = null
        Thread { runCatching { Server(account).revoke() } }.start()
        refresh()
    }

    private fun button(label: String, onClick: () -> Unit) = Button(this).apply {
        text = label
        setOnClickListener { onClick() }
    }

    private fun visibleIf(condition: Boolean) = if (condition) View.VISIBLE else View.GONE

    private companion object {
        val PERMISSIONS = arrayOf(Manifest.permission.READ_SMS, Manifest.permission.SEND_SMS, Manifest.permission.POST_NOTIFICATIONS)
    }
}
