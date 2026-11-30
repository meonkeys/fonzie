package com.adammonsen.fonzie

import android.content.ContentProvider
import android.content.ContentValues
import android.net.Uri
import android.os.ParcelFileDescriptor
import java.io.File

/**
 * Lets the system MMS service (another process) read a message we wrote to
 * our cache dir. Not exported: the system grants itself access to the one
 * URI we hand it.
 */
class PduProvider : ContentProvider() {
    override fun onCreate() = true

    override fun openFile(uri: Uri, mode: String): ParcelFileDescriptor {
        val name = File(uri.lastPathSegment ?: error("no file in $uri")).name
        return ParcelFileDescriptor.open(File(context!!.cacheDir, name), ParcelFileDescriptor.MODE_READ_ONLY)
    }

    override fun query(uri: Uri, p: Array<String>?, s: String?, a: Array<String>?, o: String?) = null
    override fun getType(uri: Uri) = "application/vnd.wap.mms-message"
    override fun insert(uri: Uri, values: ContentValues?) = null
    override fun delete(uri: Uri, s: String?, a: Array<String>?) = 0
    override fun update(uri: Uri, v: ContentValues?, s: String?, a: Array<String>?) = 0

    companion object {
        fun uriFor(file: File): Uri = Uri.parse("content://com.adammonsen.fonzie.pdu/${file.name}")
    }
}
