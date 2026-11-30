package com.adammonsen.fonzie

import java.io.ByteArrayOutputStream

/**
 * Minimal M-Send.req encoder (OMA-TS-MMS_ENC). Header and content type codes
 * are WAP/WSP "well-known" short integers: the value with the high bit set.
 */
object MmsPdu {
    class Part(val contentType: String, val name: String, val data: ByteArray)

    private const val MESSAGE_TYPE = 0x8C
    private const val M_SEND_REQ = 0x80
    private const val TRANSACTION_ID = 0x98
    private const val MMS_VERSION = 0x8D
    private const val VERSION_1_2 = 0x92
    private const val FROM = 0x89
    private const val INSERT_ADDRESS_TOKEN = 0x81
    private const val TO = 0x97
    private const val CONTENT_TYPE = 0x84
    private const val MULTIPART_MIXED = 0xA3
    private const val CONTENT_LOCATION = 0x8E

    private val WELL_KNOWN_TYPES = mapOf(
        // General form: length 3, text/plain, charset param = UTF-8 (MIBenum 106)
        "text/plain" to bytes(0x03, 0x83, 0x81, 0xEA),
        "image/gif" to bytes(0x9D),
        "image/jpeg" to bytes(0x9E),
        "image/png" to bytes(0xA0),
    )

    fun sendReq(to: List<String>, parts: List<Part>, transactionId: String): ByteArray {
        val out = ByteArrayOutputStream()
        out.write(MESSAGE_TYPE); out.write(M_SEND_REQ)
        out.write(TRANSACTION_ID); out.writeText(transactionId)
        out.write(MMS_VERSION); out.write(VERSION_1_2)
        // Value-length 1, then the token: the carrier fills in my number.
        out.write(FROM); out.write(1); out.write(INSERT_ADDRESS_TOKEN)
        for (address in to) {
            out.write(TO); out.writeText("$address/TYPE=PLMN")
        }
        // Content-Type must be the last header; the body follows directly.
        out.write(CONTENT_TYPE); out.write(MULTIPART_MIXED)

        out.write(uintvar(parts.size))
        for (part in parts) {
            val headers = ByteArrayOutputStream()
            headers.write(contentType(part.contentType))
            headers.write(CONTENT_LOCATION); headers.writeText(part.name)
            out.write(uintvar(headers.size()))
            out.write(uintvar(part.data.size))
            headers.writeTo(out)
            out.write(part.data)
        }
        return out.toByteArray()
    }

    fun contentType(type: String): ByteArray =
        WELL_KNOWN_TYPES[type] ?: ByteArrayOutputStream().apply { writeText(type) }.toByteArray()

    /** Big-endian, 7 bits per byte, high bit set on every byte but the last. */
    fun uintvar(value: Int): ByteArray {
        val groups = ArrayDeque<Int>()
        var rest = value
        do {
            groups.addFirst(rest and 0x7F)
            rest = rest ushr 7
        } while (rest > 0)
        return ByteArray(groups.size) { i ->
            (if (i < groups.size - 1) groups[i] or 0x80 else groups[i]).toByte()
        }
    }

    /** Null-terminated; a leading byte >= 0x80 would be misread as a code, so it gets a 0x7F quote. */
    private fun ByteArrayOutputStream.writeText(text: String) {
        val utf8 = text.toByteArray(Charsets.UTF_8)
        if (utf8.isNotEmpty() && utf8[0].toInt() and 0x80 != 0) write(0x7F)
        write(utf8)
        write(0)
    }

    private fun bytes(vararg values: Int) = ByteArray(values.size) { values[it].toByte() }
}
