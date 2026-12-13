package com.wikrama.kurma.kurma_mobile

import android.Manifest
import android.app.AlarmManager
import android.content.Context
import android.content.Intent
import android.content.pm.PackageInfo
import android.content.pm.PackageManager
import android.hardware.Sensor
import android.hardware.SensorEvent
import android.hardware.SensorEventListener
import android.hardware.SensorManager
import android.location.Location
import android.location.LocationManager
import android.media.AudioAttributes
import android.media.MediaPlayer
import android.net.Uri
import android.os.Build
import android.provider.Settings
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.EventChannel
import io.flutter.plugin.common.MethodChannel
import java.io.File

class MainActivity : FlutterActivity() {
    private val prefsChannel = "com.wikrama.kurma/prefs"
    private val updaterChannel = "com.wikrama.kurma/app_updater"
    private val mediaChannel = "com.wikrama.kurma/media"
    private val ibadahChannel = "com.wikrama.kurma/ibadah"
    private val compassChannel = "com.wikrama.kurma/compass"

    private val reqLocCode = 7101
    private val reqNotifCode = 7102
    private var pendingLocResult: MethodChannel.Result? = null
    private var pendingNotifResult: MethodChannel.Result? = null

    private var murottalPlayer: MediaPlayer? = null
    private var murottalPlaying = false

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        val prefs = applicationContext.getSharedPreferences("kurma_mobile_store", Context.MODE_PRIVATE)

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, prefsChannel).setMethodCallHandler { call, result ->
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

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, updaterChannel).setMethodCallHandler { call, result ->
            when (call.method) {
                "getAppVersion" -> {
                    try {
                        val pkgInfo: PackageInfo = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                            packageManager.getPackageInfo(packageName, PackageManager.PackageInfoFlags.of(0))
                        } else {
                            @Suppress("DEPRECATION")
                            packageManager.getPackageInfo(packageName, 0)
                        }
                        val buildNum = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
                            pkgInfo.longVersionCode.toInt()
                        } else {
                            @Suppress("DEPRECATION")
                            pkgInfo.versionCode
                        }
                        result.success(
                            mapOf(
                                "version" to (pkgInfo.versionName ?: "2.0.0"),
                                "buildNumber" to buildNum,
                            )
                        )
                    } catch (_: Exception) {
                        result.success(mapOf("version" to "2.0.0", "buildNumber" to 3))
                    }
                }
                "getUpdatesDir" -> {
                    val dir = File(cacheDir, "updates").apply { mkdirs() }
                    result.success(dir.absolutePath)
                }
                "canInstallPackages" -> {
                    val allowed = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                        packageManager.canRequestPackageInstalls()
                    } else {
                        true
                    }
                    result.success(allowed)
                }
                "openUnknownSourcesSettings" -> {
                    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                        val settingsIntent = Intent(
                            Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES,
                            Uri.parse("package:$packageName")
                        ).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                        startActivity(settingsIntent)
                    }
                    result.success(true)
                }
                "installApk" -> {
                    val path = call.argument<String>("path")
                    if (path.isNullOrBlank()) {
                        result.error("INVALID_PATH", "Lokasi file APK kosong", null)
                        return@setMethodCallHandler
                    }
                    val apkFile = File(path)
                    if (!apkFile.exists()) {
                        result.error("FILE_NOT_FOUND", "File APK tidak ditemukan", null)
                        return@setMethodCallHandler
                    }
                    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O && !packageManager.canRequestPackageInstalls()) {
                        val settingsIntent = Intent(
                            Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES,
                            Uri.parse("package:$packageName")
                        ).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                        startActivity(settingsIntent)
                        result.success("permission_required")
                        return@setMethodCallHandler
                    }
                    try {
                        val contentUri = FileProvider.getUriForFile(this, "$packageName.fileprovider", apkFile)
                        val installIntent = Intent(Intent.ACTION_VIEW).apply {
                            setDataAndType(contentUri, "application/vnd.android.package-archive")
                            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_GRANT_READ_URI_PERMISSION)
                        }
                        startActivity(installIntent)
                        result.success("launched")
                    } catch (e: Exception) {
                        result.error("INSTALL_FAILED", e.message ?: "Gagal membuka installer APK", null)
                    }
                }
                "openBrowser" -> {
                    val url = call.argument<String>("url")
                    if (url.isNullOrBlank()) {
                        result.success(false)
                        return@setMethodCallHandler
                    }
                    try {
                        val intent = Intent(Intent.ACTION_VIEW, Uri.parse(url))
                            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                        startActivity(intent)
                        result.success(true)
                    } catch (_: Exception) {
                        result.success(false)
                    }
                }
                else -> result.notImplemented()
            }
        }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, mediaChannel).setMethodCallHandler { call, result ->
            when (call.method) {
                "playMurottal" -> {
                    val url = call.argument<String>("url") ?: ""
                    if (url.isEmpty()) {
                        result.error("INVALID_URL", "URL murottal kosong", null)
                        return@setMethodCallHandler
                    }
                    stopMurottalPlayer()
                    try {
                        val mp = MediaPlayer().apply {
                            setAudioAttributes(
                                AudioAttributes.Builder()
                                    .setUsage(AudioAttributes.USAGE_MEDIA)
                                    .setContentType(AudioAttributes.CONTENT_TYPE_MUSIC)
                                    .build()
                            )
                            isLooping = true
                            setDataSource(url)
                            setOnPreparedListener {
                                it.start()
                                murottalPlaying = true
                                result.success(true)
                            }
                            setOnErrorListener { _, what, extra ->
                                murottalPlaying = false
                                try {
                                    result.error("AUDIO_ERR", "Gagal memutar murottal ($what/$extra)", null)
                                } catch (_: Exception) {}
                                true
                            }
                            prepareAsync()
                        }
                        murottalPlayer = mp
                    } catch (e: Exception) {
                        murottalPlaying = false
                        result.error("AUDIO_ERR", e.message, null)
                    }
                }
                "stopMurottal" -> {
                    stopMurottalPlayer()
                    result.success(true)
                }
                "isMurottalPlaying" -> result.success(murottalPlaying)
                else -> result.notImplemented()
            }
        }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, ibadahChannel).setMethodCallHandler { call, result ->
            when (call.method) {
                "scheduleAlarms" -> {
                    val items = call.argument<List<Map<String, Any?>>>("alarms") ?: emptyList()
                    val count = AdzanScheduler.saveAndSchedule(applicationContext, items)
                    result.success(count)
                }
                "cancelAlarms" -> {
                    AdzanScheduler.cancelAll(applicationContext)
                    result.success(true)
                }
                "testAdzan" -> {
                    val title = call.argument<String>("title") ?: "Uji Suara Adzan"
                    val timeLabel = call.argument<String>("timeLabel") ?: ""
                    val soundMode = call.argument<String>("soundMode") ?: "full"
                    val svcIntent = Intent(this, AdzanPlaybackService::class.java).apply {
                        action = AdzanPlaybackService.ACTION_START
                        putExtra("title", title)
                        putExtra("timeLabel", timeLabel)
                        putExtra("soundMode", soundMode)
                    }
                    ContextCompat.startForegroundService(this, svcIntent)
                    result.success(true)
                }
                "stopAdzan" -> {
                    val stopIntent = Intent(this, AdzanPlaybackService::class.java).apply {
                        action = AdzanPlaybackService.ACTION_STOP
                    }
                    startService(stopIntent)
                    result.success(true)
                }
                "isAdzanPlaying" -> result.success(AdzanPlaybackService.isPlayingNow)
                "canScheduleExactAlarms" -> {
                    val ok = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                        (getSystemService(Context.ALARM_SERVICE) as AlarmManager).canScheduleExactAlarms()
                    } else {
                        true
                    }
                    result.success(ok)
                }
                "openExactAlarmSettings" -> {
                    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                        startActivity(
                            Intent(Settings.ACTION_REQUEST_SCHEDULE_EXACT_ALARM, Uri.parse("package:$packageName"))
                                .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                        )
                    }
                    result.success(true)
                }
                "requestNotificationPermission" -> {
                    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                        val granted = ContextCompat.checkSelfPermission(
                            this,
                            Manifest.permission.POST_NOTIFICATIONS
                        ) == PackageManager.PERMISSION_GRANTED
                        if (granted) {
                            result.success(true)
                        } else {
                            pendingNotifResult = result
                            ActivityCompat.requestPermissions(
                                this,
                                arrayOf(Manifest.permission.POST_NOTIFICATIONS),
                                reqNotifCode
                            )
                        }
                    } else {
                        result.success(true)
                    }
                }
                "getLocation" -> {
                    val fine = ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
                    val coarse = ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED
                    if (fine || coarse) {
                        result.success(readBestLastLocation())
                    } else {
                        val ask = call.argument<Boolean>("requestIfMissing") ?: false
                        if (!ask) {
                            result.success(mapOf("hasPermission" to false))
                        } else {
                            pendingLocResult = result
                            ActivityCompat.requestPermissions(
                                this,
                                arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION),
                                reqLocCode
                            )
                        }
                    }
                }
                else -> result.notImplemented()
            }
        }

        EventChannel(flutterEngine.dartExecutor.binaryMessenger, compassChannel).setStreamHandler(
            object : EventChannel.StreamHandler, SensorEventListener {
                private var sink: EventChannel.EventSink? = null
                private var sensorManager: SensorManager? = null
                private val gravity = FloatArray(3)
                private val geomagnetic = FloatArray(3)
                private var hasGravity = false
                private var hasMag = false
                private var smoothAzimuth = 0.0
                private var lastEmitMs = 0L

                override fun onListen(arguments: Any?, events: EventChannel.EventSink?) {
                    sink = events
                    val sm = getSystemService(Context.SENSOR_SERVICE) as SensorManager
                    sensorManager = sm
                    val rot = sm.getDefaultSensor(Sensor.TYPE_ROTATION_VECTOR)
                    if (rot != null) {
                        sm.registerListener(this, rot, SensorManager.SENSOR_DELAY_UI)
                    } else {
                        val acc = sm.getDefaultSensor(Sensor.TYPE_ACCELEROMETER)
                        val mag = sm.getDefaultSensor(Sensor.TYPE_MAGNETIC_FIELD)
                        if (acc != null && mag != null) {
                            sm.registerListener(this, acc, SensorManager.SENSOR_DELAY_UI)
                            sm.registerListener(this, mag, SensorManager.SENSOR_DELAY_UI)
                        } else {
                            events?.error("NO_COMPASS", "Sensor kompas/magnetometer tidak tersedia di perangkat ini", null)
                        }
                    }
                }

                override fun onCancel(arguments: Any?) {
                    sensorManager?.unregisterListener(this)
                    sink = null
                }

                override fun onAccuracyChanged(sensor: Sensor?, accuracy: Int) {}

                override fun onSensorChanged(event: SensorEvent) {
                    var azimuthDeg: Double? = null
                    if (event.sensor.type == Sensor.TYPE_ROTATION_VECTOR) {
                        val rotMatrix = FloatArray(9)
                        val orientation = FloatArray(3)
                        SensorManager.getRotationMatrixFromVector(rotMatrix, event.values)
                        SensorManager.getOrientation(rotMatrix, orientation)
                        azimuthDeg = (Math.toDegrees(orientation[0].toDouble()) + 360.0) % 360.0
                    } else if (event.sensor.type == Sensor.TYPE_ACCELEROMETER) {
                        val alpha = 0.2f
                        for (i in 0..2) gravity[i] = alpha * event.values[i] + (1 - alpha) * gravity[i]
                        hasGravity = true
                    } else if (event.sensor.type == Sensor.TYPE_MAGNETIC_FIELD) {
                        val alpha = 0.2f
                        for (i in 0..2) geomagnetic[i] = alpha * event.values[i] + (1 - alpha) * geomagnetic[i]
                        hasMag = true
                    }

                    if (azimuthDeg == null && hasGravity && hasMag) {
                        val r = FloatArray(9)
                        val iMat = FloatArray(9)
                        if (SensorManager.getRotationMatrix(r, iMat, gravity, geomagnetic)) {
                            val orientation = FloatArray(3)
                            SensorManager.getOrientation(r, orientation)
                            azimuthDeg = (Math.toDegrees(orientation[0].toDouble()) + 360.0) % 360.0
                        }
                    }

                    val deg = azimuthDeg ?: return
                    val now = System.currentTimeMillis()
                    if (now - lastEmitMs < 40L) return
                    lastEmitMs = now

                    // Shortest-angle low-pass smoothing to prevent 359° -> 0° flicker.
                    var delta = deg - smoothAzimuth
                    if (delta > 180.0) delta -= 360.0
                    if (delta < -180.0) delta += 360.0
                    smoothAzimuth = (smoothAzimuth + 0.25 * delta + 360.0) % 360.0

                    sink?.success(
                        mapOf(
                            "azimuth" to smoothAzimuth,
                            "accuracy" to event.accuracy
                        )
                    )
                }
            }
        )
    }

    private fun readBestLastLocation(): Map<String, Any?> {
        val lm = getSystemService(Context.LOCATION_SERVICE) as LocationManager
        val providers = lm.getProviders(true)
        var best: Location? = null
        for (p in providers) {
            try {
                val loc = lm.getLastKnownLocation(p) ?: continue
                if (best == null || loc.accuracy < best.accuracy) {
                    best = loc
                }
            } catch (_: SecurityException) {}
        }
        return if (best != null) {
            mapOf(
                "hasPermission" to true,
                "lat" to best.latitude,
                "lng" to best.longitude,
                "provider" to (best.provider ?: "gps")
            )
        } else {
            mapOf("hasPermission" to true)
        }
    }

    override fun onRequestPermissionsResult(requestCode: Int, permissions: Array<out String>, grantResults: IntArray) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults)
        when (requestCode) {
            reqLocCode -> {
                val granted = grantResults.isNotEmpty() && grantResults.any { it == PackageManager.PERMISSION_GRANTED }
                val res = pendingLocResult
                pendingLocResult = null
                if (granted) {
                    res?.success(readBestLastLocation())
                } else {
                    res?.success(mapOf("hasPermission" to false))
                }
            }
            reqNotifCode -> {
                val granted = grantResults.isNotEmpty() && grantResults[0] == PackageManager.PERMISSION_GRANTED
                val res = pendingNotifResult
                pendingNotifResult = null
                res?.success(granted)
            }
        }
    }

    private fun stopMurottalPlayer() {
        try {
            murottalPlayer?.stop()
        } catch (_: Exception) {}
        try {
            murottalPlayer?.release()
        } catch (_: Exception) {}
        murottalPlayer = null
        murottalPlaying = false
    }

    override fun onDestroy() {
        stopMurottalPlayer()
        super.onDestroy()
    }
}
