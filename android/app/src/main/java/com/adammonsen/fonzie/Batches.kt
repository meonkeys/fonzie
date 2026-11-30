package com.adammonsen.fonzie

object Batches {
    /** Splits [items], in order, into batches whose total size stays within [maxSize] where possible. */
    fun <T> bySize(items: List<T>, maxSize: Int, sizeOf: (T) -> Int): List<List<T>> {
        val batches = mutableListOf<MutableList<T>>()
        var size = 0
        for (item in items) {
            val itemSize = sizeOf(item)
            if (batches.isEmpty() || size + itemSize > maxSize) {
                batches += mutableListOf<T>()
                size = 0
            }
            batches.last() += item
            size += itemSize
        }
        return batches
    }
}
