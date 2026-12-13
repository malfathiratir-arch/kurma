package com.wikrama.kurma.kurma_mobile

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.media.AudioAttributes
import android.media.MediaPlayer
import android.media.RingtoneManager
import android.os.Build
import android.os.IBinder
import android.os.VibrationEffect
import android.os.Vibrator
import android.os.VibratorManager
import androidx.core.app.NotificationCompat

class AdzanPlaybackService : Service() {
    companion object {
        const val ACTION_START = "com.wikrama.kurma.ACTION_START_ADZAN"
        const val ACTION_STOP = "com.wikrama.kurma.ACTION_STOP_ADZAN"
        private const val CHANNEL_ID = "kurma_adzan_channel_v2"
        private const val NOTIF_ID = 4401

        @Volatile
        var isPlayingNow: Boolean = false
    }

    private var player: MediaPlayer? = null

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        if (intent?.action == ACTION_STOP) {
            stopPlaybackAndSelf()
            return START_NOT_STICKY
        }

        val title = intent?.getStringExtra("title") ?: "Waktu Sholat Telah Tiba"
        val timeLabel = intent?.getStringExtra("timeLabel") ?: ""
        val soundMode = intent?.getStringExtra("soundMode") ?: "full"

        createChannel()

        val openAppIntent = Intent(this, MainActivity::class.java).apply {
            this.flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_SINGLE_TOP
        }
        val openPending = PendingIntent.getActivity(
            this,
            1,
            openAppIntent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        val stopIntent = Intent(this, AdzanPlaybackService::class.java).apply {
            action = ACTION_STOP
        }
        val stopPending = PendingIntent.getService(
            this,
            2,
            stopIntent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        val subtitle = if (timeLabel.isNotEmpty()) {
            "Pukul $timeLabel · Organisasi Kurma"
        } else {
            "Organisasi Kurma · Pengingat Sholat"
        }

        val notif = NotificationCompat.Builder(this, CHANNEL_ID)
            .setSmallIcon(R.mipmap.ic_launcher)
            .setContentTitle("Adzan $title")
            .setContentText(subtitle)
            .setPriority(NotificationCompat.PRIORITY_MAX)
            .setCategory(NotificationCompat.CATEGORY_ALARM)
            .setOngoing(soundMode == "full")
            .setAutoCancel(soundMode != "full")
            .setContentIntent(openPending)
            .addAction(android.R.drawable.ic_media_pause, "Matikan Adzan", stopPending)
            .build()

        startForeground(NOTIF_ID, notif)
        triggerVibrate()

        when (soundMode) {
            "vibrate" -> {
                isPlayingNow = false
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
                    stopForeground(STOP_FOREGROUND_DETACH)
                }
            }
            "chime" -> startNotificationTone()
            else -> startAdzanAudio()
        }

        return START_NOT_STICKY
    }

    private fun startAdzanAudio() {
        releasePlayer()
        try {
            val mp = MediaPlayer()
            val afd = resources.openRawResourceFd(R.raw.adzan)
            if (afd != null) {
                mp.setAudioAttributes(
                    AudioAttributes.Builder()
                        .setUsage(AudioAttributes.USAGE_ALARM)
                        .setContentType(AudioAttributes.CONTENT_TYPE_MUSIC)
                        .build()
                )
                mp.setDataSource(afd.fileDescriptor, afd.startOffset, afd.length)
                afd.close()
                mp.setOnCompletionListener { stopPlaybackAndSelf() }
                mp.setOnErrorListener { _, _, _ ->
                    stopPlaybackAndSelf()
                    true
                }
                mp.prepare()
                mp.start()
                player = mp
                isPlayingNow = true
            } else {
                startNotificationTone()
            }
        } catch (_: Exception) {
            startNotificationTone()
        }
    }

    private fun startNotificationTone() {
        releasePlayer()
        try {
            val uri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION)
            val mp = MediaPlayer().apply {
                setAudioAttributes(
                    AudioAttributes.Builder()
                        .setUsage(AudioAttributes.USAGE_NOTIFICATION)
                        .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                        .build()
                )
                setDataSource(applicationContext, uri)
                setOnCompletionListener { stopPlaybackAndSelf() }
                prepare()
                start()
            }
            player = mp
            isPlayingNow = true
        } catch (_: Exception) {
            stopPlaybackAndSelf()
        }
    }

    private fun triggerVibrate() {
        try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                val vm = getSystemService(Context.VIBRATOR_MANAGER_SERVICE) as VibratorManager
                vm.defaultVibrator.vibrate(VibrationEffect.createOneShot(600, VibrationEffect.DEFAULT_AMPLITUDE))
            } else {
                @Suppress("DEPRECATION")
                val v = getSystemService(Context.VIBRATOR_SERVICE) as Vibrator
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                    v.vibrate(VibrationEffect.createOneShot(600, VibrationEffect.DEFAULT_AMPLITUDE))
                } else {
                    @Suppress("DEPRECATION")
                    v.vibrate(600)
                }
            }
        } catch (_: Exception) {}
    }

    private fun createChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val nm = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
            val ch = NotificationChannel(
                CHANNEL_ID,
                "Adzan & Jadwal Sholat Kurma",
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "Notifikasi dan audio Adzan otomatis saat masuk waktu sholat"
                setSound(null, null)
                enableVibration(true)
            }
            nm.createNotificationChannel(ch)
        }
    }

    private fun releasePlayer() {
        try {
            player?.stop()
        } catch (_: Exception) {}
        try {
            player?.release()
        } catch (_: Exception) {}
        player = null
        isPlayingNow = false
    }

    private fun stopPlaybackAndSelf() {
        releasePlayer()
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
            stopForeground(STOP_FOREGROUND_REMOVE)
        } else {
            @Suppress("DEPRECATION")
            stopForeground(true)
        }
        stopSelf()
    }

    override fun onDestroy() {
        releasePlayer()
        super.onDestroy()
    }
}
