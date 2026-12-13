package com.wikrama.kurma.kurma_mobile

import android.content.Context
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel

class MainActivity : FlutterActivity() {
    private val channelName = "com.wikrama.kurma/prefs"

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        val prefs = applicationContext.getSharedPreferences("kurma_mobile_store", Context.MODE_PRIVATE)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, channelName).setMethodCallHandler { call, result ->
            when (call.method) {
                "getString" -> {
                    val key = call.argument<String>("key")
                    result.success(if (key != null) prefs.getString(key, null) else null)
                }
                "setString" -> {
                    val key = call.argument<String>("key")
                    val value = call.argument<String>("value")
                    if (key != null) {
                        prefs.edit().putString(key, value).apply()
                    }
                    result.success(true)
                }
                "remove" -> {
                    val key = call.argument<String>("key")
                    if (key != null) {
                        prefs.edit().remove(key).apply()
                    }
                    result.success(true)
                }
                else -> result.notImplemented()
            }
        }
    }
}
