package com.adammonsen.fonzie

import java.io.IOException
import java.net.HttpURLConnection
import java.net.URI
import java.util.Base64

/** The Nextcloud side: Fonzie's phone API (lib/Controller/PhoneApiController.php). */
class Server(private val account: Account) {
    private val api = "${account.server.trimEnd('/')}/ocs/v2.php/apps/fonzie/api/v1"

    fun upload(messages: List<PhoneMessage>) {
        request("POST", "$api/messages", ApiJson.upload(messages))
    }

    /** Long-poll: returns as soon as something is queued, or empty after about [waitSeconds]. */
    fun outbox(waitSeconds: Int): List<OutboxItem> =
        ApiJson.outbox(request("GET", "$api/outbox?wait=$waitSeconds", readTimeoutSeconds = waitSeconds + 30))

    /**
     * A 404 means the server already forgot this item, e.g. a retried
     * report whose first response got lost: nothing left to do.
     */
    fun report(id: Long, json: String) {
        try {
            request("POST", "$api/outbox/$id", json)
        } catch (e: HttpException) {
            if (e.code != HttpURLConnection.HTTP_NOT_FOUND) throw e
        }
    }

    /** Deletes this app password on the server, so it can't be used again. */
    fun revoke() {
        request("DELETE", "${account.server.trimEnd('/')}/ocs/v2.php/core/apppassword")
    }

    private fun request(method: String, url: String, body: String? = null, readTimeoutSeconds: Int = 60): String {
        val auth = Base64.getEncoder().encodeToString("${account.loginName}:${account.appPassword}".toByteArray())
        return http(method, "$url${if ('?' in url) '&' else '?'}format=json", body, readTimeoutSeconds) {
            setRequestProperty("Authorization", "Basic $auth")
            setRequestProperty("OCS-APIRequest", "true")
        }
    }

    class HttpException(val code: Int, message: String) : IOException("HTTP $code: $message")

    companion object {
        fun http(
            method: String, url: String, body: String?,
            readTimeoutSeconds: Int = 60,
            contentType: String = "application/json",
            headers: HttpURLConnection.() -> Unit = {},
        ): String {
            val connection = URI(url).toURL().openConnection() as HttpURLConnection
            try {
                connection.requestMethod = method
                connection.connectTimeout = 15_000
                connection.readTimeout = readTimeoutSeconds * 1000
                connection.setRequestProperty("Accept", "application/json")
                connection.headers()
                if (body != null) {
                    connection.doOutput = true
                    connection.setRequestProperty("Content-Type", contentType)
                    connection.outputStream.use { it.write(body.toByteArray()) }
                }
                val code = connection.responseCode
                if (code !in 200..299) {
                    val error = connection.errorStream?.use { it.readBytes().decodeToString() }.orEmpty()
                    throw HttpException(code, error.take(300))
                }
                return connection.inputStream.use { it.readBytes().decodeToString() }
            } finally {
                connection.disconnect()
            }
        }
    }
}
