package com.adammonsen.fonzie

import org.json.JSONArray
import org.json.JSONObject
import java.util.Base64

/** The JSON shapes the server's phone API speaks (see lib/Api/Payload.php). */
object ApiJson {
    fun upload(messages: List<PhoneMessage>): String = JSONObject()
        .put("messages", JSONArray(messages.map { m ->
            JSONObject()
                .put("phoneId", m.phoneId)
                .put("participants", JSONArray(m.participants))
                .put("direction", if (m.incoming) "in" else "out")
                .apply { if (m.incoming) put("sender", m.sender) }
                .put("body", m.body)
                .put("sentAt", m.sentAtMillis)
                .put("attachments", JSONArray(m.attachments.map { a ->
                    JSONObject()
                        .put("contentType", a.contentType)
                        .put("name", a.name ?: JSONObject.NULL)
                        .put("data", Base64.getEncoder().encodeToString(a.data))
                }))
        }))
        .toString()

    /** Parses a GET outbox response, which OCS wraps in {"ocs": {"data": ...}}. */
    fun outbox(response: String): List<OutboxItem> {
        val items = JSONObject(response).getJSONObject("ocs").getJSONArray("data")
        return (0 until items.length()).map { i ->
            val item = items.getJSONObject(i)
            OutboxItem(
                item.getLong("id"),
                item.getJSONArray("participants").strings(),
                item.optString("body"),
                item.getJSONArray("attachments").objects().map { a ->
                    Attachment(
                        a.getString("contentType"),
                        if (a.isNull("name")) null else a.getString("name"),
                        Base64.getDecoder().decode(a.getString("data")),
                    )
                },
            )
        }
    }

    /** @param phoneId null if the phone couldn't tell which row it stored; its upload brings the message. */
    fun sent(phoneId: String?, sentAtMillis: Long): String = JSONObject()
        .put("status", "sent")
        .apply { if (phoneId != null) put("phoneId", phoneId) }
        .put("sentAt", sentAtMillis)
        .toString()

    fun failed(error: String): String = JSONObject().put("status", "failed").put("error", error).toString()

    private fun JSONArray.strings() = (0 until length()).map { getString(it) }

    private fun JSONArray.objects() = (0 until length()).map { getJSONObject(it) }
}
