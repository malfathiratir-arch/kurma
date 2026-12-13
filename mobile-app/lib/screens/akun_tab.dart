import 'dart:async';
import 'package:flutter/material.dart';
import '../core/app_theme.dart';
import '../core/app_updater.dart';
import '../core/kurma_api.dart';
import '../core/prefs_store.dart';

class AkunTab extends StatefulWidget {
  final KurmaApi api;
  final Map<String, dynamic>? user;
  final String serverUrl;
  final UpdateCheckResult? initialUpdateCheck;
  final Future<void> Function(String token, Map<String, dynamic> user) onSignedIn;
  final Future<void> Function() onSignedOut;
  final Future<void> Function(String newUrl) onUpdateServer;
  final ValueChanged<int>? onNavigateTab;
  final ValueChanged<UpdateCheckResult>? onUpdateChecked;

  const AkunTab({
    super.key,
    required this.api,
    required this.user,
    required this.serverUrl,
    this.initialUpdateCheck,
    required this.onSignedIn,
    required this.onSignedOut,
    required this.onUpdateServer,
    this.onNavigateTab,
    this.onUpdateChecked,
  });

  @override
  State<AkunTab> createState() => _AkunTabState();
}

class _AkunTabState extends State<AkunTab> {
  final _userCtrl = TextEditingController();
  final _passCtrl = TextEditingController();
  final _namaCtrl = TextEditingController();
  final _kelasCtrl = TextEditingController();
  late final TextEditingController _serverCtrl;

  bool _isRegister = false;
  bool _busy = false;
  bool _obscurePass = true;
  bool _slowWakeHint = false;
  Timer? _wakeTimer;
  String? _authError;

  bool _pingBusy = false;
  String? _pingStatus;
  bool? _pingOk;

  LocalVersionInfo _localVer = const LocalVersionInfo(
    version: AppUpdater.fallbackVersion,
    buildNumber: AppUpdater.fallbackBuild,
  );
  UpdateCheckResult? _updateCheck;
  bool _checkingUpdate = false;
  bool _downloadingApk = false;
  bool _awaitingUnknownSources = false;
  int _downloadedBytes = 0;
  int _totalBytes = 0;
  String? _updateMessage;

  @override
  void initState() {
    super.initState();
    _serverCtrl = TextEditingController(text: widget.serverUrl);
    _updateCheck = widget.initialUpdateCheck;
    _loadVersionInfo();
  }

  Future<void> _loadVersionInfo() async {
    final ver = await AppUpdater.getLocalVersion();
    if (!mounted) return;
    setState(() => _localVer = ver);
  }

  @override
  void didUpdateWidget(covariant AkunTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.serverUrl != widget.serverUrl && _serverCtrl.text != widget.serverUrl) {
      _serverCtrl.text = widget.serverUrl;
    }
    if (widget.initialUpdateCheck != null && widget.initialUpdateCheck != oldWidget.initialUpdateCheck) {
      _updateCheck = widget.initialUpdateCheck;
    }
  }

  @override
  void dispose() {
    _wakeTimer?.cancel();
    _userCtrl.dispose();
    _passCtrl.dispose();
    _namaCtrl.dispose();
    _kelasCtrl.dispose();
    _serverCtrl.dispose();
    super.dispose();
  }

  bool get _isCloudSelected =>
      widget.api.normalizeUrl(widget.serverUrl) == PrefsStore.cloudServerUrl;

  Future<void> _submitAuth() async {
    final uname = _userCtrl.text.trim();
    final pass = _passCtrl.text;
    if (uname.isEmpty || pass.isEmpty) {
      setState(() => _authError = 'Username dan password wajib diisi.');
      return;
    }

    setState(() {
      _busy = true;
      _slowWakeHint = false;
      _authError = null;
    });

    _wakeTimer?.cancel();
    _wakeTimer = Timer(const Duration(seconds: 3), () {
      if (mounted && _busy) {
        setState(() => _slowWakeHint = true);
      }
    });

    final res = _isRegister
        ? await widget.api.register(uname, pass, _namaCtrl.text.trim(), _kelasCtrl.text.trim())
        : await widget.api.login(uname, pass);

    _wakeTimer?.cancel();

    if (!mounted) return;
    setState(() {
      _busy = false;
      _slowWakeHint = false;
    });

    if (res.ok && res.data is Map && res.data['token'] != null && res.data['user'] is Map) {
      await widget.onSignedIn(
        res.data['token'].toString(),
        Map<String, dynamic>.from(res.data['user'] as Map),
      );
      _passCtrl.clear();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Selamat datang, ${res.data['user']['nama']}!')),
        );
      }
    } else {
      final msg = res.error ?? 'Autentikasi gagal';
      setState(() => _authError = msg);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      }
    }
  }

  Future<void> _testServer([String? overrideUrl]) async {
    final target = (overrideUrl ?? _serverCtrl.text).trim();
    if (target.isEmpty) return;
    _serverCtrl.text = target;
    setState(() {
      _pingBusy = true;
      _pingStatus = 'Menghubungkan & memeriksa kesehatan server...';
      _pingOk = null;
    });
    await widget.onUpdateServer(target);
    final res = await widget.api.pingHealth();
    if (!mounted) return;
    setState(() {
      _pingBusy = false;
      _pingOk = res.ok;
      _pingStatus = res.ok
          ? 'Terhubung ke ${widget.serverUrl} (${res.data?['engine'] ?? 'OK'})'
          : (res.error ?? 'Gagal terhubung');
      if (res.ok) _authError = null;
    });
  }

  Future<void> _checkForUpdates() async {
    setState(() {
      _checkingUpdate = true;
      _updateMessage = 'Memeriksa versi terbaru dari server...';
      _awaitingUnknownSources = false;
    });

    final res = await AppUpdater.checkForUpdate(widget.api);
    if (!mounted) return;
    widget.onUpdateChecked?.call(res);

    setState(() {
      _checkingUpdate = false;
      _localVer = res.local;
      _updateCheck = res;
      if (!res.ok) {
        _updateMessage = res.error ?? 'Gagal memeriksa pembaruan.';
      } else if (res.remote?.hasNewerVersion == true) {
        _updateMessage =
            'Pembaruan v${res.remote!.version} (Build ${res.remote!.buildNumber}) siap diunduh & dipasang!';
      } else {
        _updateMessage =
            'Aplikasi Anda sudah versi terbaru (v${res.local.version} · Build ${res.local.buildNumber}).';
      }
    });
  }

  Future<void> _downloadAndInstall({String? directUrl, int? expectedBytes}) async {
    final remote = _updateCheck?.remote;
    final apkUrl = directUrl ?? remote?.apkUrl ?? '${PrefsStore.cloudWebUrl}/download/kurma-app.apk';

    setState(() {
      _downloadingApk = true;
      _awaitingUnknownSources = false;
      _downloadedBytes = 0;
      _totalBytes = expectedBytes ?? remote?.sizeBytes ?? 0;
      _updateMessage = 'Mengunduh pembaruan APK...';
    });

    try {
      final status = await AppUpdater.downloadAndInstallApk(
        apkUrl: apkUrl,
        expectedSizeBytes: expectedBytes ?? remote?.sizeBytes,
        onProgress: (received, total) {
          if (!mounted) return;
          setState(() {
            _downloadedBytes = received;
            if (total > 0) _totalBytes = total;
          });
        },
      );
      if (!mounted) return;

      if (status == 'permission_required') {
        setState(() {
          _downloadingApk = false;
          _awaitingUnknownSources = true;
          _updateMessage =
              'Aktifkan izin "Izinkan dari sumber ini" pada pengaturan Android yang terbuka, lalu tekan Pasang APK yang Sudah Diunduh.';
        });
      } else {
        setState(() {
          _downloadingApk = false;
          _awaitingUnknownSources = false;
          _updateMessage = 'Installer Android dibuka. Ketuk "Update / Pasang" untuk menyelesaikan pembaruan.';
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _downloadingApk = false;
        _updateMessage = 'Gagal mengunduh/memasang pembaruan: $e';
      });
    }
  }

  Future<void> _retryInstallDownloadedApk() async {
    final res = await AppUpdater.triggerExistingApkInstall();
    if (!mounted) return;
    if (res == 'permission_required') {
      setState(() {
        _awaitingUnknownSources = true;
        _updateMessage = 'Izin "Sumber Tidak Dikenal" masih nonaktif. Aktifkan terlebih dahulu lalu tekan lagi.';
      });
    } else if (res == 'missing') {
      await _downloadAndInstall();
    } else {
      setState(() {
        _awaitingUnknownSources = false;
        _updateMessage = 'Installer APK dibuka.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final u = widget.user;
    final remote = _updateCheck?.remote;
    final hasUpdate = remote?.hasNewerVersion == true;
    final progressRatio =
        (_totalBytes > 0) ? (_downloadedBytes / _totalBytes).clamp(0.0, 1.0) : null;

    return ListView(
      padding: const EdgeInsets.fromLTRB(14, 10, 14, 110),
      children: [
        // 1. Auth Card
        if (u != null)
          LiquidGlassCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      width: 48,
                      height: 48,
                      decoration: const BoxDecoration(
                        shape: BoxShape.circle,
                        color: KurmaColors.amberPrimary,
                      ),
                      child: Center(
                        child: Text(
                          (u['nama'] ?? 'U').toString()[0].toUpperCase(),
                          style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text((u['nama'] ?? '').toString(),
                              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                          Text(
                            'Role: ${(u['role'] ?? '').toString().toUpperCase()}${u['kelas'] != null && u['kelas'].toString().isNotEmpty ? ' · ${u['kelas']}' : ''}',
                            style: const TextStyle(
                              fontSize: 11.5,
                              color: KurmaColors.goldKiswah,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                const Text(
                  'Anda terhubung dengan akses penuh sesuai role untuk mengacak jadwal ruangan pengajian serta mengirim komentar.',
                  style: TextStyle(fontSize: 12, color: KurmaColors.textMuted),
                ),
                const SizedBox(height: 14),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    if (widget.onNavigateTab != null)
                      AmberCapsuleButton(
                        label: 'Kelola Ruang Pengajian',
                        icon: Icons.mosque_rounded,
                        compact: true,
                        onPressed: () => widget.onNavigateTab!(1),
                      ),
                    OutlinedButton.icon(
                      onPressed: () => AppUpdater.openBrowser('${widget.api.inferWebUrl()}/login'),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: KurmaColors.goldKiswah,
                        side: BorderSide(color: KurmaColors.goldKiswah.withValues(alpha: 0.45)),
                        shape: const StadiumBorder(),
                      ),
                      icon: const Icon(Icons.open_in_new_rounded, size: 16),
                      label: const Text('Panel Web Admin'),
                    ),
                    OutlinedButton.icon(
                      onPressed: widget.onSignedOut,
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFFFCA5A5),
                        side: BorderSide(color: Colors.redAccent.withValues(alpha: 0.45)),
                        shape: const StadiumBorder(),
                      ),
                      icon: const Icon(Icons.logout_rounded, size: 17),
                      label: const Text('Keluar Akun'),
                    ),
                  ],
                ),
              ],
            ),
          )
        else
          LiquidGlassCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _isRegister ? 'Daftar Akun Ketua Kelas' : 'Masuk Pengurus / Admin / Ketua',
                  style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Login untuk mengakses komentar pengajian serta manajemen pembagian ruangan.',
                  style: TextStyle(fontSize: 12, color: KurmaColors.textMuted),
                ),
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 7),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.06),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: Colors.white.withValues(alpha: 0.12)),
                  ),
                  child: Row(
                    children: [
                      Icon(
                        _isCloudSelected ? Icons.cloud_done_rounded : Icons.lan_rounded,
                        size: 15,
                        color: KurmaColors.goldKiswah,
                      ),
                      const SizedBox(width: 7),
                      Expanded(
                        child: Text(
                          _isCloudSelected
                              ? 'Server aktif: Cloud Render (${widget.serverUrl})'
                              : 'Server aktif: ${widget.serverUrl}',
                          style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted),
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      if (!_isCloudSelected)
                        GestureDetector(
                          onTap: () => _testServer(PrefsStore.cloudServerUrl),
                          child: const Text(
                            'Pakai Cloud',
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                              color: KurmaColors.goldKiswah,
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                if (_isRegister) ...[
                  TextField(controller: _namaCtrl, decoration: const InputDecoration(hintText: 'Nama Lengkap')),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _kelasCtrl,
                    decoration: const InputDecoration(hintText: 'Kelas (contoh: XII PPLG 1)'),
                  ),
                  const SizedBox(height: 10),
                ],
                TextField(
                  controller: _userCtrl,
                  autocorrect: false,
                  enableSuggestions: false,
                  textCapitalization: TextCapitalization.none,
                  textInputAction: TextInputAction.next,
                  decoration: const InputDecoration(hintText: 'Username (contoh: admin)'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _passCtrl,
                  obscureText: _obscurePass,
                  textInputAction: TextInputAction.done,
                  onSubmitted: (_) {
                    if (!_busy) _submitAuth();
                  },
                  decoration: InputDecoration(
                    hintText: 'Password',
                    suffixIcon: IconButton(
                      onPressed: () => setState(() => _obscurePass = !_obscurePass),
                      icon: Icon(
                        _obscurePass ? Icons.visibility_rounded : Icons.visibility_off_rounded,
                        size: 19,
                        color: KurmaColors.textMuted,
                      ),
                    ),
                  ),
                ),
                if (_slowWakeHint) ...[
                  const SizedBox(height: 10),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: KurmaColors.amberPrimary.withValues(alpha: 0.16),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.35)),
                    ),
                    child: const Text(
                      'Sedang membangunkan server Render Free (±30–50 detik pada akses pertama), mohon tunggu sebentar...',
                      style: TextStyle(fontSize: 11.5, color: KurmaColors.goldKiswah, fontWeight: FontWeight.w600),
                    ),
                  ),
                ],
                if (_authError != null) ...[
                  const SizedBox(height: 10),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: Colors.redAccent.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: Colors.redAccent.withValues(alpha: 0.4)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _authError!,
                          style: const TextStyle(fontSize: 11.5, color: Color(0xFFFCA5A5), fontWeight: FontWeight.w600),
                        ),
                        if (!_isCloudSelected) ...[
                          const SizedBox(height: 6),
                          GestureDetector(
                            onTap: () => _testServer(PrefsStore.cloudServerUrl),
                            child: const Text(
                              '→ Ketuk di sini untuk pindah ke Cloud Render lalu coba masuk lagi',
                              style: TextStyle(
                                fontSize: 11.5,
                                fontWeight: FontWeight.w800,
                                color: KurmaColors.goldKiswah,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: AmberCapsuleButton(
                    label: _busy ? 'Menghubungkan...' : (_isRegister ? 'Daftar Sekarang' : 'Masuk'),
                    icon: Icons.login_rounded,
                    onPressed: _busy ? null : _submitAuth,
                  ),
                ),
                const SizedBox(height: 8),
                Center(
                  child: TextButton(
                    onPressed: () => setState(() {
                      _isRegister = !_isRegister;
                      _authError = null;
                    }),
                    child: Text(
                      _isRegister ? 'Sudah punya akun? Masuk' : 'Belum punya akun? Daftar Ketua Kelas',
                      style: const TextStyle(color: KurmaColors.goldKiswah, fontSize: 12),
                    ),
                  ),
                ),
              ],
            ),
          ),

        const SizedBox(height: 14),

        // 2. In-App Update Card
        LiquidGlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(9),
                    decoration: BoxDecoration(
                      color: KurmaColors.amberPrimary.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.4)),
                    ),
                    child: const Icon(Icons.system_update_rounded, size: 20, color: KurmaColors.goldKiswah),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'PEMBARUAN APLIKASI',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w800,
                            letterSpacing: 1.4,
                            color: KurmaColors.goldKiswah,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'Versi Terpasang: v${_localVer.version} (Build ${_localVer.buildNumber})',
                          style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                    decoration: BoxDecoration(
                      color: hasUpdate
                          ? KurmaColors.amberPrimary.withValues(alpha: 0.25)
                          : KurmaColors.emeraldActive.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(999),
                      border: Border.all(
                        color: hasUpdate
                            ? KurmaColors.goldKiswah.withValues(alpha: 0.6)
                            : KurmaColors.emeraldActive.withValues(alpha: 0.45),
                      ),
                    ),
                    child: Text(
                      hasUpdate ? 'Update v${remote!.version}' : 'Terbaru',
                      style: TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w800,
                        color: hasUpdate ? KurmaColors.goldKiswah : const Color(0xFF6EE7B7),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              const Text(
                'Cek rilis terbaru, unduh APK dengan progress bar langsung di dalam aplikasi, dan pasang tanpa perlu mencari link secara manual.',
                style: TextStyle(fontSize: 12, color: KurmaColors.textMuted),
              ),
              if (remote != null) ...[
                const SizedBox(height: 10),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(11),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.05),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: Colors.white.withValues(alpha: 0.1)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Rilis Server: ${remote.apkName} · ${remote.sizeLabel}${remote.releasedAt.isNotEmpty ? ' · ${remote.releasedAt}' : ''}',
                        style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah),
                      ),
                      if (remote.changelog.isNotEmpty) ...[
                        const SizedBox(height: 6),
                        ...remote.changelog.map(
                          (item) => Padding(
                            padding: const EdgeInsets.only(bottom: 3),
                            child: Text(
                              '• $item',
                              style: const TextStyle(fontSize: 11.5, color: KurmaColors.textMuted),
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
              if (_downloadingApk) ...[
                const SizedBox(height: 12),
                ClipRRect(
                  borderRadius: BorderRadius.circular(999),
                  child: LinearProgressIndicator(
                    value: progressRatio,
                    minHeight: 8,
                    backgroundColor: Colors.white.withValues(alpha: 0.1),
                    color: KurmaColors.amberPrimary,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  _totalBytes > 0
                      ? 'Mengunduh ${(_downloadedBytes / 1048576).toStringAsFixed(1)} MB / ${(_totalBytes / 1048576).toStringAsFixed(1)} MB (${((progressRatio ?? 0) * 100).round()}%)'
                      : 'Mengunduh ${(_downloadedBytes / 1048576).toStringAsFixed(1)} MB...',
                  style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah),
                ),
              ],
              if (_updateMessage != null) ...[
                const SizedBox(height: 10),
                Text(
                  _updateMessage!,
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w600,
                    color: _awaitingUnknownSources ? KurmaColors.goldKiswah : KurmaColors.textMuted,
                  ),
                ),
              ],
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  AmberCapsuleButton(
                    label: _checkingUpdate ? 'Memeriksa...' : 'Cek Pembaruan',
                    icon: Icons.refresh_rounded,
                    compact: true,
                    onPressed: (_checkingUpdate || _downloadingApk) ? null : _checkForUpdates,
                  ),
                  if (hasUpdate || remote != null)
                    AmberCapsuleButton(
                      label: hasUpdate ? 'Unduh & Pasang v${remote!.version}' : 'Unduh Ulang APK Terbaru',
                      icon: Icons.download_for_offline_rounded,
                      compact: true,
                      onPressed: _downloadingApk ? null : () => _downloadAndInstall(),
                    ),
                  if (_awaitingUnknownSources)
                    OutlinedButton.icon(
                      onPressed: _retryInstallDownloadedApk,
                      style: OutlinedButton.styleFrom(
                        foregroundColor: KurmaColors.goldKiswah,
                        side: BorderSide(color: KurmaColors.goldKiswah.withValues(alpha: 0.6)),
                        shape: const StadiumBorder(),
                      ),
                      icon: const Icon(Icons.install_mobile_rounded, size: 16),
                      label: const Text('Pasang APK yang Sudah Diunduh'),
                    ),
                  OutlinedButton.icon(
                    onPressed: () => AppUpdater.openBrowser('${PrefsStore.cloudWebUrl}/aplikasi'),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: KurmaColors.textMuted,
                      side: BorderSide(color: Colors.white.withValues(alpha: 0.18)),
                      shape: const StadiumBorder(),
                    ),
                    icon: const Icon(Icons.public_rounded, size: 15),
                    label: const Text('Buka Web /aplikasi'),
                  ),
                ],
              ),
            ],
          ),
        ),

        const SizedBox(height: 14),

        // 3. Server Connection Settings (Render Cloud & Laragon Local Wi-Fi)
        LiquidGlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'KONEKSI SERVER KURMA API',
                style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.4, color: KurmaColors.goldKiswah),
              ),
              const SizedBox(height: 6),
              const Text(
                'Ketuk preset di bawah untuk langsung berpindah server antara Cloud Render dan Wi-Fi Laragon lokal.',
                style: TextStyle(fontSize: 12, color: KurmaColors.textMuted),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: _serverCtrl,
                autocorrect: false,
                textCapitalization: TextCapitalization.none,
                decoration: const InputDecoration(hintText: PrefsStore.cloudServerUrl),
              ),
              const SizedBox(height: 10),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [
                  _presetBtn('Cloud Render', PrefsStore.cloudServerUrl),
                  _presetBtn('Wi-Fi Laptop', PrefsStore.localServerUrl),
                  _presetBtn('Emulator Android', PrefsStore.emulatorServerUrl),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  AmberCapsuleButton(
                    label: _pingBusy ? 'Menguji Koneksi...' : 'Simpan & Tes Koneksi',
                    icon: Icons.wifi_tethering_rounded,
                    compact: true,
                    onPressed: _pingBusy ? null : () => _testServer(),
                  ),
                ],
              ),
              if (_pingStatus != null) ...[
                const SizedBox(height: 10),
                Text(
                  _pingStatus!,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: _pingOk == true
                        ? KurmaColors.emeraldActive
                        : (_pingOk == false ? const Color(0xFFFCA5A5) : KurmaColors.goldKiswah),
                  ),
                ),
              ],
            ],
          ),
        ),
      ],
    );
  }

  Widget _presetBtn(String label, String url) {
    final active = widget.api.normalizeUrl(widget.serverUrl) == url;
    return GestureDetector(
      onTap: _pingBusy ? null : () => _testServer(url),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: active ? KurmaColors.amberPrimary.withValues(alpha: 0.25) : Colors.white.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(999),
          border: Border.all(
            color: active ? KurmaColors.goldKiswah.withValues(alpha: 0.65) : Colors.white.withValues(alpha: 0.14),
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w700,
            color: active ? Colors.white : KurmaColors.goldKiswah,
          ),
        ),
      ),
    );
  }
}
