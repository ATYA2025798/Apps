package com.atya.muwalledi

import android.app.NotificationChannel
import android.app.NotificationManager
import android.os.Build
import android.os.Bundle
import io.flutter.embedding.android.FlutterActivity

class MainActivity : FlutterActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        createChannels()
    }

    /** The server names one of these with every push; the user can silence each on its own. */
    private fun createChannels() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val urgent = NotificationChannel("urgent", getString(R.string.channel_urgent), NotificationManager.IMPORTANCE_HIGH)
        urgent.description = getString(R.string.channel_urgent_about)
        val updates = NotificationChannel("updates", getString(R.string.channel_updates), NotificationManager.IMPORTANCE_DEFAULT)
        updates.description = getString(R.string.channel_updates_about)
        getSystemService(NotificationManager::class.java).createNotificationChannels(listOf(urgent, updates))
    }
}
