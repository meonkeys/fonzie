package com.adammonsen.fonzie

class Attachment(val contentType: String, val name: String?, val data: ByteArray)

/** One SMS or MMS from the phone's own message store. */
class PhoneMessage(
    /** "sms:<row id>" or "mms:<row id>": unique on this phone. */
    val phoneId: String,
    /** Everyone else in the conversation, never me. */
    val participants: List<String>,
    val incoming: Boolean,
    /** Who wrote it; null when I did. */
    val sender: String?,
    val body: String,
    val sentAtMillis: Long,
    val attachments: List<Attachment> = emptyList(),
)

/** A message written in Nextcloud, for the phone to send. */
class OutboxItem(val id: Long, val participants: List<String>, val body: String, val attachments: List<Attachment>)
