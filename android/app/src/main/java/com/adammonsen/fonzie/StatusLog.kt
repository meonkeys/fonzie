package com.adammonsen.fonzie

/** Recent status lines, newest first, one per line. A repeat replaces the newest line. */
object StatusLog {
    private const val SEPARATOR = ": "

    fun add(log: String, time: String, text: String, keep: Int = 10): String {
        val flat = text.replace('\n', ' ')
        val older = log.lines().filter { it.isNotEmpty() }
        val rest = if (older.firstOrNull()?.substringAfter(SEPARATOR) == flat) older.drop(1) else older
        return (listOf("$time$SEPARATOR$flat") + rest).take(keep).joinToString("\n")
    }
}
