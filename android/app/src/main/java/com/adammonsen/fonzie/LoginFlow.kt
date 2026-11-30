package com.adammonsen.fonzie

import org.json.JSONObject
import java.net.URLEncoder

/**
 * Nextcloud Login Flow v2: the user logs in in their browser, and we get an
 * app password without ever seeing their real one.
 * https://docs.nextcloud.com/server/latest/developer_manual/client_apis/LoginFlow/
 */
class LoginFlow(private val server: String) {
    class Started(val loginUrl: String, val token: String, val pollEndpoint: String)

    fun start(): Started {
        val json = JSONObject(Server.http("POST", "${server.trimEnd('/')}/index.php/login/v2", body = null))
        val poll = json.getJSONObject("poll")
        return Started(json.getString("login"), poll.getString("token"), poll.getString("endpoint"))
    }

    /**
     * Polls until the user finishes in the browser (404 until then), or gives
     * up after the flow's 20-minute lifetime.
     *
     * Keeps the server URL the user typed: the one Nextcloud reports can be
     * an internal name the phone can't reach.
     */
    fun await(started: Started, shouldContinue: () -> Boolean): Account? {
        val deadline = System.currentTimeMillis() + 20 * 60_000
        while (shouldContinue() && System.currentTimeMillis() < deadline) {
            try {
                val body = "token=${URLEncoder.encode(started.token, "UTF-8")}"
                val json = JSONObject(Server.http("POST", started.pollEndpoint, body, contentType = "application/x-www-form-urlencoded"))
                return Account(server, json.getString("loginName"), json.getString("appPassword"))
            } catch (e: Server.HttpException) {
                if (e.code != 404) throw e
            }
            Thread.sleep(2000)
        }
        return null
    }
}
