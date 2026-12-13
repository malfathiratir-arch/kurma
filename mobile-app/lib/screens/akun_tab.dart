import 'package:flutter/material.dart';
import '../core/app_theme.dart';
import '../core/kurma_api.dart';

class AkunTab extends StatefulWidget {
  final KurmaApi api;
  final Map<String, dynamic>? user;
  final String serverUrl;
  final Future<void> Function(String token, Map<String, dynamic> user) onSignedIn;
  final Future<void> Function() onSignedOut;
  final Future<void> Function(String newUrl) onUpdateServer;

  const AkunTab({
    super.key,
    required this.api,
    required this.user,
    required this.serverUrl,
    required this.onSignedIn,
    required this.onSignedOut,
    required this.onUpdateServer,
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
  String? _pingStatus;
  bool? _pingOk;

  @override
  void initState() {
    super.initState();
    _serverCtrl = TextEditingController(text: widget.serverUrl);
  }

  @override
  void didUpdateWidget(covariant AkunTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.serverUrl != widget.serverUrl && _serverCtrl.text != widget.serverUrl) {
      _serverCtrl.text = widget.serverUrl;
    }
  }

  Future<void> _submitAuth() async {
    setState(() => _busy = true);
    final res = _isRegister
        ? await widget.api.register(
            _userCtrl.text.trim(),
            _passCtrl.text,
            _namaCtrl.text.trim(),
            _kelasCtrl.text.trim(),
          )
        : await widget.api.login(_userCtrl.text.trim(), _passCtrl.text);
    setState(() => _busy = false);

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
    } else if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res.error ?? 'Autentikasi gagal')),
      );
    }
  }

  Future<void> _testServer() async {
    final target = _serverCtrl.text.trim();
    if (target.isEmpty) return;
    await widget.onUpdateServer(target);
    final res = await widget.api.pingHealth();
    setState(() {
      _pingOk = res.ok;
      _pingStatus = res.ok ? 'Terhubung ke Rust API (${res.data?['engine'] ?? 'OK'})' : (res.error ?? 'Gagal terhubung');
    });
  }

  @override
  Widget build(BuildContext context) {
    final u = widget.user;

    return ListView(
      padding: const EdgeInsets.fromLTRB(14, 10, 14, 110),
      children: [
        // Auth Card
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
                          Text((u['nama'] ?? '').toString(), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                          Text(
                            'Role: ${(u['role'] ?? '').toString().toUpperCase()}${u['kelas'] != null && u['kelas'].toString().isNotEmpty ? ' · ${u['kelas']}' : ''}',
                            style: const TextStyle(fontSize: 11.5, color: KurmaColors.goldKiswah, fontWeight: FontWeight.w700),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                const Text(
                  'Anda dapat mengacak & mengubah jadwal ruangan pengajian (Admin/Panitia) maupun mengirim komentar di tab Pengajian.',
                  style: TextStyle(fontSize: 12, color: KurmaColors.textMuted),
                ),
                const SizedBox(height: 14),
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
                const SizedBox(height: 14),
                if (_isRegister) ...[
                  TextField(controller: _namaCtrl, decoration: const InputDecoration(hintText: 'Nama Lengkap')),
                  const SizedBox(height: 10),
                  TextField(controller: _kelasCtrl, decoration: const InputDecoration(hintText: 'Kelas (contoh: XII PPLG 1)')),
                  const SizedBox(height: 10),
                ],
                TextField(controller: _userCtrl, decoration: const InputDecoration(hintText: 'Username')),
                const SizedBox(height: 10),
                TextField(
                  controller: _passCtrl,
                  obscureText: true,
                  decoration: const InputDecoration(hintText: 'Password'),
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: AmberCapsuleButton(
                    label: _busy ? 'Memproses...' : (_isRegister ? 'Daftar Sekarang' : 'Masuk'),
                    icon: Icons.login_rounded,
                    onPressed: _busy ? null : _submitAuth,
                  ),
                ),
                const SizedBox(height: 8),
                Center(
                  child: TextButton(
                    onPressed: () => setState(() => _isRegister = !_isRegister),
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

        // Server Connection Settings (Laragon Local Wi-Fi & Render Cloud)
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
                'Gunakan IP Wi-Fi laptop saat satu jaringan dengan Laragon, atau ubah ke URL Render setelah website di-hosting.',
                style: TextStyle(fontSize: 12, color: KurmaColors.textMuted),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: _serverCtrl,
                decoration: const InputDecoration(hintText: 'http://172.24.28.209:8088'),
              ),
              const SizedBox(height: 10),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [
                  _presetBtn('Wi-Fi Laptop', 'http://172.24.28.209:8088'),
                  _presetBtn('Cloud Render', 'https://kurma-sistem-api.onrender.com'),
                  _presetBtn('Emulator Android', 'http://10.0.2.2:8088'),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  AmberCapsuleButton(
                    label: 'Simpan & Tes Koneksi',
                    icon: Icons.wifi_tethering_rounded,
                    compact: true,
                    onPressed: _testServer,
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
                    color: _pingOk == true ? KurmaColors.emeraldActive : const Color(0xFFFCA5A5),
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
    return GestureDetector(
      onTap: () => setState(() => _serverCtrl.text = url),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(999),
          border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
        ),
        child: Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: KurmaColors.goldKiswah)),
      ),
    );
  }
}
