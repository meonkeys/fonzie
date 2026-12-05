package com.adammonsen.fonzie

import android.util.Log

/** Uploads every message the server hasn't seen yet: the first import, then whatever's new. */
class Uploader(private val store: PhoneStore, private val server: Server, private val settings: Settings) {
    fun run() {
        for (table in PhoneStore.Table.entries) {
            // MMS pages are small because each message's attachments are loaded into memory.
            val pageSize = if (table == PhoneStore.Table.MMS) 25 else 500
            val saved = settings.cursor(table)
            if (saved == null || saved.isStale(store.dateOf(table, saved.id))) {
                // Re-reading rows the server already has is fine: it ignores repeats.
                val since = saved?.dateMillis ?: (System.currentTimeMillis() - FIRST_IMPORT_MILLIS)
                settings.setCursor(table, store.lastRowBefore(table, since))
            }
            do {
                val rows = store.rows(table, settings.cursor(table)!!.id, pageSize)
                val plan = UploadPlan.of(rows, System.currentTimeMillis())
                val messages = store.messages(table, plan.upload).filter { message ->
                    message.participants.isNotEmpty().also { if (!it) Log.w(TAG, "skipping ${message.phoneId}: no participants") }
                }
                for (batch in Batches.bySize(messages, MAX_BATCH_BYTES, ::sizeOf)) server.upload(batch)
                plan.cursor?.let { settings.setCursor(table, it) }
                val consumedWholePage = rows.size == pageSize && plan.cursor?.id == rows.last().id
            } while (consumedWholePage)
        }
    }

    /** Roughly what a message adds to the request: base64 makes bytes a third bigger. */
    private fun sizeOf(message: PhoneMessage) = message.body.length + message.attachments.sumOf { it.data.size * 4 / 3 }

    private companion object {
        const val TAG = "fonzie"
        const val MAX_BATCH_BYTES = 4_000_000

        /** How far back the first import reaches. Kept short for now, while testing. */
        const val FIRST_IMPORT_MILLIS = 24 * 3_600_000L
    }
}
