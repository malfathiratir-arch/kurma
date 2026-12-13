import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/services.dart';
import 'kurma_api.dart';
import 'prefs_store.dart';

class LocalVersionInfo {
  final String version;
  final int buildNumber;

  const LocalVersionInfo({required this.version, required this.buildNumber});
}

class RemoteUpdateInfo {
  final String version;
  final int buildNumber;
  final String releasedAt;
  final String apkName;
  final String apkUrl;
  final int sizeBytes;
  final String sizeLabel;
  final String? sha256;
  final List<String> changelog;
  final bool hasNewerVersion;

  const RemoteUpdateInfo({
    required this.version,
    required this.buildNumber,
    required this.releasedAt,
    required this.apkName,
    required this.apkUrl,
    required this.sizeBytes,
    required this.sizeLabel,
    required this.sha256,
    required this.changelog,
    required this.hasNewerVersion,
  });
}

class UpdateCheckResult {
  final bool ok;
  final LocalVersionInfo local;
  final RemoteUpdateInfo? remote;
  final String? error;

  const UpdateCheckResult({
    required this.ok,
    required this.local,
    this.remote,
    this.error,
  });
}

class AppUpdater {
  static const _channel = MethodChannel('com.wikrama.kurma/app_updater');
  static const fallbackVersion = '1.1.0';
  static const fallbackBuild = 2;

  static Future<LocalVersionInfo> getLocalVersion() async {
    try {
      final raw = await _channel.invokeMapMethod<String, dynamic>('getAppVersion');
      if (raw != null) {
        return LocalVersionInfo(
          version: (raw['version'] ?? fallbackVersion).toString(),
          buildNumber: (raw['buildNumber'] as num?)?.toInt() ?? fallbackBuild,
        );
      }
    } catch (_) {}
    return const LocalVersionInfo(version: fallbackVersion, buildNumber: fallbackBuild);
  }

  static bool isNewerVersion(LocalVersionInfo local, String remoteVersion, int remoteBuild) {
    if (remoteBuild > local.buildNumber) return true;
    if (remoteBuild < local.buildNumber) return false;

    final lParts = local.version.split('.').map((e) => int.tryParse(e.trim()) ?? 0).toList();
    final rParts = remoteVersion.split('.').map((e) => int.tryParse(e.trim()) ?? 0).toList();
    final maxLen = lParts.length > rParts.length ? lParts.length : rParts.length;
    for (int i = 0; i < maxLen; i++) {
      final lv = i < lParts.length ? lParts[i] : 0;
      final rv = i < rParts.length ? rParts[i] : 0;
      if (rv > lv) return true;
      if (rv < lv) return false;
    }
    return false;
  }

  static Future<UpdateCheckResult> checkForUpdate(KurmaApi api) async {
    final local = await getLocalVersion();
    final candidates = <String>[
      '${PrefsStore.cloudWebUrl}/api/app-version',
    ];
    final localWeb = api.inferWebUrl();
    if (localWeb != PrefsStore.cloudWebUrl) {
      candidates.add('$localWeb/api/app-version');
    }

    String? lastError;
    for (final endpoint in candidates) {
      final client = HttpClient()..connectionTimeout = const Duration(seconds: 45);
      try {
        final req = await client.getUrl(Uri.parse(endpoint)).timeout(const Duration(seconds: 45));
        req.headers.set('Accept', 'application/json');
        final res = await req.close().timeout(const Duration(seconds: 45));
        final body = await res.transform(utf8.decoder).join().timeout(const Duration(seconds: 20));
        if (res.statusCode >= 200 && res.statusCode < 300) {
          final jsonMap = jsonDecode(body);
          if (jsonMap is Map<String, dynamic>) {
            final version = (jsonMap['version'] ?? fallbackVersion).toString();
            final buildNum = (jsonMap['buildNumber'] as num?)?.toInt() ?? 1;
            final apkUrlRaw = (jsonMap['apkUrl'] ?? '${PrefsStore.cloudWebUrl}/download/kurma-app.apk').toString();
            final sizeBytes = (jsonMap['sizeBytes'] as num?)?.toInt() ?? 0;
            final sizeLabel = (jsonMap['sizeLabel'] ??
                    (sizeBytes > 0 ? '${(sizeBytes / 1048576).toStringAsFixed(1)} MB' : '—'))
                .toString();
            final changelog = (jsonMap['changelog'] as List? ?? const [])
                .map((e) => e.toString())
                .where((e) => e.trim().isNotEmpty)
                .toList();

            return UpdateCheckResult(
              ok: true,
              local: local,
              remote: RemoteUpdateInfo(
                version: version,
                buildNumber: buildNum,
                releasedAt: (jsonMap['releasedAt'] ?? '').toString(),
                apkName: (jsonMap['apkName'] ?? 'KurmaSistem-v$version.apk').toString(),
                apkUrl: apkUrlRaw,
                sizeBytes: sizeBytes,
                sizeLabel: sizeLabel,
                sha256: jsonMap['sha256']?.toString(),
                changelog: changelog,
                hasNewerVersion: isNewerVersion(local, version, buildNum),
              ),
            );
          }
        }
        lastError = 'Server merespons HTTP ${res.statusCode}';
      } on TimeoutException {
        lastError = 'Timeout saat menghubungi server pembaruan ($endpoint)';
      } on SocketException catch (e) {
        lastError = 'Tidak dapat terhubung ke $endpoint (${e.message})';
      } catch (e) {
        lastError = e.toString();
      } finally {
        client.close(force: true);
      }
    }

    return UpdateCheckResult(
      ok: false,
      local: local,
      error: lastError ?? 'Gagal mengecek pembaruan',
    );
  }

  /// Downloads the APK file cleanly with progress updates and triggers Android installer.
  /// Returns `'launched'`, `'permission_required'`, or throws a descriptive error string.
  static Future<String> downloadAndInstallApk({
    required String apkUrl,
    required void Function(int receivedBytes, int totalBytes) onProgress,
    int? expectedSizeBytes,
  }) async {
    final updatesDir = await _channel.invokeMethod<String>('getUpdatesDir');
    if (updatesDir == null || updatesDir.isEmpty) {
      throw Exception('Direktori cache unduhan Android tidak tersedia.');
    }

    final file = File('$updatesDir/kurma-update.apk');
    if (await file.exists()) {
      await file.delete();
    }

    final client = HttpClient()..connectionTimeout = const Duration(seconds: 45);
    IOSink? sink;

    try {
      final req = await client.getUrl(Uri.parse(apkUrl)).timeout(const Duration(seconds: 45));
      final res = await req.close().timeout(const Duration(seconds: 60));
      if (res.statusCode < 200 || res.statusCode >= 300) {
        throw Exception('Unduhan gagal (HTTP ${res.statusCode}).');
      }

      final headerTotal = res.contentLength > 0 ? res.contentLength : (expectedSizeBytes ?? 0);
      sink = file.openWrite();
      int received = 0;

      await for (final chunk in res) {
        sink.add(chunk);
        received += chunk.length;
        onProgress(received, headerTotal);
      }
      await sink.flush();
      await sink.close();
      sink = null;

      if (received < 1024 * 500) {
        throw Exception('File APK yang terunduh tidak lengkap ($received bytes).');
      }

      // Verify ZIP / APK magic header ('PK') before handing off to Android package installer.
      final headerBytes = await file.openRead(0, 2).fold<List<int>>([], (acc, c) => [...acc, ...c]);
      if (headerBytes.length < 2 || headerBytes[0] != 0x50 || headerBytes[1] != 0x4B) {
        throw Exception('File unduhan bukan paket APK yang valid.');
      }

      final installStatus = await _channel.invokeMethod<String>('installApk', {'path': file.path});
      return installStatus ?? 'launched';
    } finally {
      await sink?.close();
      client.close(force: true);
    }
  }

  static Future<String> triggerExistingApkInstall() async {
    final updatesDir = await _channel.invokeMethod<String>('getUpdatesDir');
    if (updatesDir == null) return 'missing';
    final file = File('$updatesDir/kurma-update.apk');
    if (!await file.exists()) return 'missing';
    final res = await _channel.invokeMethod<String>('installApk', {'path': file.path});
    return res ?? 'launched';
  }

  static Future<bool> openBrowser(String url) async {
    try {
      return await _channel.invokeMethod<bool>('openBrowser', {'url': url}) ?? false;
    } catch (_) {
      return false;
    }
  }
}
