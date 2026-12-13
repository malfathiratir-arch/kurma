import 'package:flutter/services.dart';

class PrefsStore {
  static const _channel = MethodChannel('com.wikrama.kurma/prefs');
  static const cloudServerUrl = 'https://kurma-sistem-api.onrender.com';
  static const localServerUrl = 'http://172.24.28.209:8088';
  static const emulatorServerUrl = 'http://10.0.2.2:8088';
  static const cloudWebUrl = 'https://kurma-sistem.onrender.com';
  static const defaultServerUrl = cloudServerUrl;

  static Future<String?> getString(String key) async {
    try {
      return await _channel.invokeMethod<String>('getString', {'key': key});
    } catch (_) {
      return null;
    }
  }

  static Future<void> setString(String key, String value) async {
    try {
      await _channel.invokeMethod('setString', {'key': key, 'value': value});
    } catch (_) {}
  }

  static Future<void> remove(String key) async {
    try {
      await _channel.invokeMethod('remove', {'key': key});
    } catch (_) {}
  }
}
