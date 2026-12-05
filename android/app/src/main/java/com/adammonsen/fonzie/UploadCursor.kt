package com.adammonsen.fonzie

/**
 * The last row of a phone table already handled, so uploads resume after
 * it. ID 0 means the table had no rows yet.
 */
data class UploadCursor(val id: Long, val dateMillis: Long) {
    /**
     * Android gives a deleted row's ID to the next new message, which would
     * then sit at or below the cursor and never be uploaded. The row's date
     * tells: it's gone, or it's a different message now.
     */
    fun isStale(rowDateMillis: Long?) = id != 0L && rowDateMillis != dateMillis
}
