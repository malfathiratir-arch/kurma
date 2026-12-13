import 'dart:convert';
import 'dart:io';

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
    if (clean.endsWith('/')) {
      clean = clean.substring(0, clean.length - 1);
    }
    return clean;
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
    Duration timeout = const Duration(seconds: 8),
  }) async {
    final uri = Uri.parse('${normalizeUrl(baseUrl)}$path');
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
    } on SocketException catch (e) {
      return ApiResult(
        ok: false,
        status: 0,
        error: 'Tidak dapat terhubung ke $baseUrl (${e.message})',
      );
    } catch (e) {
      return ApiResult(ok: false, status: 0, error: e.toString());
    } finally {
      client.close(force: true);
    }
  }

  Future<ApiResult> pingHealth() => request('GET', '/api/health', timeout: const Duration(seconds: 4));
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
        body: {'username': username, 'password': password},
      );

  Future<ApiResult> register(String username, String password, String nama, String kelas) =>
      request(
        'POST',
        '/api/auth/register',
        body: {
          'username': username,
          'password': password,
          'nama': nama,
          'kelas': kelas,
        },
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
