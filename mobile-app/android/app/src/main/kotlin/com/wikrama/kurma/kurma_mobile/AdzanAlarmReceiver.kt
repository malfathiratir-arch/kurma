package com.wikrama.kurma.kurma_mobile

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import androidx.core.content.ContextCompat

class AdzanAlarmReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        val svcIntent = Intent(context, AdzanPlaybackService::class.java).apply {
            action = AdzanPlaybackService.ACTION_START
            putExtra("title", intent.getStringExtra("title") ?: "Waktu Sholat")
            putExtra("timeLabel", intent.getStringExtra("timeLabel") ?: "")
            putExtra("soundMode", intent.getStringExtra("soundMode") ?: "full")
        }
        ContextCompat.startForegroundService(context, svcIntent)
    }
}
