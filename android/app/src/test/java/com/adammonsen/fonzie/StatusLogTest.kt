package com.adammonsen.fonzie

import org.junit.Assert.assertEquals
import org.junit.Test

class StatusLogTest {
    @Test
    fun keepsTheNewestLinesFirst() {
        val log = (1..12).fold("") { log, n -> StatusLog.add(log, "1:00", "line $n", keep = 10) }
        assertEquals((12 downTo 3).joinToString("\n") { "1:00: line $it" }, log)
    }

    @Test
    fun aMultiLineMessageStaysOneEntry() {
        assertEquals("1:00: a b\n0:59: older", StatusLog.add("0:59: older", "1:00", "a\nb"))
    }

    @Test
    fun aRepeatKeepsTheTimeItStarted() {
        assertEquals("1:00: Up to date\n0:59: older", StatusLog.add("1:00: Up to date\n0:59: older", "1:05", "Up to date"))
    }

    @Test
    fun splitsEntriesIntoTimeAndText() {
        assertEquals(
            listOf(StatusLog.Entry("1:05 PM", "Failed: oops"), StatusLog.Entry("0:59 PM", "older")),
            StatusLog.entries("1:05 PM: Failed: oops\n0:59 PM: older"),
        )
    }
}
