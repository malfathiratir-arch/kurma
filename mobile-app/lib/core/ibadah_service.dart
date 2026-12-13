import 'dart:async';
import 'dart:convert';
import 'package:flutter/services.dart';
import 'prayer_times.dart';
import 'prefs_store.dart';

class CompassSample {
  final double azimuthDeg;
  final int accuracy;

  const CompassSample({required this.azimuthDeg, required this.accuracy});
}

class IbadahSettings {
  final String cityName;
  final double lat;
  final double lng;
  final double tzHours;
  final bool autoAdzan;
  final String soundMode; // 'full' | 'chime' | 'vibrate'
  final Map<String, bool> enabledPrayers;

  const IbadahSettings({
    required this.cityName,
    required this.lat,
    required this.lng,
    required this.tzHours,
    required this.autoAdzan,
    required this.soundMode,
    required this.enabledPrayers,
  });

  static IbadahSettings defaults() => const IbadahSettings(
        cityName: 'Bogor (SMK Wikrama)',
        lat: -6.6435,
        lng: 106.8427,
        tzHours: 7,
        autoAdzan: true,
        soundMode: 'full',
        enabledPrayers: {
          'subuh': true,
          'dzuhur': true,
          'ashar': true,
          'maghrib': true,
          'isya': true,
        },
      );

  IbadahSettings copyWith({
    String? cityName,
    double? lat,
    double? lng,
    double? tzHours,
    bool? autoAdzan,
    String? soundMode,
    Map<String, bool>? enabledPrayers,
  }) =>
      IbadahSettings(
        cityName: cityName ?? this.cityName,
        lat: lat ?? this.lat,
        lng: lng ?? this.lng,
        tzHours: tzHours ?? this.tzHours,
        autoAdzan: autoAdzan ?? this.autoAdzan,
        soundMode: soundMode ?? this.soundMode,
        enabledPrayers: enabledPrayers ?? Map<String, bool>.from(this.enabledPrayers),
      );
}

class IbadahService {
  static const _ibadahChannel = MethodChannel('com.wikrama.kurma/ibadah');
  static const _mediaChannel = MethodChannel('com.wikrama.kurma/media');
  static const _compassChannel = EventChannel('com.wikrama.kurma/compass');

  static Future<IbadahSettings> loadSettings() async {
    final def = IbadahSettings.defaults();
    try {
      final raw = await PrefsStore.getString('ibadah_settings_v2');
      if (raw == null || raw.isEmpty) return def;
      final m = jsonDecode(raw) as Map<String, dynamic>;
      final enabledRaw = (m['enabledPrayers'] as Map?) ?? def.enabledPrayers;
      return IbadahSettings(
        cityName: (m['cityName'] ?? def.cityName).toString(),
        lat: (m['lat'] as num?)?.toDouble() ?? def.lat,
        lng: (m['lng'] as num?)?.toDouble() ?? def.lng,
        tzHours: (m['tzHours'] as num?)?.toDouble() ?? def.tzHours,
        autoAdzan: m['autoAdzan'] != false,
        soundMode: (m['soundMode'] ?? def.soundMode).toString(),
        enabledPrayers: {
          'subuh': enabledRaw['subuh'] != false,
          'dzuhur': enabledRaw['dzuhur'] != false,
          'ashar': enabledRaw['ashar'] != false,
          'maghrib': enabledRaw['maghrib'] != false,
          'isya': enabledRaw['isya'] != false,
        },
      );
    } catch (_) {
      return def;
    }
  }

  static Future<void> saveSettings(IbadahSettings s) async {
    await PrefsStore.setString(
      'ibadah_settings_v2',
      jsonEncode({
        'cityName': s.cityName,
        'lat': s.lat,
        'lng': s.lng,
        'tzHours': s.tzHours,
        'autoAdzan': s.autoAdzan,
        'soundMode': s.soundMode,
        'enabledPrayers': s.enabledPrayers,
      }),
    );
  }

  static Future<int> syncAlarms(IbadahSettings s) async {
    try {
      if (!s.autoAdzan) {
        await _ibadahChannel.invokeMethod('cancelAlarms');
        return 0;
      }

      final now = DateTime.now();
      final schedules = [
        PrayerCalculator.computeDay(now, s.lat, s.lng, s.tzHours),
        PrayerCalculator.computeDay(now.add(const Duration(days: 1)), s.lat, s.lng, s.tzHours),
      ];

      final alarms = <Map<String, dynamic>>[];
      for (final day in schedules) {
        for (final slot in day.slots) {
          if (!slot.hasAdzan) continue;
          if (s.enabledPrayers[slot.key] != true) continue;
          if (!slot.time.isAfter(now.add(const Duration(seconds: 2)))) continue;
          final hh = slot.time.hour.toString().padLeft(2, '0');
          final mm = slot.time.minute.toString().padLeft(2, '0');
          alarms.add({
            'triggerAtMs': slot.time.millisecondsSinceEpoch,
            'title': slot.label,
            'timeLabel': '$hh:$mm',
            'soundMode': s.soundMode,
          });
        }
      }

      final count = await _ibadahChannel.invokeMethod<int>('scheduleAlarms', {'alarms': alarms});
      return count ?? 0;
    } catch (_) {
      return 0;
    }
  }

  static Future<bool> requestNotificationPermission() async {
    try {
      return await _ibadahChannel.invokeMethod<bool>('requestNotificationPermission') ?? false;
    } catch (_) {
      return false;
    }
  }

  static Future<bool> canScheduleExactAlarms() async {
    try {
      return await _ibadahChannel.invokeMethod<bool>('canScheduleExactAlarms') ?? true;
    } catch (_) {
      return true;
    }
  }

  static Future<void> openExactAlarmSettings() async {
    try {
      await _ibadahChannel.invokeMethod('openExactAlarmSettings');
    } catch (_) {}
  }

  static Future<Map<String, dynamic>> getGpsLocation({bool requestIfMissing = false}) async {
    try {
      final res = await _ibadahChannel.invokeMapMethod<String, dynamic>(
        'getLocation',
        {'requestIfMissing': requestIfMissing},
      );
      return res ?? {'hasPermission': false};
    } catch (_) {
      return {'hasPermission': false};
    }
  }

  static Future<void> testAdzan(String soundMode, {String title = 'Uji Adzan Kurma'}) async {
    try {
      final now = DateTime.now();
      final hh = now.hour.toString().padLeft(2, '0');
      final mm = now.minute.toString().padLeft(2, '0');
      await _ibadahChannel.invokeMethod('testAdzan', {
        'title': title,
        'timeLabel': '$hh:$mm',
        'soundMode': soundMode,
      });
    } catch (_) {}
  }

  static Future<void> stopAdzan() async {
    try {
      await _ibadahChannel.invokeMethod('stopAdzan');
    } catch (_) {}
  }

  static Future<bool> isAdzanPlaying() async {
    try {
      return await _ibadahChannel.invokeMethod<bool>('isAdzanPlaying') ?? false;
    } catch (_) {
      return false;
    }
  }

  static Future<bool> playMurottal(String url) async {
    try {
      return await _mediaChannel.invokeMethod<bool>('playMurottal', {'url': url}) ?? false;
    } catch (_) {
      return false;
    }
  }

  static Future<void> stopMurottal() async {
    try {
      await _mediaChannel.invokeMethod('stopMurottal');
    } catch (_) {}
  }

  static Stream<CompassSample> compassStream() {
    return _compassChannel.receiveBroadcastStream().map((event) {
      if (event is Map) {
        return CompassSample(
          azimuthDeg: (event['azimuth'] as num?)?.toDouble() ?? 0.0,
          accuracy: (event['accuracy'] as num?)?.toInt() ?? 2,
        );
      }
      return const CompassSample(azimuthDeg: 0.0, accuracy: 2);
    });
  }
}
