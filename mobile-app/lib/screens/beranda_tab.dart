import 'package:flutter/material.dart';
import '../core/app_theme.dart';
import '../core/kurma_api.dart';
import '../widgets/room_spatial_widget.dart';

class BerandaTab extends StatefulWidget {
  final Map<String, dynamic> dashboard;
  final List<Map<String, dynamic>> pengajianList;
  final int totalSumbangan;
  final int totalTerpal;
  final int totalSiswa;
  final KurmaApi api;
  final Future<void> Function() onRefresh;
  final ValueChanged<int> onNavigateTab;
  final VoidCallback onNextScene;
  final String sceneAsset;
  final String sceneLabel;

  const BerandaTab({
    super.key,
    required this.dashboard,
    required this.pengajianList,
    required this.totalSumbangan,
    required this.totalTerpal,
    required this.totalSiswa,
    required this.api,
    required this.onRefresh,
    required this.onNavigateTab,
    required this.onNextScene,
    required this.sceneAsset,
    required this.sceneLabel,
  });

  @override
  State<BerandaTab> createState() => _BerandaTabState();
}

class _BerandaTabState extends State<BerandaTab> {
  String _search = '';

  Map<String, dynamic>? get _featured {
    if (widget.pengajianList.isEmpty) return null;
    for (final p in widget.pengajianList) {
      if (p['status'] == 'ongoing' || p['status'] == 'upcoming') return p;
    }
    return widget.pengajianList.first;
  }

  void _openMasukanSheet() {
    final namaCtrl = TextEditingController();
    final rombelCtrl = TextEditingController();
    final isiCtrl = TextEditingController();
    bool sending = false;

    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: EdgeInsets.only(
            left: 14,
            right: 14,
            top: 14,
            bottom: MediaQuery.of(ctx).viewInsets.bottom + 14,
          ),
          child: LiquidGlassCard(
            borderRadius: 30,
            padding: const EdgeInsets.all(20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Kotak Masukan & Aspirasi',
                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: namaCtrl,
                  decoration: const InputDecoration(hintText: 'Nama Anda'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: rombelCtrl,
                  decoration: const InputDecoration(hintText: 'Kelas / Rombel (misal: PPLG X-1)'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: isiCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(hintText: 'Tulis saran atau masukan untuk Kurma...'),
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: AmberCapsuleButton(
                    label: sending ? 'Mengirim...' : 'Kirim Masukan',
                    icon: Icons.send_rounded,
                    onPressed: sending
                        ? null
                        : () async {
                            if (namaCtrl.text.trim().isEmpty || isiCtrl.text.trim().isEmpty) return;
                            setModalState(() => sending = true);
                            final res = await widget.api.postMasukan(
                              namaCtrl.text.trim(),
                              rombelCtrl.text.trim(),
                              isiCtrl.text.trim(),
                            );
                            if (ctx.mounted) Navigator.pop(ctx);
                            if (mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(
                                    res.ok ? 'Masukan terkirim. Terima kasih!' : (res.error ?? 'Gagal mengirim'),
                                  ),
                                ),
                              );
                            }
                          },
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final orgName = (widget.dashboard['namaOrganisasi'] ?? 'Organisasi Kurma').toString();
    final motto = (widget.dashboard['motto'] ?? 'Bersama Meraih Ridho Allah').toString();
    final featured = _featured;
    final rooms = (featured?['pembagianRuang'] as List? ?? [])
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();

    return RefreshIndicator(
      onRefresh: widget.onRefresh,
      color: KurmaColors.goldKiswah,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(14, 10, 14, 110),
        children: [
          // Top Header Pill
          LiquidGlassCard(
            borderRadius: 999,
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            child: Row(
              children: [
                Container(
                  width: 38,
                  height: 38,
                  padding: const EdgeInsets.all(5),
                  decoration: BoxDecoration(
                    color: const Color(0xFF16100B),
                    shape: BoxShape.circle,
                    border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.45)),
                  ),
                  child: Image.asset('assets/images/logo-kurma.png', fit: BoxFit.contain),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        orgName,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14.5),
                      ),
                      const Text(
                        'SMK WIKRAMA BOGOR · MOBILE',
                        style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w700, letterSpacing: 1.2, color: KurmaColors.goldKiswah),
                      ),
                    ],
                  ),
                ),
                GestureDetector(
                  onTap: widget.onNextScene,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(999),
                      border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.photo_library_rounded, size: 13, color: KurmaColors.goldKiswah),
                        const SizedBox(width: 5),
                        Text(widget.sceneLabel, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600)),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),

          // Sharp Foreground Panoramic Hero Card
          ClipRRect(
            borderRadius: BorderRadius.circular(32),
            child: Stack(
              children: [
                Positioned.fill(
                  child: Image.asset(widget.sceneAsset, fit: BoxFit.cover),
                ),
                Positioned.fill(
                  child: Container(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topCenter,
                        end: Alignment.bottomCenter,
                        colors: [
                          const Color(0xFF0B0603).withValues(alpha: 0.45),
                          const Color(0xFF0A0604).withValues(alpha: 0.88),
                        ],
                      ),
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.all(18),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(32),
                    border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ',
                        style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah),
                      ),
                      const SizedBox(height: 8),
                      const Text(
                        'Jadwal Pengajian, Denah Ruang & Kegiatan.',
                        style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, height: 1.15, color: Colors.white),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        '“$motto”',
                        style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: KurmaColors.goldKiswah),
                      ),
                      const SizedBox(height: 14),
                      // Quick Finder Glass Search Box
                      TextField(
                        onChanged: (v) => setState(() => _search = v),
                        style: const TextStyle(fontSize: 13, color: Colors.white),
                        decoration: InputDecoration(
                          prefixIcon: const Icon(Icons.search_rounded, color: KurmaColors.goldKiswah),
                          hintText: 'Cari kelas, ruang, ustadz, pendamping...',
                          fillColor: Colors.black.withValues(alpha: 0.52),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(999),
                            borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.25)),
                          ),
                          enabledBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(999),
                            borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.25)),
                          ),
                        ),
                      ),
                      if (featured != null) ...[
                        const SizedBox(height: 14),
                        Row(
                          children: [
                            _heroStat('${rooms.length}', 'Ruang'),
                            const SizedBox(width: 8),
                            _heroStat('${(featured['daftarKelas'] as List? ?? []).length}', 'Kelas'),
                            const SizedBox(width: 8),
                            _heroStat('${(featured['jadwal'] as List? ?? []).length}', 'Sesi'),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),

          // Quick Metrics Grid
          Row(
            children: [
              Expanded(
                child: LiquidGlassCard(
                  borderRadius: 24,
                  padding: const EdgeInsets.all(14),
                  onTap: () => widget.onNavigateTab(1),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('TRANSPARANSI KAS', style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                      const SizedBox(height: 6),
                      Text(
                        formatRupiah(widget.totalSumbangan),
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 2),
                      const Text('Infaq & Acara', style: TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: LiquidGlassCard(
                  borderRadius: 24,
                  padding: const EdgeInsets.all(14),
                  onTap: () => widget.onNavigateTab(2),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('TERPAL & ABSENSI', style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                      const SizedBox(height: 6),
                      Text(
                        '${widget.totalTerpal} Plot · ${widget.totalSiswa} Siswa',
                        style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 2),
                      const Text('Buka Layanan Kurma', style: TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),

          // Interactive 2D & 3D Room Viewer
          if (rooms.isNotEmpty) ...[
            RoomSpatialWidget(rooms: rooms, searchQuery: _search),
            const SizedBox(height: 14),
          ],

          // Footer Kotak Masukan Card
          LiquidGlassCard(
            borderRadius: 24,
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Punya Saran Kegiatan?', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
                      SizedBox(height: 2),
                      Text('Sampaikan masukan langsung ke pengurus Kurma.', style: TextStyle(fontSize: 11.5, color: KurmaColors.textMuted)),
                    ],
                  ),
                ),
                const SizedBox(width: 10),
                AmberCapsuleButton(
                  label: 'Tulis',
                  icon: Icons.edit_note_rounded,
                  compact: true,
                  onPressed: _openMasukanSheet,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _heroStat(String val, String label) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
        ),
        child: Column(
          children: [
            Text(val, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.white)),
            Text(label, style: const TextStyle(fontSize: 10, color: KurmaColors.goldKiswah, fontWeight: FontWeight.w700)),
          ],
        ),
      ),
    );
  }
}
