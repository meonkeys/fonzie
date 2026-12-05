package com.adammonsen.fonzie

/**
 * Which rows of one phone table (SMS or MMS) to upload next. Rows come in
 * ID order, starting just above the last uploaded ID (the cursor).
 */
data class UploadPlan(val upload: List<Long>, val cursor: UploadCursor?) {
    enum class State {
        /** Received or sent: upload it. */
        DONE,

        /** Still sending, or an MMS not downloaded yet: wait for it. */
        IN_FLIGHT,

        /** Drafts and failed sends: never upload. */
        SKIP,
    }

    data class Row(val id: Long, val state: State, val dateMillis: Long)

    companion object {
        private const val STUCK_AFTER_MILLIS = 3_600_000L

        /**
         * Stops at the first in-flight row, so it gets uploaded once it's
         * done instead of being passed over for good. A row stuck that way
         * for over an hour is skipped, so it can't stall syncing forever.
         */
        fun of(rows: List<Row>, nowMillis: Long): UploadPlan {
            val upload = mutableListOf<Long>()
            var cursor: UploadCursor? = null
            for (row in rows) {
                val stuck = nowMillis - row.dateMillis > STUCK_AFTER_MILLIS
                when {
                    row.state == State.DONE -> upload += row.id
                    row.state == State.IN_FLIGHT && !stuck -> break
                }
                cursor = UploadCursor(row.id, row.dateMillis)
            }
            return UploadPlan(upload, cursor)
        }
    }
}
