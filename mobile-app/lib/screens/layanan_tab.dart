import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import '../core/app_theme.dart';
import '../core/app_updater.dart';
import '../core/kurma_api.dart';

class LayananTab extends StatefulWidget {
  final KurmaApi api;
  final Map<String, dynamic> dashboard;
  final Map<String, dynamic>? user;
  final List<Map<String, dynamic>> pengurusList;
  final List<Map<String, dynamic>> terpalList;
  final List<Map<String, dynamic>> piketList;
  final List<Map<String, dynamic>> absensiList;
  final List<String> absensiTanggal;
  final List<Map<String, dynamic>> sumbanganList;
  final List<Map<String, dynamic>> uangMakanList;
  final List<Map<String, dynamic>> dakwahList;
  final String activeSection;
  final ValueChanged<String> onChangeSection;
  final Future<void> Function() onRefresh;

  const LayananTab({
    super.key,
    required this.api,
    required this.dashboard,
    required this.user,
    required this.pengurusList,
    required this.terpalList,
    required this.piketList,
    required this.absensiList,
    required this.absensiTanggal,
    required this.sumbanganList,
    required this.uangMakanList,
    required this.dakwahList,
    required this.activeSection,
    required this.onChangeSection,
    required this.onRefresh,
  });

  @override
  State<LayananTab> createState() => _LayananTabState();
}

class _LayananTabState extends State<LayananTab> {
  // Struktur search
  String _anggotaSearch = '';

  // Absensi filters
  String _absenQuery = '';
  String _absenKelas = 'Semua';
  String _absenGender = 'Semua';

  // Terpal filter
  String _terpalFilter = 'all';

  // Galeri tab
  String _galeriTab = 'galeri';

  // Uang makan inline form
  final _umNamaCtrl = TextEditingController();
  final _umKelasCtrl = TextEditingController();
  final _umNomCtrl = TextEditingController();
  bool _umBusy = false;

  // Mushaf Al-Quran 30 Juz state (from equran.id matching website guest/dakwah)
  List<Map<String, dynamic>> _suratList = [];
  Map<String, dynamic>? _suratData;
  int _selectedSurat = 1;
  int _quranPage = 0;
  double _arabicSize = 26;
  bool _loadingQuran = false;
  bool _quranInitStarted = false;

  @override
  void dispose() {
    _umNamaCtrl.dispose();
    _umKelasCtrl.dispose();
    _umNomCtrl.dispose();
    super.dispose();
  }

  void _ensureQuranLoaded() {
    if (_quranInitStarted) return;
    _quranInitStarted = true;
    _loadSuratList();
  }

  Future<void> _loadSuratList() async {
    setState(() => _loadingQuran = true);
    final client = HttpClient()..connectionTimeout = const Duration(seconds: 15);
    try {
      final req = await client.getUrl(Uri.parse('https://equran.id/api/v2/surat')).timeout(const Duration(seconds: 15));
      final res = await req.close().timeout(const Duration(seconds: 15));
      final body = await res.transform(utf8.decoder).join().timeout(const Duration(seconds: 15));
      final decoded = jsonDecode(body);
      if (decoded is Map && decoded['data'] is List && mounted) {
        _suratList = (decoded['data'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
      }
      await _loadSuratDetail(_selectedSurat);
    } catch (_) {
      if (mounted) setState(() => _loadingQuran = false);
    } finally {
      client.close(force: true);
    }
  }

  Future<void> _loadSuratDetail(int nomor) async {
    setState(() {
      _selectedSurat = nomor;
      _quranPage = 0;
      _loadingQuran = true;
    });
    final client = HttpClient()..connectionTimeout = const Duration(seconds: 15);
    try {
      final req = await client.getUrl(Uri.parse('https://equran.id/api/v2/surat/$nomor')).timeout(const Duration(seconds: 15));
      final res = await req.close().timeout(const Duration(seconds: 15));
      final body = await res.transform(utf8.decoder).join().timeout(const Duration(seconds: 15));
      final decoded = jsonDecode(body);
      if (decoded is Map && decoded['data'] is Map && mounted) {
        setState(() {
          _suratData = Map<String, dynamic>.from(decoded['data'] as Map);
          _loadingQuran = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loadingQuran = false);
    } finally {
      client.close(force: true);
    }
  }

  String _toArabicNum(int n) {
    const digits = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    return n.toString().split('').map((c) => digits[int.tryParse(c) ?? 0]).join();
  }

  @override
  Widget build(BuildContext context) {
    final sec = widget.activeSection;
    if (sec == 'dakwah') {
      _ensureQuranLoaded();
    }

    return RefreshIndicator(
      onRefresh: widget.onRefresh,
      color: KurmaColors.goldKiswah,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(14, 10, 14, 110),
        children: [
          LiquidGlassCard(
            borderRadius: 24,
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'PUSAT LAYANAN & ORGANISASI',
                  style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.4, color: KurmaColors.goldKiswah),
                ),
                const SizedBox(height: 10),
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      _secChip('struktur', 'Struktur 6 Tingkat'),
                      _secChip('dakwah', 'Dakwah & Al-Quran'),
                      _secChip('terpal', 'Gelar Terpal'),
                      _secChip('piket', 'Piket Masjid'),
                      _secChip('absen', 'Absensi H1–H5'),
                      _secChip('kas', 'Kas & Uang Makan'),
                      _secChip('galeri', 'Galeri Foto'),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),

          if (sec == 'struktur') ..._buildStrukturTree(),
          if (sec == 'dakwah') ..._buildDakwahAndQuran(),
          if (sec == 'terpal') ..._buildTerpal(),
          if (sec == 'piket') ..._buildPiket(),
          if (sec == 'absen') ..._buildAbsensi(),
          if (sec == 'kas') ..._buildKasAndUangMakan(),
          if (sec == 'galeri') ..._buildGaleri(),
        ],
      ),
    );
  }

  Widget _secChip(String key, String label) {
    final active = widget.activeSection == key;
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: GestureDetector(
        onTap: () => widget.onChangeSection(key),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
          decoration: BoxDecoration(
            color: active ? KurmaColors.amberPrimary : Colors.white.withValues(alpha: 0.08),
            borderRadius: BorderRadius.circular(999),
            border: Border.all(color: active ? KurmaColors.goldKiswah : Colors.white.withValues(alpha: 0.14)),
          ),
          child: Text(
            label,
            style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : KurmaColors.textMuted),
          ),
        ),
      ),
    );
  }

  // 1. Hierarchical Struktur Organisasi matching guest/organisasi.blade.php
  List<Widget> _buildStrukturTree() {
    final byDiv = <String, List<Map<String, dynamic>>>{
      'ketua': [],
      'wakil': [],
      'media': [],
      'pendakwah': [],
      'harian': [],
      'anggota': [],
    };
    for (final p in widget.pengurusList) {
      final d = (p['divisi'] ?? 'anggota').toString().toLowerCase();
      (byDiv[byDiv.containsKey(d) ? d : 'anggota']!).add(p);
    }

    final q = _anggotaSearch.trim().toLowerCase();
    final anggotaFiltered = byDiv['anggota']!.where((a) {
      if (q.isEmpty) return true;
      return '${a['nama']} ${a['kelas']} ${a['jabatan']}'.toLowerCase().contains(q);
    }).toList();

    return [
      // Ketua Spotlight Card (matches organisasi.blade.php)
      for (final k in byDiv['ketua']!)
        ClipRRect(
          borderRadius: BorderRadius.circular(26),
          child: Stack(
            children: [
              Positioned.fill(child: Image.asset('assets/images/makkah-night.jpg', fit: BoxFit.cover)),
              Positioned.fill(child: Container(color: const Color(0xFF140B06).withValues(alpha: 0.86))),
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(26),
                  border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.5)),
                ),
                child: Row(
                  children: [
                    _avatar((k['foto'] ?? '').toString(), (k['nama'] ?? 'K').toString(), size: 54),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('KETUA KURMA', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.4, color: KurmaColors.goldKiswah)),
                          const SizedBox(height: 2),
                          Text((k['nama'] ?? '').toString(), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.white)),
                          Text('${k['jabatan'] ?? ''}${k['kelas'] != null && k['kelas'].toString().isNotEmpty ? ' · ${k['kelas']}' : ''}', style: const TextStyle(fontSize: 12, color: KurmaColors.goldKiswah)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),

      Center(child: Container(width: 2, height: 18, color: KurmaColors.amberPrimary.withValues(alpha: 0.55))),

      for (final w in byDiv['wakil']!)
        LiquidGlassCard(
          borderRadius: 22,
          borderColor: KurmaColors.amberPrimary.withValues(alpha: 0.55),
          child: Row(
            children: [
              _avatar((w['foto'] ?? '').toString(), (w['nama'] ?? 'W').toString(), size: 48),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('WAKIL KURMA', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                    Text((w['nama'] ?? '').toString(), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                    Text('${w['jabatan'] ?? ''}${w['kelas'] != null && w['kelas'].toString().isNotEmpty ? ' · ${w['kelas']}' : ''}', style: const TextStyle(fontSize: 11.5, color: KurmaColors.textMuted)),
                  ],
                ),
              ),
            ],
          ),
        ),

      Center(child: Container(width: 2, height: 18, color: KurmaColors.amberPrimary.withValues(alpha: 0.55))),

      for (final div in [
        ('media', 'Bagian Media', 'Publikasi, Desain & Dokumentasi'),
        ('pendakwah', 'Bagian Pendakwah', 'Materi Kajian, MC & Tilawah'),
        ('harian', 'Bagian Harian', 'Sekretariat, Kas & Operasional'),
      ]) ...[
        LiquidGlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(div.$2, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                      Text(div.$3, style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                    ],
                  ),
                  Text('${byDiv[div.$1]!.length}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                ],
              ),
              const SizedBox(height: 10),
              for (final m in byDiv[div.$1]!)
                Container(
                  margin: const EdgeInsets.only(bottom: 6),
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.05), borderRadius: BorderRadius.circular(14)),
                  child: Row(
                    children: [
                      _avatar((m['foto'] ?? '').toString(), (m['nama'] ?? 'P').toString(), size: 38),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text((m['nama'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                            Text('${m['jabatan'] ?? ''}${m['kelas'] != null && m['kelas'].toString().isNotEmpty ? ' · ${m['kelas']}' : ''}', style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
        const SizedBox(height: 10),
      ],

      // Anggota Search & Grid
      LiquidGlassCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Anggota Kurma (${byDiv['anggota']!.length})', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
            const SizedBox(height: 8),
            TextField(
              onChanged: (v) => setState(() => _anggotaSearch = v),
              decoration: const InputDecoration(prefixIcon: Icon(Icons.search_rounded), hintText: 'Cari anggota atau kelas...'),
            ),
            const SizedBox(height: 10),
            for (final a in anggotaFiltered)
              Container(
                margin: const EdgeInsets.only(bottom: 6),
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.05), borderRadius: BorderRadius.circular(14)),
                child: Row(
                  children: [
                    _avatar((a['foto'] ?? '').toString(), (a['nama'] ?? 'A').toString(), size: 36),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text((a['nama'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                          Text('${a['kelas'] ?? a['jabatan'] ?? ''}', style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    ];
  }

  // 2. Dakwah & Full 30-Juz Mushaf Al-Quran matching guest/dakwah.blade.php
  List<Widget> _buildDakwahAndQuran() {
    final ayats = (_suratData?['ayat'] as List? ?? []).whereType<Map>().toList();
    const perPage = 5;
    final totalPages = (ayats.length / perPage).ceil().clamp(1, 999);
    final pageItems = ayats.skip(_quranPage * perPage).take(perPage).toList();

    return [
      LiquidGlassCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('MUSHAF DIGITAL 30 JUZ', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.3, color: KurmaColors.goldKiswah)),
                      Text('Al-Quran & Terjemahan Kemenag', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                    ],
                  ),
                ),
                Row(
                  children: [
                    IconButton(onPressed: () => setState(() => _arabicSize = (_arabicSize - 2).clamp(20, 42)), icon: const Text('A-', style: TextStyle(fontWeight: FontWeight.w800))),
                    IconButton(onPressed: () => setState(() => _arabicSize = (_arabicSize + 2).clamp(20, 42)), icon: const Text('A+', style: TextStyle(fontWeight: FontWeight.w800))),
                  ],
                ),
              ],
            ),
            const SizedBox(height: 8),
            if (_suratList.isNotEmpty)
              DropdownButtonFormField<int>(
                initialValue: _selectedSurat,
                isExpanded: true,
                dropdownColor: const Color(0xFF1A120C),
                decoration: const InputDecoration(labelText: 'Pilih Surat Al-Quran'),
                items: _suratList
                    .map((s) => DropdownMenuItem<int>(
                          value: (s['nomor'] as num).toInt(),
                          child: Text('${s['nomor']}. ${s['namaLatin']} (${s['nama']})', overflow: TextOverflow.ellipsis),
                        ))
                    .toList(),
                onChanged: (v) {
                  if (v != null) _loadSuratDetail(v);
                },
              ),
            const SizedBox(height: 12),
            if (_loadingQuran)
              const Padding(
                padding: EdgeInsets.all(24),
                child: Center(child: CircularProgressIndicator(color: KurmaColors.goldKiswah)),
              )
            else if (_suratData != null) ...[
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: const Color(0xFF10241C),
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.35)),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('${_suratData!['tempatTurun']} · ${_suratData!['jumlahAyat']} Ayat', style: const TextStyle(fontSize: 10.5, color: Color(0xFFD4B475))),
                          Text('${_suratData!['namaLatin']} — ${_suratData!['arti']}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Colors.white)),
                        ],
                      ),
                    ),
                    Text((_suratData!['nama'] ?? '').toString(), style: const TextStyle(fontSize: 22, color: Color(0xFFD4B475))),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              if (_quranPage == 0 && _selectedSurat != 1 && _selectedSurat != 9)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 8),
                  child: Center(child: Text('بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ', style: TextStyle(fontSize: 22, color: KurmaColors.goldKiswah))),
                ),
              for (final a in pageItems)
                Container(
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  decoration: const BoxDecoration(border: Border(bottom: BorderSide(color: Colors.white12))),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(
                        '${a['teksArab']}  (${_toArabicNum((a['nomorAyat'] as num).toInt())})',
                        textDirection: TextDirection.rtl,
                        style: TextStyle(fontSize: _arabicSize, height: 1.9, color: Colors.white),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        '${a['nomorAyat']}. ${a['teksIndonesia']}',
                        style: const TextStyle(fontSize: 12.5, color: KurmaColors.textMuted, height: 1.45),
                      ),
                    ],
                  ),
                ),
              const SizedBox(height: 10),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  OutlinedButton(
                    onPressed: _quranPage > 0 ? () => setState(() => _quranPage--) : null,
                    child: const Text('Sebelumnya'),
                  ),
                  Text('Hal ${_quranPage + 1} / $totalPages', style: const TextStyle(fontSize: 12, color: KurmaColors.goldKiswah)),
                  OutlinedButton(
                    onPressed: _quranPage + 1 < totalPages ? () => setState(() => _quranPage++) : null,
                    child: const Text('Berikutnya'),
                  ),
                ],
              ),
            ] else
              const Text('Mushaf membutuhkan koneksi internet (equran.id). Tarik layar untuk mencoba ulang.', style: TextStyle(fontSize: 12, color: KurmaColors.textMuted)),
          ],
        ),
      ),
      const SizedBox(height: 12),
      for (final d in widget.dakwahList)
        Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: LiquidGlassCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text((d['pemateri'] ?? 'Tim Dakwah').toString(), style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                    Text(formatTanggalId(d['tanggal']?.toString()), style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                  ],
                ),
                const SizedBox(height: 6),
                Text((d['judul'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                const SizedBox(height: 4),
                Text((d['deskripsi'] ?? '').toString(), style: const TextStyle(fontSize: 12.5, color: KurmaColors.textMuted)),
                if ((d['youtubeId'] ?? '').toString().isNotEmpty) ...[
                  const SizedBox(height: 10),
                  AmberCapsuleButton(
                    label: 'Tonton Video Kajian di YouTube',
                    icon: Icons.play_circle_fill_rounded,
                    compact: true,
                    onPressed: () => AppUpdater.openBrowser('https://www.youtube.com/watch?v=${d['youtubeId']}'),
                  ),
                ],
              ],
            ),
          ),
        ),
    ];
  }

  List<Widget> _buildTerpal() {
    final list = widget.terpalList.where((gt) => _terpalFilter == 'all' || (gt['status'] ?? 'upcoming') == _terpalFilter).toList();
    return [
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: [
            for (final st in [('all', 'Semua'), ('upcoming', 'Akan Datang'), ('ongoing', 'Berlangsung'), ('selesai', 'Selesai')])
              Padding(
                padding: const EdgeInsets.only(right: 6, bottom: 10),
                child: GestureDetector(
                  onTap: () => setState(() => _terpalFilter = st.$1),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    decoration: BoxDecoration(
                      color: _terpalFilter == st.$1 ? KurmaColors.amberPrimary : Colors.white.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(st.$2, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                  ),
                ),
              ),
          ],
        ),
      ),
      if (list.isEmpty)
        const LiquidGlassCard(child: Text('Belum ada data plot gelar terpal.')),
      for (final gt in list)
        Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: LiquidGlassCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text('Kelas ${gt['kelas'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(color: KurmaColors.amberPrimary.withValues(alpha: 0.2), borderRadius: BorderRadius.circular(999)),
                      child: Text((gt['lokasi'] ?? '-').toString(), style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah)),
                    ),
                  ],
                ),
                const SizedBox(height: 4),
                Text('${formatTanggalId(gt['tanggal']?.toString())} · ${(gt['tema'] ?? '').toString()}', style: const TextStyle(fontSize: 11.5, color: KurmaColors.textMuted)),
                if ((gt['pembimbing'] as List? ?? []).isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text('Pembimbing: ${(gt['pembimbing'] as List).whereType<Map>().map((e) => e['nama']).join(', ')}', style: const TextStyle(fontSize: 12, color: KurmaColors.goldKiswah)),
                ],
                if ((gt['pendamping'] as List? ?? []).isNotEmpty)
                  Text('Pendamping: ${(gt['pendamping'] as List).whereType<Map>().map((e) => e['nama']).join(', ')}', style: const TextStyle(fontSize: 12)),
                if ((gt['panitia'] as List? ?? []).isNotEmpty)
                  Text('Panitia: ${(gt['panitia'] as List).whereType<Map>().map((e) => e['nama']).join(', ')}', style: const TextStyle(fontSize: 11.5, color: KurmaColors.textMuted)),
              ],
            ),
          ),
        ),
    ];
  }

  List<Widget> _buildPiket() {
    if (widget.piketList.isEmpty) return [const LiquidGlassCard(child: Text('Belum ada jadwal piket masjid.'))];
    return [
      for (final pk in widget.piketList)
        Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: LiquidGlassCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(formatTanggalId(pk['tanggal']?.toString()), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15, color: KurmaColors.goldKiswah)),
                const SizedBox(height: 8),
                for (final pt in (pk['petugas'] as List? ?? []).whereType<Map>())
                  Container(
                    margin: const EdgeInsets.only(bottom: 6),
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.06), borderRadius: BorderRadius.circular(14)),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text((pt['nama'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                              Text('${pt['rombel'] ?? ''} · ${pt['rayon'] ?? ''}', style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(color: KurmaColors.amberPrimary.withValues(alpha: 0.2), borderRadius: BorderRadius.circular(999)),
                          child: Text((pt['tugas'] ?? 'Umum').toString(), style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah)),
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ),
    ];
  }

  List<Widget> _buildAbsensi() {
    final canManageAbsen = (widget.user?['role'] == 'admin' || widget.user?['role'] == 'panitia');
    final q = _absenQuery.trim().toLowerCase();
    final filtered = widget.absensiList.where((s) {
      if (_absenKelas != 'Semua' && (s['kelas'] ?? '').toString() != _absenKelas) return false;
      if (_absenGender != 'Semua' && (s['gender'] ?? '').toString() != _absenGender) return false;
      if (q.isEmpty) return true;
      return '${s['nama']} ${s['rombel']} ${s['rayon']}'.toLowerCase().contains(q);
    }).toList();

    return [
      LiquidGlassCard(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            TextField(
              onChanged: (v) => setState(() => _absenQuery = v),
              decoration: const InputDecoration(prefixIcon: Icon(Icons.search_rounded), hintText: 'Cari nama, rombel, atau rayon...'),
            ),
            const SizedBox(height: 8),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  for (final k in ['Semua', 'X', 'XI', 'XII'])
                    Padding(
                      padding: const EdgeInsets.only(right: 6),
                      child: ChoiceChip(
                        label: Text(k == 'Semua' ? 'Semua Kelas' : 'Kelas $k', style: const TextStyle(fontSize: 11)),
                        selected: _absenKelas == k,
                        onSelected: (_) => setState(() => _absenKelas = k),
                      ),
                    ),
                  for (final g in [('Semua', 'L+P'), ('L', 'Laki-laki'), ('P', 'Perempuan')])
                    Padding(
                      padding: const EdgeInsets.only(right: 6),
                      child: ChoiceChip(
                        label: Text(g.$2, style: const TextStyle(fontSize: 11)),
                        selected: _absenGender == g.$1,
                        onSelected: (_) => setState(() => _absenGender = g.$1),
                      ),
                    ),
                ],
              ),
            ),
            if (widget.absensiTanggal.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                'Sesi: ${[for (int i = 0; i < widget.absensiTanggal.length && i < 5; i++) 'H${i + 1} (${widget.absensiTanggal[i]})'].join(' · ')}',
                style: const TextStyle(fontSize: 10.5, color: KurmaColors.goldKiswah),
              ),
            ],
          ],
        ),
      ),
      const SizedBox(height: 10),
      if (filtered.isEmpty)
        const LiquidGlassCard(child: Text('Data absensi tidak ditemukan.')),
      for (final s in filtered.take(80))
        Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: LiquidGlassCard(
            borderRadius: 20,
            padding: const EdgeInsets.all(12),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text((s['nama'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                      Text('Kelas ${s['kelas']} · ${s['rombel']} · ${s['rayon']} (${s['gender']})', style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                    ],
                  ),
                ),
                Row(
                  children: [
                    for (int i = 0; i < 5; i++)
                      GestureDetector(
                        onTap: canManageAbsen
                            ? () async {
                                await widget.api.toggleAbsensiCheck(s['id'] as int, i);
                                await widget.onRefresh();
                              }
                            : null,
                        child: Builder(
                          builder: (_) {
                            final checked = (s['absensi'] is List && i < (s['absensi'] as List).length) ? (s['absensi'][i] == true) : false;
                            return Container(
                              margin: const EdgeInsets.only(left: 4),
                              width: 24,
                              height: 24,
                              decoration: BoxDecoration(
                                color: checked ? KurmaColors.amberPrimary : Colors.white.withValues(alpha: 0.08),
                                borderRadius: BorderRadius.circular(7),
                              ),
                              child: Center(
                                child: Text('H${i + 1}', style: TextStyle(fontSize: 8.5, fontWeight: FontWeight.w800, color: checked ? Colors.white : Colors.white54)),
                              ),
                            );
                          },
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
        ),
    ];
  }

  List<Widget> _buildKasAndUangMakan() {
    final total = widget.sumbanganList.fold<int>(0, (sum, item) => sum + ((item['nominal'] as num?)?.toInt() ?? 0));
    final canInputUm = widget.user != null;

    return [
      LiquidGlassCard(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('TOTAL DANA SUMBANGAN & INFAQ', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.4, color: KurmaColors.goldKiswah)),
            const SizedBox(height: 6),
            Text(formatRupiah(total), style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w800)),
          ],
        ),
      ),
      const SizedBox(height: 10),
      for (final item in widget.sumbanganList)
        Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: LiquidGlassCard(
            borderRadius: 20,
            padding: const EdgeInsets.all(12),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text((item['nama'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                    Text('${item['tipe']} · ${formatTanggalId(item['tanggal']?.toString())}', style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                  ],
                ),
                Text('+${formatRupiah(item['nominal'] ?? 0)}', style: const TextStyle(fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
              ],
            ),
          ),
        ),
      if (canInputUm) ...[
        const SizedBox(height: 10),
        LiquidGlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('SETORAN UANG MAKAN', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.4, color: KurmaColors.goldKiswah)),
              const SizedBox(height: 8),
              TextField(controller: _umNamaCtrl, decoration: const InputDecoration(hintText: 'Nama Penyetor')),
              const SizedBox(height: 8),
              TextField(controller: _umKelasCtrl, decoration: const InputDecoration(hintText: 'Kelas / Rombel')),
              const SizedBox(height: 8),
              TextField(controller: _umNomCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(hintText: 'Nominal Rupiah')),
              const SizedBox(height: 10),
              AmberCapsuleButton(
                label: _umBusy ? 'Menyimpan...' : 'Catat Setoran Uang Makan',
                compact: true,
                onPressed: _umBusy
                    ? null
                    : () async {
                        final nom = int.tryParse(_umNomCtrl.text.trim()) ?? 0;
                        if (_umNamaCtrl.text.trim().isEmpty || nom <= 0) return;
                        setState(() => _umBusy = true);
                        final res = await widget.api.postUangMakan(_umNamaCtrl.text.trim(), _umKelasCtrl.text.trim(), nom);
                        setState(() => _umBusy = false);
                        if (res.ok) {
                          _umNamaCtrl.clear();
                          _umKelasCtrl.clear();
                          _umNomCtrl.clear();
                          await widget.onRefresh();
                        }
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(res.ok ? 'Setoran tercatat!' : (res.error ?? 'Gagal'))));
                        }
                      },
              ),
              if (widget.uangMakanList.isNotEmpty) ...[
                const SizedBox(height: 12),
                for (final um in widget.uangMakanList.take(15))
                  ListTile(
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    title: Text('${um['nama']} (${um['kelas']})', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                    trailing: Text(formatRupiah(um['nominal'] ?? 0), style: const TextStyle(color: KurmaColors.goldKiswah, fontWeight: FontWeight.w800)),
                  ),
              ],
            ],
          ),
        ),
      ],
    ];
  }

  // 7. Galeri Foto & Lightbox (mirrors guest/galeri.blade.php)
  List<Widget> _buildGaleri() {
    final tabs = {
      'galeri': (widget.dashboard['fotoGaleri'] as List? ?? []).whereType<Map>().toList(),
      'aktivitas': (widget.dashboard['fotoAktivitas'] as List? ?? []).whereType<Map>().toList(),
      'banner': (widget.dashboard['fotoBanner'] as List? ?? []).whereType<Map>().toList(),
    };
    final items = tabs[_galeriTab] ?? [];

    return [
      Row(
        children: [
          for (final t in [('galeri', 'Galeri'), ('aktivitas', 'Aktivitas'), ('banner', 'Banner')])
            Padding(
              padding: const EdgeInsets.only(right: 8, bottom: 10),
              child: ChoiceChip(
                label: Text('${t.$2} (${tabs[t.$1]!.length})', style: const TextStyle(fontSize: 11.5)),
                selected: _galeriTab == t.$1,
                onSelected: (_) => setState(() => _galeriTab = t.$1),
              ),
            ),
        ],
      ),
      if (items.isEmpty)
        const LiquidGlassCard(child: Center(child: Text('Belum ada foto pada kategori ini.')))
      else
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, crossAxisSpacing: 10, mainAxisSpacing: 10, childAspectRatio: 0.9),
          itemCount: items.length,
          itemBuilder: (_, i) {
            final f = items[i];
            final url = widget.api.resolveMediaUrl((f['url'] ?? '').toString());
            return GestureDetector(
              onTap: () => showDialog(
                context: context,
                builder: (ctx) => Dialog(
                  backgroundColor: Colors.black,
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Image.network(url, fit: BoxFit.contain),
                      if ((f['title'] ?? '').toString().isNotEmpty)
                        Padding(
                          padding: const EdgeInsets.all(10),
                          child: Text((f['title'] ?? '').toString(), style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
                        ),
                    ],
                  ),
                ),
              ),
              child: LiquidGlassCard(
                borderRadius: 20,
                padding: EdgeInsets.zero,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Expanded(child: ClipRRect(borderRadius: const BorderRadius.vertical(top: Radius.circular(20)), child: Image.network(url, fit: BoxFit.cover))),
                    if ((f['title'] ?? '').toString().isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.all(8),
                        child: Text((f['title'] ?? '').toString(), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                      ),
                  ],
                ),
              ),
            );
          },
        ),
    ];
  }

  Widget _avatar(String foto, String nama, {double size = 42}) {
    final initial = nama.trim().isNotEmpty ? nama.trim()[0].toUpperCase() : 'K';
    if (foto.isNotEmpty) {
      return ClipOval(
        child: Image.network(
          widget.api.resolveMediaUrl(foto),
          width: size,
          height: size,
          fit: BoxFit.cover,
          errorBuilder: (_, _, _) => _fallbackCircle(initial, size),
        ),
      );
    }
    return _fallbackCircle(initial, size);
  }

  Widget _fallbackCircle(String initial, double size) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: KurmaColors.amberPrimary.withValues(alpha: 0.22),
        border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.45)),
      ),
      child: Center(child: Text(initial, style: const TextStyle(fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah))),
    );
  }
}
