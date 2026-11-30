package com.adammonsen.fonzie

import org.junit.Assert.assertEquals
import org.junit.Test

class BatchesTest {
    @Test
    fun fillsEachBatchUpToTheLimit() {
        assertEquals(listOf(listOf(4, 6), listOf(3, 3, 3)), Batches.bySize(listOf(4, 6, 3, 3, 3), maxSize = 10) { it })
    }

    @Test
    fun anItemOverTheLimitGoesAlone() {
        assertEquals(listOf(listOf(1), listOf(50), listOf(2)), Batches.bySize(listOf(1, 50, 2), maxSize = 10) { it })
    }
}
