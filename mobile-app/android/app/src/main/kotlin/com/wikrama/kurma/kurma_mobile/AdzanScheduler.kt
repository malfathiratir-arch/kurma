package com.wikrama.kurma.kurma_mobile

import android.app.AlarmManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build
import org.json.JSONArray
import org.json.JSONObject

object AdzanScheduler {
    private const val PREF_NAME = "kurma_adzan_alarms"
    private const val KEY_ALARMS = "scheduled_json"
    private const val BASE_REQUEST_CODE = 2100
    private const val MAX_SLOTS = 25

    fun saveAndSchedule(context: Context, items: List<Map<String, Any?>>): Int {
        cancelAll(context)
        val arr = JSONArray()
        val now = System.currentTimeMillis()
        var scheduledCount = 0

        items.forEachIndexed { idx, item ->
            if (idx >= MAX_SLOTS) return@forEachIndexed
            val triggerAt = (item["triggerAtMs"] as? Number)?.toLong() ?: 0L
            val title = item["title"]?.toString() ?: "Waktu Sholat"
            val timeLabel = item["timeLabel"]?.toString() ?: ""
            val soundMode = item["soundMode"]?.toString() ?: "full"

            if (triggerAt > now + 2000L) {
                val obj = JSONObject().apply {
                    put("id", BASE_REQUEST_CODE + idx)
                    put("triggerAtMs", triggerAt)
                    put("title", title)
                    put("timeLabel", timeLabel)
                    put("soundMode", soundMode)
                }
                arr.put(obj)
                if (scheduleSingle(context, BASE_REQUEST_CODE + idx, triggerAt, title, timeLabel, soundMode)) {
                    scheduledCount++
                }
            }
        }

        context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
            .edit()
            .putString(KEY_ALARMS, arr.toString())
            .apply()

        return scheduledCount
    }

    fun rescheduleSaved(context: Context) {
        val raw = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
            .getString(KEY_ALARMS, null) ?: return
        try {
            val arr = JSONArray(raw)
            val now = System.currentTimeMillis()
            for (i in 0 until arr.length()) {
                val obj = arr.getJSONObject(i)
                val id = obj.optInt("id", BASE_REQUEST_CODE + i)
                val triggerAt = obj.optLong("triggerAtMs", 0L)
                val title = obj.optString("title", "Waktu Sholat")
                val timeLabel = obj.optString("timeLabel", "")
                val soundMode = obj.optString("soundMode", "full")
                if (triggerAt > now + 2000L) {
                    scheduleSingle(context, id, triggerAt, title, timeLabel, soundMode)
                }
            }
        } catch (_: Exception) {}
    }

    fun cancelAll(context: Context) {
        val am = context.getSystemService(Context.ALARM_SERVICE) as AlarmManager
        for (i in 0 until MAX_SLOTS) {
            val intent = Intent(context, AdzanAlarmReceiver::class.java)
            val pi = PendingIntent.getBroadcast(
                context,
                BASE_REQUEST_CODE + i,
                intent,
                PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
            )
            am.cancel(pi)
        }
        context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
            .edit()
            .remove(KEY_ALARMS)
            .apply()
    }

    private fun scheduleSingle(
        context: Context,
        requestCode: Int,
        triggerAtMs: Long,
        title: String,
        timeLabel: String,
        soundMode: String
    ): Boolean {
        val am = context.getSystemService(Context.ALARM_SERVICE) as AlarmManager
        val intent = Intent(context, AdzanAlarmReceiver::class.java).apply {
            putExtra("title", title)
            putExtra("timeLabel", timeLabel)
            putExtra("soundMode", soundMode)
        }
        val pi = PendingIntent.getBroadcast(
            context,
            requestCode,
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        return try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                if (am.canScheduleExactAlarms()) {
                    am.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, triggerAtMs, pi)
                } else {
                    am.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, triggerAtMs, pi)
                }
            } else if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                am.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, triggerAtMs, pi)
            } else {
                am.setExact(AlarmManager.RTC_WAKEUP, triggerAtMs, pi)
            }
            true
        } catch (_: SecurityException) {
            try {
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                    am.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, triggerAtMs, pi)
                } else {
                    am.set(AlarmManager.RTC_WAKEUP, triggerAtMs, pi)
                }
                true
            } catch (_: Exception) {
                false
            }
        }
    }
}
