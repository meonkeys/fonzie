package com.adammonsen.fonzie

import android.Manifest
import android.app.Activity
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.graphics.Color
import android.graphics.Typeface
import android.os.Bundle
import android.text.InputType
import android.text.SpannableStringBuilder
import android.text.Spanned
import android.text.style.StyleSpan
import android.util.TypedValue
import android.view.Gravity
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
    private lateinit var divider: View
    private lateinit var log: TextView
    @Volatile private var loggingIn = false

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        settings = Settings(this)
        val title = text("Fonzie", TITLE_SP).apply { setTypeface(typeface, Typeface.BOLD); centered() }
        val description = text("Send and receive your phone's text messages from Nextcloud.").apply { centered() }
        serverField = EditText(this).apply {
            hint = "https://cloud.example.com"
            inputType = InputType.TYPE_CLASS_TEXT or InputType.TYPE_TEXT_VARIATION_URI
            setTextSize(TypedValue.COMPLEX_UNIT_SP, BODY_SP)
        }
        loginButton = button("Log in to Nextcloud") { logIn() }
        permissionsButton = button("Allow access to texts") { requestPermissions(PERMISSIONS, 1) }
        logoutButton = button("Log out") { logOut() }.apply {
            layoutParams = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT)
                .apply { setMargins(0, dp(16), 0, dp(16)) }
        }
        status = text().apply { centered() }
        divider = View(this).apply {
            setBackgroundColor(Color.GRAY)
            layoutParams = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, dp(1))
                .apply { setMargins(0, dp(16), 0, dp(16)) }
        }
        log = text(sizeSp = LOG_SP).apply { typeface = Typeface.MONOSPACE; setTextIsSelectable(true) }

        setContentView(LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            listOf(title, description, serverField, loginButton, permissionsButton, logoutButton, status, divider, log).forEach(::addView)
            // Android 15+ draws apps edge-to-edge: keep content out from under the system bars.
            setOnApplyWindowInsetsListener { v, insets ->
                val bars = insets.getInsets(WindowInsets.Type.systemBars() or WindowInsets.Type.displayCutout())
                val margin = dp(24)
                v.setPadding(bars.left + margin, bars.top + margin, bars.right + margin, bars.bottom + margin)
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
        divider.visibility = visibleIf(account != null && permitted)
        log.visibility = visibleIf(account != null && permitted)
        log.text = styledLog(settings.status)
        status.text = when {
            loggingIn -> "Finish logging in in your browser, then come back here."
            account == null -> "Enter your Nextcloud address to get started."
            !permitted -> "Logged in as ${account.loginName}. Fonzie needs access to your texts to sync them."
            else -> "Logged in as ${account.loginName} at\n${account.server}"
        }
        if (account != null && permitted) SyncService.start(this)
    }

    /** Newest entry reads "from <time> until now". */
    private fun styledLog(raw: String): CharSequence {
        val out = SpannableStringBuilder()
        StatusLog.entries(raw).forEachIndexed { i, entry ->
            if (i == 0) {
                out.append("from", StyleSpan(Typeface.ITALIC), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE)
                out.append(" ${entry.time} ")
                out.append("until now", StyleSpan(Typeface.ITALIC), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE)
                out.append(": ${entry.text}")
            } else {
                out.append("\n\n${entry.time}: ${entry.text}")
            }
        }
        return out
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
        setTextSize(TypedValue.COMPLEX_UNIT_SP, BODY_SP)
        setOnClickListener { onClick() }
    }

    private fun text(content: String = "", sizeSp: Float = BODY_SP) = TextView(this).apply {
        text = content
        setTextSize(TypedValue.COMPLEX_UNIT_SP, sizeSp)
        setPadding(0, dp(8), 0, dp(8))
    }

    private fun TextView.centered() {
        layoutParams = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT)
        gravity = Gravity.CENTER_HORIZONTAL
    }

    private fun dp(value: Int) = (value * resources.displayMetrics.density).toInt()

    private fun visibleIf(condition: Boolean) = if (condition) View.VISIBLE else View.GONE

    private companion object {
        const val BODY_SP = 18f
        const val LOG_SP = 14f
        const val TITLE_SP = 32f
        val PERMISSIONS = arrayOf(Manifest.permission.READ_SMS, Manifest.permission.SEND_SMS, Manifest.permission.POST_NOTIFICATIONS)
    }
}
