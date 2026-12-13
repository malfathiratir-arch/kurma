import 'dart:async';
import 'dart:convert';
import 'dart:ui';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'core/app_theme.dart';
import 'core/app_updater.dart';
import 'core/kurma_api.dart';
import 'core/prefs_store.dart';
import 'screens/akun_tab.dart';
import 'screens/beranda_tab.dart';
import 'screens/layanan_tab.dart';
import 'screens/pengajian_tab.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.light,
      systemNavigationBarColor: KurmaColors.canvas,
      systemNavigationBarIconBrightness: Brightness.light,
    ),
  );
  runApp(const KurmaApp());
}

class KurmaApp extends StatelessWidget {
  const KurmaApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Kurma Sistem',
      debugShowCheckedModeBanner: false,
      theme: buildKurmaTheme(),
      home: const KurmaShell(),
    );
  }
}

class KurmaShell extends StatefulWidget {
  const KurmaShell({super.key});

  @override
  State<KurmaShell> createState() => _KurmaShellState();
}

class _KurmaShellState extends State<KurmaShell> {
  static const _scenes = [
    ('assets/images/makkah-hero.jpg', 'Makkah Senja'),
    ('assets/images/makkah-night.jpg', 'Ka\'bah Malam'),
    ('assets/images/madinah-courtyard.jpg', 'Madinah Pagi'),
  ];

  int _tabIdx = 0;
  int _sceneIdx = 0;
  Timer? _sceneTimer;
  late KurmaApi _api;
  String _serverUrl = PrefsStore.defaultServerUrl;
  Map<String, dynamic>? _user;
  bool _loading = true;
  String? _syncNotice;
  UpdateCheckResult? _updateCheck;
  bool _updateBannerDismissed = false;

  Map<String, dynamic> _dashboard = {};
  List<Map<String, dynamic>> _pengajian = [];
  List<Map<String, dynamic>> _pengurus = [];
  List<Map<String, dynamic>> _terpal = [];
  List<Map<String, dynamic>> _piket = [];
  List<Map<String, dynamic>> _absensi = [];
  List<String> _absensiTanggal = [];
  List<Map<String, dynamic>> _sumbangan = [];
  List<Map<String, dynamic>> _dakwah = [];

  @override
  void initState() {
    super.initState();
    _api = KurmaApi(baseUrl: _serverUrl);
    _sceneTimer = Timer.periodic(const Duration(minutes: 2), (_) {
      if (mounted) setState(() => _sceneIdx = (_sceneIdx + 1) % _scenes.length);
    });
    _bootstrap();
  }

  @override
  void dispose() {
    _sceneTimer?.cancel();
    super.dispose();
  }

  Future<void> _bootstrap() async {
    final savedUrl = await PrefsStore.getString('server_url');
    final migratedCloud = await PrefsStore.getString('migrated_cloud_v110');
    final savedToken = await PrefsStore.getString('jwt_token');
    final savedUserRaw = await PrefsStore.getString('user_json');
    final cachedDash = await PrefsStore.getString('cache_dashboard');
    final cachedPengajian = await PrefsStore.getString('cache_pengajian');

    if (migratedCloud != '1') {
      if (savedUrl == null || savedUrl.trim().isEmpty || savedUrl.trim() == PrefsStore.localServerUrl) {
        _serverUrl = PrefsStore.cloudServerUrl;
        await PrefsStore.setString('server_url', PrefsStore.cloudServerUrl);
      } else {
        _serverUrl = savedUrl.trim();
      }
      await PrefsStore.setString('migrated_cloud_v110', '1');
    } else if (savedUrl != null && savedUrl.trim().isNotEmpty) {
      _serverUrl = savedUrl.trim();
    }
    if (savedUserRaw != null && savedUserRaw.isNotEmpty) {
      try {
        _user = Map<String, dynamic>.from(jsonDecode(savedUserRaw) as Map);
      } catch (_) {}
    }
    if (cachedDash != null) {
      try {
        _dashboard = Map<String, dynamic>.from(jsonDecode(cachedDash) as Map);
      } catch (_) {}
    }
    if (cachedPengajian != null) {
      try {
        _pengajian = _asMapList(jsonDecode(cachedPengajian));
      } catch (_) {}
    }

    _api = KurmaApi(baseUrl: _serverUrl, token: savedToken);
    if (mounted) setState(() => _loading = false);
    await _loadAll();
    unawaited(_refreshUpdateStatus());
  }

  Future<void> _refreshUpdateStatus() async {
    final res = await AppUpdater.checkForUpdate(_api);
    if (!mounted) return;
    setState(() => _updateCheck = res);
  }

  List<Map<String, dynamic>> _asMapList(dynamic raw) {
    if (raw is! List) return [];
    return raw.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
  }

  Future<void> _loadAll() async {
    final results = await Future.wait([
      _api.fetchDashboard(),
      _api.fetchPengajian(),
      _api.fetchPengurus(),
      _api.fetchGelarTerpal(),
      _api.fetchPiket(),
      _api.fetchAbsensi(),
      _api.fetchSumbangan(),
      _api.fetchDakwah(),
    ]);

    if (!mounted) return;
    bool anyOk = false;

    if (results[0].ok && results[0].data is Map) {
      _dashboard = Map<String, dynamic>.from(results[0].data as Map);
      await PrefsStore.setString('cache_dashboard', jsonEncode(_dashboard));
      anyOk = true;
    }
    if (results[1].ok && results[1].data is List) {
      _pengajian = _asMapList(results[1].data);
      await PrefsStore.setString('cache_pengajian', jsonEncode(_pengajian));
      anyOk = true;
    }
    if (results[2].ok && results[2].data is List) {
      _pengurus = _asMapList(results[2].data);
      anyOk = true;
    }
    if (results[3].ok && results[3].data is List) {
      _terpal = _asMapList(results[3].data);
    }
    if (results[4].ok && results[4].data is List) {
      _piket = _asMapList(results[4].data);
    }
    if (results[5].ok && results[5].data is Map) {
      final absMap = results[5].data as Map;
      _absensi = _asMapList(absMap['data']);
      _absensiTanggal = (absMap['tanggal'] as List? ?? []).map((e) => e.toString()).toList();
    }
    if (results[6].ok && results[6].data is List) {
      _sumbangan = _asMapList(results[6].data);
    }
    if (results[7].ok && results[7].data is List) {
      _dakwah = _asMapList(results[7].data);
    }

    setState(() {
      _syncNotice = anyOk ? null : 'Mode Offline / Server belum terhubung ($_serverUrl)';
    });
  }

  Future<void> _handleSignedIn(String token, Map<String, dynamic> user) async {
    _api.token = token;
    _user = user;
    await PrefsStore.setString('jwt_token', token);
    await PrefsStore.setString('user_json', jsonEncode(user));
    setState(() {});
    await _loadAll();
  }

  Future<void> _handleSignedOut() async {
    _api.token = null;
    _user = null;
    await PrefsStore.remove('jwt_token');
    await PrefsStore.remove('user_json');
    setState(() {});
  }

  Future<void> _handleUpdateServer(String newUrl) async {
    final clean = _api.normalizeUrl(newUrl);
    _serverUrl = clean;
    _api.baseUrl = clean;
    await PrefsStore.setString('server_url', clean);
    setState(() {});
    await _loadAll();
  }

  @override
  Widget build(BuildContext context) {
    final scene = _scenes[_sceneIdx];
    final totalSumbangan = _sumbangan.fold<int>(0, (acc, item) => acc + ((item['nominal'] as num?)?.toInt() ?? 0));

    return Scaffold(
      extendBody: true,
      body: Stack(
        children: [
          // Blurred Cinematic Rotating Makkah / Madinah Outer Backdrop
          Positioned.fill(
            child: Transform.scale(
              scale: 1.08,
              child: AnimatedSwitcher(
                duration: const Duration(milliseconds: 900),
                child: Image.asset(
                  scene.$1,
                  key: ValueKey(scene.$1),
                  fit: BoxFit.cover,
                  width: double.infinity,
                  height: double.infinity,
                ),
              ),
            ),
          ),
          Positioned.fill(
            child: BackdropFilter(
              filter: ImageFilter.blur(sigmaX: 22, sigmaY: 22),
              child: Container(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [
                      const Color(0xFF090604).withValues(alpha: 0.45),
                      const Color(0xFF0A0705).withValues(alpha: 0.65),
                    ],
                  ),
                ),
              ),
            ),
          ),

          SafeArea(
            bottom: false,
            child: Column(
              children: [
                if (_updateCheck?.remote?.hasNewerVersion == true && !_updateBannerDismissed)
                  GestureDetector(
                    onTap: () => setState(() => _tabIdx = 3),
                    child: Container(
                      width: double.infinity,
                      margin: const EdgeInsets.fromLTRB(14, 6, 14, 0),
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                      decoration: BoxDecoration(
                        color: KurmaColors.amberPrimary.withValues(alpha: 0.24),
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.5)),
                      ),
                      child: Row(
                        children: [
                          const Icon(Icons.system_update_rounded, size: 16, color: KurmaColors.goldKiswah),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'Pembaruan v${_updateCheck!.remote!.version} tersedia · Ketuk untuk unduh & pasang',
                              style: const TextStyle(fontSize: 11.5, color: Colors.white, fontWeight: FontWeight.w700),
                            ),
                          ),
                          GestureDetector(
                            onTap: () => setState(() => _updateBannerDismissed = true),
                            child: const Icon(Icons.close_rounded, size: 16, color: KurmaColors.textMuted),
                          ),
                        ],
                      ),
                    ),
                  ),
                if (_syncNotice != null)
                  GestureDetector(
                    onTap: _serverUrl != PrefsStore.cloudServerUrl
                        ? () => _handleUpdateServer(PrefsStore.cloudServerUrl)
                        : _loadAll,
                    child: Container(
                      width: double.infinity,
                      margin: const EdgeInsets.fromLTRB(14, 6, 14, 0),
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
                      decoration: BoxDecoration(
                        color: Colors.orange.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.35)),
                      ),
                      child: Text(
                        _serverUrl != PrefsStore.cloudServerUrl
                            ? '${_syncNotice!} · Ketuk untuk pakai Cloud Render'
                            : '${_syncNotice!} · Ketuk untuk muat ulang',
                        textAlign: TextAlign.center,
                        style: const TextStyle(fontSize: 11, color: KurmaColors.goldKiswah, fontWeight: FontWeight.w600),
                      ),
                    ),
                  ),
                Expanded(
                  child: _loading
                      ? const Center(child: CircularProgressIndicator(color: KurmaColors.goldKiswah))
                      : IndexedStack(
                          index: _tabIdx,
                          children: [
                            BerandaTab(
                              dashboard: _dashboard,
                              pengajianList: _pengajian,
                              totalSumbangan: totalSumbangan,
                              totalTerpal: _terpal.length,
                              totalSiswa: _absensi.length,
                              api: _api,
                              onRefresh: _loadAll,
                              onNavigateTab: (idx) => setState(() => _tabIdx = idx),
                              onNextScene: () => setState(() => _sceneIdx = (_sceneIdx + 1) % _scenes.length),
                              sceneAsset: scene.$1,
                              sceneLabel: scene.$2,
                            ),
                            PengajianTab(
                              pengajianList: _pengajian,
                              user: _user,
                              api: _api,
                              onRefresh: _loadAll,
                            ),
                            LayananTab(
                              api: _api,
                              pengurusList: _pengurus,
                              terpalList: _terpal,
                              piketList: _piket,
                              absensiList: _absensi,
                              absensiTanggal: _absensiTanggal,
                              sumbanganList: _sumbangan,
                              dakwahList: _dakwah,
                              onRefresh: _loadAll,
                            ),
                            AkunTab(
                              api: _api,
                              user: _user,
                              serverUrl: _serverUrl,
                              initialUpdateCheck: _updateCheck,
                              onSignedIn: _handleSignedIn,
                              onSignedOut: _handleSignedOut,
                              onUpdateServer: _handleUpdateServer,
                              onNavigateTab: (idx) => setState(() => _tabIdx = idx),
                              onUpdateChecked: (res) => setState(() => _updateCheck = res),
                            ),
                          ],
                        ),
                ),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 0, 14, 10),
          child: LiquidGlassCard(
            borderRadius: 999,
            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 6),
            child: Row(
              children: [
                _navItem(0, 'Beranda', Icons.home_rounded),
                _navItem(1, 'Pengajian', Icons.mosque_rounded),
                _navItem(2, 'Layanan', Icons.grid_view_rounded),
                _navItem(3, 'Akun', Icons.person_rounded),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _navItem(int idx, String label, IconData icon) {
    final active = _tabIdx == idx;
    return Expanded(
      child: GestureDetector(
        onTap: () => setState(() => _tabIdx = idx),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 8),
          decoration: BoxDecoration(
            color: active ? KurmaColors.amberPrimary : Colors.transparent,
            borderRadius: BorderRadius.circular(999),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(icon, size: 19, color: active ? Colors.white : KurmaColors.textMuted),
              const SizedBox(height: 2),
              Text(
                label,
                style: TextStyle(
                  fontSize: 10.5,
                  fontWeight: FontWeight.w700,
                  color: active ? Colors.white : KurmaColors.textMuted,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
