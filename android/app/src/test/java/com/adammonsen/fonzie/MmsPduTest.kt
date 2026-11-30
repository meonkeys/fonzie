package com.adammonsen.fonzie

import org.junit.Assert.assertArrayEquals
import org.junit.Test

class MmsPduTest {
    @Test
    fun uintvarUsesSevenBitsPerByteWithContinuationBits() {
        assertArrayEquals(bytes(0x00), MmsPdu.uintvar(0))
        assertArrayEquals(bytes(0x7F), MmsPdu.uintvar(127))
        assertArrayEquals(bytes(0x81, 0x00), MmsPdu.uintvar(128))
        assertArrayEquals(bytes(0xFF, 0x7F), MmsPdu.uintvar(16383))
        assertArrayEquals(bytes(0x81, 0x80, 0x00), MmsPdu.uintvar(16384))
    }

    @Test
    fun textMessageToOneRecipient() {
        val pdu = MmsPdu.sendReq(listOf("+15550000001"), listOf(MmsPdu.Part("text/plain", "text.txt", "hi".toByteArray())), "T1")

        val expected = bytes(0x8C, 0x80) + // message type: m-send-req
            bytes(0x98) + text("T1") + // transaction ID
            bytes(0x8D, 0x92) + // MMS version 1.2
            bytes(0x89, 0x01, 0x81) + // from: insert-address-token
            bytes(0x97) + text("+15550000001/TYPE=PLMN") + // to
            bytes(0x84, 0xA3) + // content type: multipart/mixed
            bytes(0x01) + // one part
            bytes(14, 2) + // part header length, data length
            bytes(0x03, 0x83, 0x81, 0xEA) + // text/plain; charset=utf-8
            bytes(0x8E) + text("text.txt") + // content location
            "hi".toByteArray()
        assertArrayEquals(expected, pdu)
    }

    @Test
    fun groupMessageHasOneToHeaderPerRecipient() {
        val pdu = MmsPdu.sendReq(listOf("+15550000001", "+15550000002"), emptyList(), "T1")

        val toHeaders = bytes(0x97) + text("+15550000001/TYPE=PLMN") + bytes(0x97) + text("+15550000002/TYPE=PLMN")
        val afterTypeIdVersionFrom = 2 + 4 + 2 + 3
        assertArrayEquals(toHeaders, pdu.copyOfRange(afterTypeIdVersionFrom, afterTypeIdVersionFrom + toHeaders.size))
    }

    @Test
    fun wellKnownImageTypesUseTheirShortCode() {
        assertArrayEquals(bytes(0x9E), MmsPdu.contentType("image/jpeg"))
        assertArrayEquals(bytes(0xA0), MmsPdu.contentType("image/png"))
    }

    @Test
    fun otherTypesAreSpelledOut() {
        assertArrayEquals(text("video/mp4"), MmsPdu.contentType("video/mp4"))
    }

    @Test
    fun textStartingWithANonAsciiByteIsQuoted() {
        val pdu = MmsPdu.sendReq(listOf("+15550000001"), listOf(MmsPdu.Part("image/png", "é.png", bytes(1))), "T1")

        val location = bytes(0x8E, 0x7F) + "é.png".toByteArray() + bytes(0)
        assertArrayEquals(location, pdu.copyOfRange(pdu.size - 1 - location.size, pdu.size - 1))
    }

    private fun bytes(vararg values: Int) = ByteArray(values.size) { values[it].toByte() }

    private fun text(s: String) = s.toByteArray() + bytes(0)
}
