package com.adammonsen.fonzie

import org.json.JSONObject
import org.junit.Assert.assertArrayEquals
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Test

/** Mirrors what lib/Api/Payload.php on the server accepts. */
class ApiJsonTest {
    @Test
    fun incomingMessageUpload() {
        val message = PhoneMessage(
            "mms:7", listOf("+15550000001", "+15550000002"), incoming = true, sender = "+15550000001",
            body = "hi", sentAtMillis = 1700000000123,
            attachments = listOf(Attachment("image/png", "a.png", byteArrayOf(1, 2, 3))),
        )

        val json = JSONObject(ApiJson.upload(listOf(message))).getJSONArray("messages").getJSONObject(0)

        assertEquals("mms:7", json.getString("phoneId"))
        val participants = json.getJSONArray("participants")
        assertEquals(listOf("+15550000001", "+15550000002"), (0 until participants.length()).map { participants.getString(it) })
        assertEquals("in", json.getString("direction"))
        assertEquals("+15550000001", json.getString("sender"))
        assertEquals("hi", json.getString("body"))
        assertEquals(1700000000123, json.getLong("sentAt"))
        val attachment = json.getJSONArray("attachments").getJSONObject(0)
        assertEquals("image/png", attachment.getString("contentType"))
        assertEquals("a.png", attachment.getString("name"))
        assertEquals("AQID", attachment.getString("data"))
    }

    @Test
    fun outgoingMessageHasNoSender() {
        val message = PhoneMessage("sms:1", listOf("+15550000001"), incoming = false, sender = null, body = "yo", sentAtMillis = 1)

        val json = JSONObject(ApiJson.upload(listOf(message))).getJSONArray("messages").getJSONObject(0)

        assertEquals("out", json.getString("direction"))
        assertFalse(json.has("sender"))
    }

    @Test
    fun outboxItemsComeInsideTheOcsEnvelope() {
        val response = """{"ocs":{"meta":{"status":"ok"},"data":[
            {"id":4,"participants":["+15550000001","+15550000002"],"body":"hey","status":"claimed","error":null,"createdAt":1,
             "attachments":[{"contentType":"image/png","name":null,"data":"AQID"}]}]}}"""

        val item = ApiJson.outbox(response).single()

        assertEquals(4L, item.id)
        assertEquals(listOf("+15550000001", "+15550000002"), item.participants)
        assertEquals("hey", item.body)
        assertEquals(null, item.attachments.single().name)
        assertArrayEquals(byteArrayOf(1, 2, 3), item.attachments.single().data)
    }

    @Test
    fun sentReportWithoutAPhoneIdLeavesItOut() {
        val json = JSONObject(ApiJson.sent(phoneId = null, sentAtMillis = 5))

        assertEquals("sent", json.getString("status"))
        assertFalse(json.has("phoneId"))
    }

    @Test
    fun failedReportCarriesTheError() {
        assertEquals("no signal", JSONObject(ApiJson.failed("no signal")).getString("error"))
    }
}
