package com.adammonsen.fonzie

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class UploadCursorTest {
    private val cursor = UploadCursor(id = 7214, dateMillis = 1000)

    @Test
    fun rowUnchangedIsNotStale() = assertFalse(cursor.isStale(rowDateMillis = 1000))

    @Test
    fun rowDeletedIsStale() = assertTrue(cursor.isStale(rowDateMillis = null))

    @Test
    fun rowIdReusedByANewerMessageIsStale() = assertTrue(cursor.isStale(rowDateMillis = 2000))

    @Test
    fun emptyTableCursorIsNotStale() = assertFalse(UploadCursor(id = 0, dateMillis = 0).isStale(rowDateMillis = null))
}
