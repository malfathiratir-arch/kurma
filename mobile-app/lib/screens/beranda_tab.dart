import 'dart:async';
import 'package:flutter/material.dart';
import '../core/app_theme.dart';
import '../core/ibadah_service.dart';
import '../core/kurma_api.dart';
import '../core/prayer_times.dart';
import '../widgets/room_spatial_widget.dart';

class HaramainScene {
  final String asset;
  final String shortLabel;
  final String location;

  const HaramainScene(this.asset, this.shortLabel, this.location);
}

const kHaramainScenes = [
  HaramainScene('assets/images/makkah-hero.jpg', 'Makkah · Senja', 'Masjidil Haram, Makkah Al-Mukarramah'),
  HaramainScene('assets/images/makkah-night.jpg', 'Ka\'bah · Malam', 'Pelataran Mataf, Masjidil Haram'),
  HaramainScene('assets/images/madinah-courtyard.jpg', 'Madinah · Pagi', 'Masjid Nabawi, Madinah Al-Munawwarah'),
  HaramainScene('assets/images/makkah-colonnade.jpg', 'Serambi · Fajar', 'Serambi Marmer, Masjidil Haram'),
  HaramainScene('assets/images/masjid-zayed.jpg', 'Masjid Agung', 'Arsitektur Masjid Agung'),
  HaramainScene('assets/images/masjid-madinah.jpg', 'Nabawi Senja', 'Pelataran Masjid Nabawi'),
];

class BerandaTab extends StatefulWidget {
  final Map<String, dynamic> dashboard;
  final List<Map<String, dynamic>> pengajianList;
  final List<Map<String, dynamic>> masukanList;
  final IbadahSettings ibadahSettings;
  final int totalSumbangan;
  final int totalTerpal;
  final int totalSiswa;
  final KurmaApi api;
  final Future<void> Function() onRefresh;
  final ValueChanged<int> onNavigateTab;
  final ValueChanged<String> onOpenLayananSection;
  final int sceneIdx;
  final ValueChanged<int> onSelectScene;
  final bool murottalPlaying;
  final VoidCallback onToggleMurottal;

  const BerandaTab({
    super.key,
    required this.dashboard,
    required this.pengajianList,
    required this.masukanList,
    required this.ibadahSettings,
    required this.totalSumbangan,
    required this.totalTerpal,
    required this.totalSiswa,
    required this.api,
    required this.onRefresh,
    required this.onNavigateTab,
    required this.onOpenLayananSection,
    required this.sceneIdx,
    required this.onSelectScene,
    required this.murottalPlaying,
    required this.onToggleMurottal,
  });

  @override
  State<BerandaTab> createState() => _BerandaTabState();
}

class _BerandaTabState extends State<BerandaTab> {
  String _search = '';
  final _namaCtrl = TextEditingController();
  final _rombelCtrl = TextEditingController();
  final _masukanCtrl = TextEditingController();
  bool _sendingMasukan = false;
  DateTime _now = DateTime.now();
  Timer? _clockTimer;

  @override
  void initState() {
    super.initState();
    _clockTimer = Timer.periodic(const Duration(seconds: 30), (_) {
      if (mounted) setState(() => _now = DateTime.now());
    });
  }

  @override
  void dispose() {
    _clockTimer?.cancel();
    _namaCtrl.dispose();
    _rombelCtrl.dispose();
    _masukanCtrl.dispose();
    super.dispose();
  }

  Map<String, dynamic>? get _featured {
    if (widget.pengajianList.isEmpty) return null;
    for (final p in widget.pengajianList) {
      if (p['status'] == 'ongoing' || p['status'] == 'upcoming') return p;
    }
    return widget.pengajianList.first;
  }

  List<Map<String, dynamic>> get _quickMatches {
    final q = _search.trim().toLowerCase();
    if (q.isEmpty) return [];
    final hits = <Map<String, dynamic>>[];
    for (final p in widget.pengajianList) {
      for (final rm in (p['pembagianRuang'] as List? ?? []).whereType<Map>()) {
        final m = Map<String, dynamic>.from(rm);
        final ruang = (m['namaRuang'] ?? '').toString().toLowerCase();
        final pem = (m['pemateri'] ?? '').toString().toLowerCase();
        final kls = (m['kelas'] as List? ?? []).join(' ').toLowerCase();
        final pdp = extractPendampingTags(m).join(' ').toLowerCase();
        if (ruang.contains(q) || pem.contains(q) || kls.contains(q) || pdp.contains(q)) {
          hits.add(m);
        }
      }
    }
    return hits;
  }

  Future<void> _submitInlineMasukan() async {
    final nama = _namaCtrl.text.trim();
    final rombel = _rombelCtrl.text.trim();
    final isi = _masukanCtrl.text.trim();
    if (nama.isEmpty || isi.isEmpty) return;

    setState(() => _sendingMasukan = true);
    final res = await widget.api.postMasukan(nama, rombel.isEmpty ? 'Umum' : rombel, isi);
    if (!mounted) return;
    setState(() => _sendingMasukan = false);

    if (res.ok) {
      _namaCtrl.clear();
      _rombelCtrl.clear();
      _masukanCtrl.clear();
      await widget.onRefresh();
    }
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res.ok ? 'Terima kasih, masukan Anda dicatat.' : (res.error ?? 'Gagal mengirim masukan'))),
      );
    }
  }

  String _fmtHm(DateTime dt) =>
      '${dt.hour.toString().padLeft(2, '0')}:${dt.minute.toString().padLeft(2, '0')}';

  @override
  Widget build(BuildContext context) {
    final dash = widget.dashboard;
    final orgName = (dash['namaOrganisasi'] ?? 'Organisasi Kurma').toString();
    final motto = (dash['motto'] ?? 'Bersama Meraih Ridho Allah').toString();
    final deskripsi = (dash['deskripsi'] ?? 'Wadah pembinaan keislaman, pengajian malam, dan kegiatan dakwah siswa.').toString();
    final alamat = ((dash['kontakInfo'] as Map?)?['alamat'] ?? 'Masjid Al-Ikram').toString();
    final showMasukan = dash['showMasukan'] != false;

    final scene = kHaramainScenes[widget.sceneIdx % kHaramainScenes.length];
    final featured = _featured;
    final rooms = (featured?['pembagianRuang'] as List? ?? [])
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    final featuredJadwal = (featured?['jadwal'] as List? ?? []).whereType<Map>().toList();

    final ib = widget.ibadahSettings;
    final nextPrayer = PrayerCalculator.nextPrayer(_now, ib.lat, ib.lng, ib.tzHours);
    final qibla = PrayerCalculator.computeQibla(ib.lat, ib.lng);
    final visibleMasukan = widget.masukanList.where((m) => m['isVisible'] != false).take(3).toList();

    return RefreshIndicator(
      onRefresh: widget.onRefresh,
      color: KurmaColors.goldKiswah,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(14, 10, 14, 110),
        children: [
          // 1. Floating Top Header Pill (matches layouts/public.blade.php)
          LiquidGlassCard(
            borderRadius: 999,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            child: Row(
              children: [
                Container(
                  width: 36,
                  height: 36,
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: const Color(0xFF16100B),
                    shape: BoxShape.circle,
                    border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.45)),
                  ),
                  child: Image.asset('assets/images/logo-kurma.png', fit: BoxFit.contain),
                ),
                const SizedBox(width: 9),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        orgName,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5),
                      ),
                      const Text(
                        'SMK WIKRAMA BOGOR',
                        style: TextStyle(fontSize: 9, fontWeight: FontWeight.w700, letterSpacing: 1.2, color: KurmaColors.goldKiswah),
                      ),
                    ],
                  ),
                ),
                GestureDetector(
                  onTap: widget.onToggleMurottal,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(
                      color: widget.murottalPlaying
                          ? KurmaColors.amberPrimary.withValues(alpha: 0.25)
                          : Colors.white.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(999),
                      border: Border.all(
                        color: widget.murottalPlaying
                            ? KurmaColors.goldKiswah.withValues(alpha: 0.6)
                            : Colors.white.withValues(alpha: 0.16),
                      ),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          widget.murottalPlaying ? Icons.volume_up_rounded : Icons.music_note_rounded,
                          size: 13,
                          color: KurmaColors.goldKiswah,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          widget.murottalPlaying ? 'Murottal On' : 'Murottal',
                          style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),

          // 2. Panoramic Makkah & Haramain Hero Card (mirrors home.blade.php)
          ClipRRect(
            borderRadius: BorderRadius.circular(30),
            child: Stack(
              children: [
                Positioned.fill(child: Image.asset(scene.asset, fit: BoxFit.cover)),
                Positioned.fill(
                  child: Container(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topCenter,
                        end: Alignment.bottomCenter,
                        colors: [
                          const Color(0xFF0B0603).withValues(alpha: 0.50),
                          const Color(0xFF0A0604).withValues(alpha: 0.90),
                        ],
                      ),
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(30),
                    border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Top Location Badges
                      Wrap(
                        spacing: 6,
                        runSpacing: 6,
                        alignment: WrapAlignment.spaceBetween,
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                            decoration: BoxDecoration(
                              color: Colors.black.withValues(alpha: 0.45),
                              borderRadius: BorderRadius.circular(999),
                              border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
                            ),
                            child: Text(
                              '$orgName · $alamat',
                              style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah),
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                            decoration: BoxDecoration(
                              color: Colors.black.withValues(alpha: 0.45),
                              borderRadius: BorderRadius.circular(999),
                              border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(Icons.place_rounded, size: 12, color: KurmaColors.goldKiswah),
                                const SizedBox(width: 4),
                                Text(scene.location, style: const TextStyle(fontSize: 10, color: Colors.white)),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      const Text(
                        'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ',
                        style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah),
                      ),
                      const SizedBox(height: 6),
                      const Text(
                        'Jadwal Pengajian, Denah Ruang, & Pusat Kegiatan.',
                        style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, height: 1.12, color: Colors.white),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        '$deskripsi “$motto”',
                        style: const TextStyle(fontSize: 12, color: Color(0xFFE7D8C9), height: 1.35),
                      ),
                      const SizedBox(height: 14),

                      // Frosted Quick Room Finder
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: Colors.black.withValues(alpha: 0.42),
                          borderRadius: BorderRadius.circular(22),
                          border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                const Text(
                                  'Cek Cepat Ruangan & Pemateri',
                                  style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Colors.white),
                                ),
                                if (featured != null)
                                  Flexible(
                                    child: Text(
                                      (featured['tema'] ?? '').toString(),
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(fontSize: 10, color: KurmaColors.goldKiswah),
                                    ),
                                  ),
                              ],
                            ),
                            const SizedBox(height: 8),
                            TextField(
                              onChanged: (v) => setState(() => _search = v),
                              style: const TextStyle(fontSize: 13, color: Color(0xFF1A120C), fontWeight: FontWeight.w600),
                              decoration: InputDecoration(
                                prefixIcon: const Icon(Icons.search_rounded, color: Color(0xFF7D6655)),
                                hintText: 'Ketik kelas, ustadz, atau pendamping...',
                                hintStyle: const TextStyle(color: Color(0xFF7A6A5C), fontSize: 12.5),
                                filled: true,
                                fillColor: Colors.white.withValues(alpha: 0.94),
                                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                                border: OutlineInputBorder(borderRadius: BorderRadius.circular(999), borderSide: BorderSide.none),
                              ),
                            ),
                            if (_quickMatches.isNotEmpty) ...[
                              const SizedBox(height: 10),
                              for (final rm in _quickMatches.take(4))
                                Container(
                                  margin: const EdgeInsets.only(bottom: 6),
                                  padding: const EdgeInsets.all(10),
                                  decoration: BoxDecoration(
                                    gradient: const LinearGradient(colors: [Color(0xFFE07A16), Color(0xFFC2600A)]),
                                    borderRadius: BorderRadius.circular(16),
                                  ),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        'Ruang ${rm['namaRuang']} · ${detectRoomFloor(rm)}',
                                        style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFFFEF3C7)),
                                      ),
                                      Text(
                                        (rm['kelas'] as List? ?? []).join(', '),
                                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Colors.white),
                                      ),
                                      if ((rm['pemateri'] ?? '').toString().isNotEmpty)
                                        Text('Pemateri: ${rm['pemateri']}', style: const TextStyle(fontSize: 10.5, color: Colors.white70)),
                                    ],
                                  ),
                                ),
                            ],
                            const SizedBox(height: 10),
                            Wrap(
                              spacing: 6,
                              runSpacing: 6,
                              children: [
                                AmberCapsuleButton(
                                  label: 'Jadwal Sholat & Kiblat',
                                  icon: Icons.explore_rounded,
                                  compact: true,
                                  gold: true,
                                  onPressed: () => widget.onNavigateTab(2),
                                ),
                                OutlinedButton(
                                  onPressed: () => widget.onNavigateTab(1),
                                  style: OutlinedButton.styleFrom(
                                    foregroundColor: Colors.white,
                                    side: BorderSide(color: Colors.white.withValues(alpha: 0.25)),
                                    shape: const StadiumBorder(),
                                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                                  ),
                                  child: const Text('Semua Jadwal', style: TextStyle(fontSize: 11)),
                                ),
                                OutlinedButton(
                                  onPressed: () => widget.onOpenLayananSection('struktur'),
                                  style: OutlinedButton.styleFrom(
                                    foregroundColor: Colors.white,
                                    side: BorderSide(color: Colors.white.withValues(alpha: 0.25)),
                                    shape: const StadiumBorder(),
                                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                                  ),
                                  child: const Text('Struktur', style: TextStyle(fontSize: 11)),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),

                      if (featured != null) ...[
                        const SizedBox(height: 12),
                        Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: Colors.black.withValues(alpha: 0.42),
                            borderRadius: BorderRadius.circular(22),
                            border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  const Text('● AGENDA TERDEKAT', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                                  const Spacer(),
                                  GestureDetector(
                                    onTap: () => widget.onNavigateTab(1),
                                    child: const Icon(Icons.north_east_rounded, size: 17, color: Colors.white70),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 4),
                              Text((featured['tema'] ?? '').toString(), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Colors.white)),
                              Text(
                                '${formatTanggalId(featured['tanggal']?.toString())} · ${featured['lokasi'] ?? 'Aula Utama'}',
                                style: const TextStyle(fontSize: 11, color: Color(0xFFE7D8C9)),
                              ),
                              const SizedBox(height: 10),
                              Row(
                                children: [
                                  _heroStat('${rooms.length}', 'Ruang'),
                                  const SizedBox(width: 8),
                                  _heroStat('${(featured['daftarKelas'] as List? ?? []).length}', 'Kelas'),
                                  const SizedBox(width: 8),
                                  _heroStat('${featuredJadwal.length}', 'Sesi'),
                                ],
                              ),
                              if (featuredJadwal.isNotEmpty) ...[
                                const SizedBox(height: 10),
                                for (final j in featuredJadwal.take(3))
                                  Padding(
                                    padding: const EdgeInsets.only(bottom: 4),
                                    child: Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        Expanded(
                                          child: Text((j['kegiatan'] ?? '').toString(), overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11.5, color: Colors.white70)),
                                        ),
                                        Text((j['waktu'] ?? '').toString(), style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                                      ],
                                    ),
                                  ),
                              ],
                            ],
                          ),
                        ),
                      ],

                      const SizedBox(height: 12),
                      // 4-Thumbnail Haramain Scene Switcher (exact match with home.blade.php)
                      Row(
                        children: [
                          for (int i = 0; i < 4; i++)
                            Expanded(
                              child: Padding(
                                padding: EdgeInsets.only(right: i < 3 ? 6 : 0),
                                child: GestureDetector(
                                  onTap: () => widget.onSelectScene(i),
                                  child: Container(
                                    height: 48,
                                    decoration: BoxDecoration(
                                      borderRadius: BorderRadius.circular(14),
                                      border: Border.all(
                                        color: widget.sceneIdx == i ? KurmaColors.goldKiswah : Colors.white.withValues(alpha: 0.25),
                                        width: widget.sceneIdx == i ? 2 : 1,
                                      ),
                                    ),
                                    clipBehavior: Clip.antiAlias,
                                    child: Stack(
                                      fit: StackFit.expand,
                                      children: [
                                        Image.asset(kHaramainScenes[i].asset, fit: BoxFit.cover),
                                        Container(color: Colors.black.withValues(alpha: 0.45)),
                                        Align(
                                          alignment: Alignment.bottomLeft,
                                          child: Padding(
                                            padding: const EdgeInsets.all(4),
                                            child: Text(
                                              kHaramainScenes[i].shortLabel,
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                              style: const TextStyle(fontSize: 8.5, fontWeight: FontWeight.w800, color: Colors.white),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                              ),
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),

          // 3. Prayer Times & Qibla Live Banner
          LiquidGlassCard(
            borderRadius: 24,
            padding: const EdgeInsets.all(14),
            onTap: () => widget.onNavigateTab(2),
            child: Row(
              children: [
                Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: KurmaColors.amberPrimary.withValues(alpha: 0.22),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.45)),
                  ),
                  child: const Icon(Icons.mosque_rounded, color: KurmaColors.goldKiswah, size: 22),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Sholat ${nextPrayer.next.label} · ${_fmtHm(nextPrayer.next.time)}',
                        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                      ),
                      Text(
                        '${ib.cityName} · Kiblat ${qibla.bearingDeg.toStringAsFixed(1)}° · Adzan ${ib.autoAdzan ? "Aktif" : "Mati"}',
                        style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted),
                      ),
                    ],
                  ),
                ),
                const Icon(Icons.arrow_forward_ios_rounded, size: 15, color: KurmaColors.goldKiswah),
              ],
            ),
          ),
          const SizedBox(height: 12),

          // 4. Interactive 2D & 3D Room Distribution
          if (rooms.isNotEmpty) ...[
            RoomSpatialWidget(rooms: rooms, searchQuery: _search),
            const SizedBox(height: 14),
          ],

          // 5. Pusat Layanan Photo Bento (mirrors home.blade.php)
          Row(
            children: [
              Expanded(
                child: _photoFeatureCard(
                  image: 'assets/images/makkah-night.jpg',
                  badge: 'TRANSPARANSI KAS',
                  title: formatRupiah(widget.totalSumbangan),
                  sub: 'Infaq & Takziah →',
                  onTap: () => widget.onOpenLayananSection('kas'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _photoFeatureCard(
                  image: 'assets/images/makkah-colonnade.jpg',
                  badge: 'AL-QURAN 30 JUZ',
                  title: 'Dakwah & Mushaf',
                  sub: 'Kajian & Terjemahan →',
                  onTap: () => widget.onOpenLayananSection('dakwah'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          _photoFeatureCard(
            image: 'assets/images/madinah-courtyard.jpg',
            badge: '6 TINGKAT',
            title: 'Struktur Organisasi Kurma',
            sub: 'Ketua · Wakil · Media · Pendakwah · Harian · Anggota →',
            onTap: () => widget.onOpenLayananSection('struktur'),
            height: 125,
          ),
          const SizedBox(height: 10),

          // 4 Operational Metric Cards (mirrors home.blade.php)
          Row(
            children: [
              _metricTile('${widget.pengajianList.length}', 'Pengajian', Icons.calendar_month_rounded, () => widget.onNavigateTab(1)),
              const SizedBox(width: 8),
              _metricTile('${widget.totalTerpal}', 'Gelar Terpal', Icons.festival_rounded, () => widget.onOpenLayananSection('terpal')),
              const SizedBox(width: 8),
              _metricTile('${widget.totalSiswa}', 'Absensi', Icons.fact_check_rounded, () => widget.onOpenLayananSection('absen')),
              const SizedBox(width: 8),
              _metricTile('Al-Ikram', 'Piket Masjid', Icons.cleaning_services_rounded, () => widget.onOpenLayananSection('piket')),
            ],
          ),
          const SizedBox(height: 14),

          // 6. Kotak Masukan Kurma (mirrors home.blade.php)
          if (showMasukan)
            LiquidGlassCard(
              borderRadius: 24,
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('SUARA JAMAAH', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.4, color: KurmaColors.goldKiswah)),
                  const SizedBox(height: 2),
                  const Text('Kotak Masukan Kurma', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: _namaCtrl, decoration: const InputDecoration(hintText: 'Nama lengkap'))),
                      const SizedBox(width: 8),
                      Expanded(child: TextField(controller: _rombelCtrl, decoration: const InputDecoration(hintText: 'Rombel (X PPLG 1)'))),
                    ],
                  ),
                  const SizedBox(height: 8),
                  TextField(controller: _masukanCtrl, maxLines: 2, decoration: const InputDecoration(hintText: 'Sampaikan saran untuk kegiatan...')),
                  const SizedBox(height: 10),
                  AmberCapsuleButton(
                    label: _sendingMasukan ? 'Mengirim...' : 'Kirim Masukan',
                    icon: Icons.send_rounded,
                    compact: true,
                    onPressed: _sendingMasukan ? null : _submitInlineMasukan,
                  ),
                  if (visibleMasukan.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    for (final m in visibleMasukan)
                      Container(
                        width: double.infinity,
                        margin: const EdgeInsets.only(bottom: 6),
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.05), borderRadius: BorderRadius.circular(14)),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('“${m['masukan']}”', style: const TextStyle(fontSize: 12)),
                            const SizedBox(height: 2),
                            Text('${m['nama']} · ${m['rombel']}', style: const TextStyle(fontSize: 10, color: KurmaColors.goldKiswah, fontWeight: FontWeight.w700)),
                          ],
                        ),
                      ),
                  ],
                ],
              ),
            ),
        ],
      ),
    );
  }

  Widget _photoFeatureCard({
    required String image,
    required String badge,
    required String title,
    required String sub,
    required VoidCallback onTap,
    double height = 148,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: ClipRRect(
        borderRadius: BorderRadius.circular(24),
        child: SizedBox(
          height: height,
          child: Stack(
            fit: StackFit.expand,
            children: [
              Image.asset(image, fit: BoxFit.cover),
              Container(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [Colors.black.withValues(alpha: 0.25), const Color(0xFF0A0603).withValues(alpha: 0.88)],
                  ),
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                      decoration: BoxDecoration(
                        color: Colors.black.withValues(alpha: 0.45),
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(color: Colors.white.withValues(alpha: 0.2)),
                      ),
                      child: Text(badge, style: const TextStyle(fontSize: 9, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                    ),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Colors.white)),
                        Text(sub, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 10.5, color: KurmaColors.goldKiswah, fontWeight: FontWeight.w700)),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _metricTile(String val, String label, IconData icon, VoidCallback onTap) {
    return Expanded(
      child: LiquidGlassCard(
        borderRadius: 20,
        padding: const EdgeInsets.all(10),
        onTap: onTap,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, size: 17, color: KurmaColors.goldKiswah),
            const SizedBox(height: 8),
            Text(val, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
            Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 10, color: KurmaColors.textMuted)),
          ],
        ),
      ),
    );
  }

  Widget _heroStat(String val, String label) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 8),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
        ),
        child: Column(
          children: [
            Text(val, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Colors.white)),
            Text(label, style: const TextStyle(fontSize: 9.5, color: KurmaColors.goldKiswah, fontWeight: FontWeight.w700)),
          ],
        ),
      ),
    );
  }
}
