package com.adammonsen.fonzie

/** Recent status lines, newest first, one per line. A repeat of the newest line keeps the time it started. */
object StatusLog {
    private const val SEPARATOR = ": "

    data class Entry(val time: String, val text: String)

    fun entries(log: String) = log.lines().filter { it.isNotEmpty() }
        .map { Entry(it.substringBefore(SEPARATOR), it.substringAfter(SEPARATOR)) }

    fun add(log: String, time: String, text: String, keep: Int = 10): String {
        val flat = text.replace('\n', ' ')
        val older = log.lines().filter { it.isNotEmpty() }
        if (older.firstOrNull()?.substringAfter(SEPARATOR) == flat) return log
        return (listOf("$time$SEPARATOR$flat") + older).take(keep).joinToString("\n")
    }
}
