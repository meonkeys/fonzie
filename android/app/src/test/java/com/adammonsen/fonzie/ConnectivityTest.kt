package com.adammonsen.fonzie

import org.junit.Assert.assertEquals
import org.junit.Test

class ConnectivityTest {
    @Test
    fun saysWhyItIsNotSyncing() {
        assertEquals("Offline - airplane mode. Not attempting sync.", Connectivity.offlineStatus(airplaneMode = true))
        assertEquals("Offline - no network. Not attempting sync.", Connectivity.offlineStatus(airplaneMode = false))
    }
}
