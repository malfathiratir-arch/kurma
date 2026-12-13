import 'package:flutter/material.dart';
import '../core/app_theme.dart';
import '../core/kurma_api.dart';

class LayananTab extends StatefulWidget {
  final KurmaApi api;
  final List<Map<String, dynamic>> pengurusList;
  final List<Map<String, dynamic>> terpalList;
  final List<Map<String, dynamic>> piketList;
  final List<Map<String, dynamic>> absensiList;
  final List<String> absensiTanggal;
  final List<Map<String, dynamic>> sumbanganList;
  final List<Map<String, dynamic>> dakwahList;
  final Future<void> Function() onRefresh;

  const LayananTab({
    super.key,
    required this.api,
    required this.pengurusList,
    required this.terpalList,
    required this.piketList,
    required this.absensiList,
    required this.absensiTanggal,
    required this.sumbanganList,
    required this.dakwahList,
    required this.onRefresh,
  });

  @override
  State<LayananTab> createState() => _LayananTabState();
}

class _LayananTabState extends State<LayananTab> {
  String _section = 'struktur'; // struktur, terpal, piket, absen, kas, dakwah
  String _absenQuery = '';

  static const _divisions = [
    ('ketua', 'Ketua Umum'),
    ('wakil', 'Wakil Ketua'),
    ('media', 'Divisi Media'),
    ('pendakwah', 'Divisi Pendakwah'),
    ('harian', 'Divisi Harian'),
    ('anggota', 'Anggota Kurma'),
  ];

  @override
  Widget build(BuildContext context) {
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
                      _secChip('terpal', 'Gelar Terpal'),
                      _secChip('piket', 'Piket Masjid'),
                      _secChip('absen', 'Absensi H1–H5'),
                      _secChip('kas', 'Kas Sumbangan'),
                      _secChip('dakwah', 'Dakwah'),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),

          if (_section == 'struktur') ..._buildStruktur(),
          if (_section == 'terpal') ..._buildTerpal(),
          if (_section == 'piket') ..._buildPiket(),
          if (_section == 'absen') ..._buildAbsensi(),
          if (_section == 'kas') ..._buildKas(),
          if (_section == 'dakwah') ..._buildDakwah(),
        ],
      ),
    );
  }

  Widget _secChip(String key, String label) {
    final active = _section == key;
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: GestureDetector(
        onTap: () => setState(() => _section = key),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
          decoration: BoxDecoration(
            color: active ? KurmaColors.amberPrimary : Colors.white.withValues(alpha: 0.08),
            borderRadius: BorderRadius.circular(999),
            border: Border.all(color: active ? KurmaColors.goldKiswah : Colors.white.withValues(alpha: 0.14)),
          ),
          child: Text(
            label,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: active ? Colors.white : KurmaColors.textMuted,
            ),
          ),
        ),
      ),
    );
  }

  List<Widget> _buildStruktur() {
    if (widget.pengurusList.isEmpty) {
      return [const LiquidGlassCard(child: Text('Data pengurus belum tersedia.'))];
    }

    return [
      for (final div in _divisions) ...[
        Builder(
          builder: (_) {
            final members = widget.pengurusList
                .where((p) => (p['divisi'] ?? 'anggota').toString().toLowerCase() == div.$1)
                .toList();
            if (members.isEmpty) return const SizedBox.shrink();

            return Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: LiquidGlassCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(div.$2, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15, color: KurmaColors.goldKiswah)),
                        Text('${members.length} Personil', style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                      ],
                    ),
                    const SizedBox(height: 10),
                    for (final m in members) ...[
                      Container(
                        margin: const EdgeInsets.only(bottom: 8),
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.06),
                          borderRadius: BorderRadius.circular(18),
                          border: Border.all(color: Colors.white.withValues(alpha: 0.1)),
                        ),
                        child: Row(
                          children: [
                            _avatar((m['foto'] ?? '').toString(), (m['nama'] ?? 'K').toString()),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text((m['nama'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                                  Text(
                                    '${m['jabatan'] ?? ''}${m['kelas'] != null && m['kelas'].toString().isNotEmpty ? ' · ${m['kelas']}' : ''}',
                                    style: const TextStyle(fontSize: 11.5, color: KurmaColors.textMuted),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            );
          },
        ),
      ],
    ];
  }

  Widget _avatar(String foto, String nama) {
    final initial = nama.trim().isNotEmpty ? nama.trim()[0].toUpperCase() : 'K';
    if (foto.isNotEmpty) {
      return ClipOval(
        child: Image.network(
          widget.api.resolveMediaUrl(foto),
          width: 42,
          height: 42,
          fit: BoxFit.cover,
          errorBuilder: (_, _, _) => _fallbackCircle(initial),
        ),
      );
    }
    return _fallbackCircle(initial);
  }

  Widget _fallbackCircle(String initial) {
    return Container(
      width: 42,
      height: 42,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: KurmaColors.amberPrimary.withValues(alpha: 0.22),
        border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.45)),
      ),
      child: Center(
        child: Text(initial, style: const TextStyle(fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
      ),
    );
  }

  List<Widget> _buildTerpal() {
    if (widget.terpalList.isEmpty) {
      return [const LiquidGlassCard(child: Text('Belum ada data plot gelar terpal.'))];
    }
    return widget.terpalList.map((gt) {
      final pendamping = (gt['pendamping'] as List? ?? []).whereType<Map>().map((e) => e['nama']).whereType<String>().toList();
      final pembimbing = (gt['pembimbing'] as List? ?? []).whereType<Map>().map((e) => e['nama']).whereType<String>().toList();
      return Padding(
        padding: const EdgeInsets.only(bottom: 12),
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
              const SizedBox(height: 6),
              Text(formatTanggalId(gt['tanggal']?.toString()), style: const TextStyle(fontSize: 11.5, color: KurmaColors.textMuted)),
              if (pendamping.isNotEmpty) ...[
                const SizedBox(height: 8),
                Text('Pendamping: ${pendamping.join(', ')}', style: const TextStyle(fontSize: 12)),
              ],
              if (pembimbing.isNotEmpty) ...[
                const SizedBox(height: 4),
                Text('Pembimbing: ${pembimbing.join(', ')}', style: const TextStyle(fontSize: 12, color: KurmaColors.goldKiswah)),
              ],
            ],
          ),
        ),
      );
    }).toList();
  }

  List<Widget> _buildPiket() {
    if (widget.piketList.isEmpty) {
      return [const LiquidGlassCard(child: Text('Belum ada jadwal piket masjid.'))];
    }
    return widget.piketList.map((pk) {
      final petugas = (pk['petugas'] as List? ?? []).whereType<Map>().toList();
      return Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: LiquidGlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                formatTanggalId(pk['tanggal']?.toString()),
                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15, color: KurmaColors.goldKiswah),
              ),
              const SizedBox(height: 8),
              for (final pt in petugas)
                Container(
                  margin: const EdgeInsets.only(bottom: 6),
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.06),
                    borderRadius: BorderRadius.circular(14),
                  ),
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
                        decoration: BoxDecoration(
                          color: KurmaColors.amberPrimary.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Text((pt['tugas'] ?? 'Umum').toString(), style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah)),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
      );
    }).toList();
  }

  List<Widget> _buildAbsensi() {
    final q = _absenQuery.trim().toLowerCase();
    final filtered = widget.absensiList.where((s) {
      if (q.isEmpty) return true;
      return (s['nama'] ?? '').toString().toLowerCase().contains(q) ||
          (s['rombel'] ?? '').toString().toLowerCase().contains(q) ||
          (s['rayon'] ?? '').toString().toLowerCase().contains(q);
    }).toList();

    return [
      Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: TextField(
          onChanged: (v) => setState(() => _absenQuery = v),
          decoration: const InputDecoration(
            prefixIcon: Icon(Icons.search_rounded, color: KurmaColors.goldKiswah),
            hintText: 'Cari nama siswa atau rombel...',
          ),
        ),
      ),
      if (filtered.isEmpty)
        const LiquidGlassCard(child: Text('Data absensi tidak ditemukan.'))
      else
        for (final s in filtered.take(60))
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
                        Text('Kelas ${s['kelas']} · ${s['rombel']} · ${s['rayon']}', style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                      ],
                    ),
                  ),
                  Row(
                    children: [
                      for (int i = 0; i < 5; i++)
                        Builder(
                          builder: (_) {
                            final checked = (s['absensi'] is List && i < (s['absensi'] as List).length)
                                ? (s['absensi'][i] == true)
                                : false;
                            return Container(
                              margin: const EdgeInsets.only(left: 4),
                              width: 22,
                              height: 22,
                              decoration: BoxDecoration(
                                color: checked ? KurmaColors.amberPrimary : Colors.white.withValues(alpha: 0.08),
                                borderRadius: BorderRadius.circular(7),
                              ),
                              child: Center(
                                child: Text(
                                  'H${i + 1}',
                                  style: TextStyle(fontSize: 8.5, fontWeight: FontWeight.w800, color: checked ? Colors.white : Colors.white54),
                                ),
                              ),
                            );
                          },
                        ),
                    ],
                  ),
                ],
              ),
            ),
          ),
    ];
  }

  List<Widget> _buildKas() {
    final total = widget.sumbanganList.fold<int>(0, (sum, item) => sum + ((item['nominal'] as num?)?.toInt() ?? 0));
    return [
      LiquidGlassCard(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('TOTAL DANA SUMBANGAN', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.4, color: KurmaColors.goldKiswah)),
            const SizedBox(height: 6),
            Text(formatRupiah(total), style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w800)),
          ],
        ),
      ),
      const SizedBox(height: 12),
      for (final item in widget.sumbanganList)
        Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: LiquidGlassCard(
            borderRadius: 20,
            padding: const EdgeInsets.all(14),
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
                Text(
                  '+${formatRupiah(item['nominal'] ?? 0)}',
                  style: const TextStyle(fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah),
                ),
              ],
            ),
          ),
        ),
    ];
  }

  List<Widget> _buildDakwah() {
    if (widget.dakwahList.isEmpty) {
      return [const LiquidGlassCard(child: Text('Belum ada catatan materi dakwah.'))];
    }
    return widget.dakwahList.map((d) {
      return Padding(
        padding: const EdgeInsets.only(bottom: 12),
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
            ],
          ),
        ),
      );
    }).toList();
  }
}
