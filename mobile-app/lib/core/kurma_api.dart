import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'prefs_store.dart';

class ApiResult {
  final bool ok;
  final int status;
  final dynamic data;
  final String? error;

  const ApiResult({
    required this.ok,
    required this.status,
    this.data,
    this.error,
  });
}

class KurmaApi {
  String baseUrl;
  String? token;

  KurmaApi({required this.baseUrl, this.token});

  String normalizeUrl(String url) {
    var clean = url.trim();
    if (clean.isNotEmpty && !clean.startsWith('http://') && !clean.startsWith('https://')) {
      clean = clean.contains('onrender.com') ? 'https://$clean' : 'http://$clean';
    }
    while (clean.endsWith('/')) {
      clean = clean.substring(0, clean.length - 1);
    }
    return clean;
  }

  String inferWebUrl() {
    final norm = normalizeUrl(baseUrl);
    if (norm.contains('kurma-sistem-api.onrender.com')) {
      return PrefsStore.cloudWebUrl;
    }
    final uri = Uri.tryParse(norm);
    if (uri != null && (uri.host == '10.0.2.2' || uri.host.startsWith('192.168.') || uri.host.startsWith('172.') || uri.host.startsWith('10.') || uri.host == '127.0.0.1')) {
      return '${uri.scheme}://${uri.host}:8000';
    }
    return PrefsStore.cloudWebUrl;
  }

  String resolveMediaUrl(String? rawPath) {
    if (rawPath == null || rawPath.isEmpty) return '';
    if (rawPath.startsWith('http://') || rawPath.startsWith('https://')) {
      return rawPath;
    }
    final prefix = normalizeUrl(baseUrl);
    return rawPath.startsWith('/') ? '$prefix$rawPath' : '$prefix/$rawPath';
  }

  Future<ApiResult> request(
    String method,
    String path, {
    Map<String, dynamic>? body,
    Duration timeout = const Duration(seconds: 45),
  }) async {
    final targetBase = normalizeUrl(baseUrl);
    final uri = Uri.parse('$targetBase$path');
    final client = HttpClient()..connectionTimeout = timeout;

    try {
      final req = await client.openUrl(method, uri).timeout(timeout);
      req.headers.set('Accept', 'application/json');
      if (token != null && token!.isNotEmpty) {
        req.headers.set('Authorization', 'Bearer $token');
      }
      if (body != null) {
        req.headers.contentType = ContentType.json;
        req.add(utf8.encode(jsonEncode(body)));
      }

      final res = await req.close().timeout(timeout);
      final text = await res.transform(utf8.decoder).join().timeout(timeout);

      dynamic parsed;
      if (text.isNotEmpty) {
        try {
          parsed = jsonDecode(text);
        } catch (_) {
          parsed = text;
        }
      }

      if (res.statusCode >= 200 && res.statusCode < 300) {
        return ApiResult(ok: true, status: res.statusCode, data: parsed);
      }

      final errMsg = (parsed is Map && parsed['message'] != null)
          ? parsed['message'].toString()
          : (parsed is Map && parsed['error'] != null)
              ? parsed['error'].toString()
              : 'HTTP ${res.statusCode}';

      return ApiResult(ok: false, status: res.statusCode, data: parsed, error: errMsg);
    } on TimeoutException {
      return ApiResult(
        ok: false,
        status: 0,
        error: 'Server $targetBase lambat merespons (timeout ${timeout.inSeconds} dtk). Jika server Render baru bangun, tunggu sebentar lalu coba lagi.',
      );
    } on SocketException catch (e) {
      return ApiResult(
        ok: false,
        status: 0,
        error: 'Tidak dapat terhubung ke $targetBase (${e.message})',
      );
    } catch (e) {
      return ApiResult(ok: false, status: 0, error: e.toString());
    } finally {
      client.close(force: true);
    }
  }

  Future<ApiResult> pingHealth() => request('GET', '/api/health', timeout: const Duration(seconds: 45));
  Future<ApiResult> fetchDashboard() => request('GET', '/api/dashboard');
  Future<ApiResult> fetchPengajian() => request('GET', '/api/pengajian');
  Future<ApiResult> fetchPengurus() => request('GET', '/api/pengurus');
  Future<ApiResult> fetchGelarTerpal() => request('GET', '/api/gelar-terpal');
  Future<ApiResult> fetchPiket() => request('GET', '/api/piket');
  Future<ApiResult> fetchAbsensi() => request('GET', '/api/absensi');
  Future<ApiResult> fetchSumbangan() => request('GET', '/api/sumbangan');
  Future<ApiResult> fetchDakwah() => request('GET', '/api/dakwah');
  Future<ApiResult> fetchUangMakan() => request('GET', '/api/uang-makan');

  Future<ApiResult> login(String username, String password) => request(
        'POST',
        '/api/auth/login',
        body: {'username': username.trim(), 'password': password},
        timeout: const Duration(seconds: 60),
      );

  Future<ApiResult> register(String username, String password, String nama, String kelas) =>
      request(
        'POST',
        '/api/auth/register',
        body: {
          'username': username.trim(),
          'password': password,
          'nama': nama.trim(),
          'kelas': kelas.trim(),
        },
        timeout: const Duration(seconds: 60),
      );

  Future<ApiResult> postKomentar(int pengajianId, String isi) => request(
        'POST',
        '/api/pengajian/$pengajianId/komentar',
        body: {'isi': isi},
      );

  Future<ApiResult> updatePengajian(int pengajianId, Map<String, dynamic> payload) => request(
        'PUT',
        '/api/pengajian/$pengajianId',
        body: payload,
      );

  Future<ApiResult> postMasukan(String nama, String rombel, String masukan) => request(
        'POST',
        '/api/masukan',
        body: {'nama': nama, 'rombel': rombel, 'masukan': masukan},
      );

  Future<ApiResult> postUangMakan(String nama, String kelas, int nominal) => request(
        'POST',
        '/api/uang-makan',
        body: {'nama': nama, 'kelas': kelas, 'nominal': nominal},
      );
}
