package com.adammonsen.fonzie

import com.adammonsen.fonzie.UploadPlan.Row
import com.adammonsen.fonzie.UploadPlan.State.DONE
import com.adammonsen.fonzie.UploadPlan.State.IN_FLIGHT
import com.adammonsen.fonzie.UploadPlan.State.SKIP
import org.junit.Assert.assertEquals
import org.junit.Test

class UploadPlanTest {
    private val now = 10 * HOUR

    @Test
    fun uploadsFinishedRowsAboveTheCursor() {
        val plan = UploadPlan.of(listOf(row(5, DONE), row(6, DONE)), now)

        assertEquals(listOf(5L, 6L), plan.upload)
        assertEquals(6L, plan.cursor?.id)
    }

    @Test
    fun skippedRowsMoveTheCursorWithoutUploading() {
        val plan = UploadPlan.of(listOf(row(5, SKIP), row(6, DONE)), now)

        assertEquals(listOf(6L), plan.upload)
        assertEquals(6L, plan.cursor?.id)
    }

    @Test
    fun stopsAtAMessageStillInFlightSoItIsNotPassedOver() {
        val plan = UploadPlan.of(listOf(row(5, DONE), row(6, IN_FLIGHT), row(7, DONE)), now)

        assertEquals(listOf(5L), plan.upload)
        assertEquals(5L, plan.cursor?.id)
    }

    @Test
    fun givesUpOnAMessageStuckInFlightForOverAnHour() {
        val plan = UploadPlan.of(listOf(row(6, IN_FLIGHT, date = now - HOUR - 1), row(7, DONE)), now)

        assertEquals(listOf(7L), plan.upload)
        assertEquals(7L, plan.cursor?.id)
    }

    @Test
    fun nothingNewMeansNoCursor() {
        assertEquals(UploadPlan(emptyList(), null), UploadPlan.of(emptyList(), now))
    }

    private fun row(id: Long, state: UploadPlan.State, date: Long = now) = Row(id, state, date)

    private companion object {
        const val HOUR = 3_600_000L
    }
}
