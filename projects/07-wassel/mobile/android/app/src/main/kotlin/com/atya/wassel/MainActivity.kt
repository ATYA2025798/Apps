package com.atya.wassel

import android.app.NotificationChannel
import android.app.NotificationManager
import android.os.Build
import android.os.Bundle
import io.flutter.embedding.android.FlutterActivity

class MainActivity : FlutterActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        createChannel()
    }

    /** The server names this channel with every push. The "sharing location" notification has its own (geolocator). */
    private fun createChannel() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val urgent = NotificationChannel("urgent", getString(R.string.channel_urgent), NotificationManager.IMPORTANCE_HIGH)
        urgent.description = getString(R.string.channel_urgent_about)
        getSystemService(NotificationManager::class.java).createNotificationChannel(urgent)
    }
}
