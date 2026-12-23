package com.atya.kafala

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

    /** The server names this channel with every push. */
    private fun createChannel() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val updates = NotificationChannel("updates", getString(R.string.channel_updates), NotificationManager.IMPORTANCE_DEFAULT)
        updates.description = getString(R.string.channel_updates_about)
        getSystemService(NotificationManager::class.java).createNotificationChannel(updates)
    }
}
