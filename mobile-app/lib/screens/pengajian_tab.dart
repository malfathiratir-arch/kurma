import 'dart:math';
import 'package:flutter/material.dart';
import '../core/app_theme.dart';
import '../core/kurma_api.dart';
import '../widgets/room_spatial_widget.dart';

class PengajianTab extends StatefulWidget {
  final List<Map<String, dynamic>> pengajianList;
  final Map<String, dynamic>? user;
  final KurmaApi api;
  final Future<void> Function() onRefresh;

  const PengajianTab({
    super.key,
    required this.pengajianList,
    required this.user,
    required this.api,
    required this.onRefresh,
  });

  @override
  State<PengajianTab> createState() => _PengajianTabState();
}

class _PengajianTabState extends State<PengajianTab> {
  String _statusFilter = 'all'; // all, upcoming, ongoing, selesai
  String _search = '';
  int _selectedIdx = 0;
  final _komentarCtrl = TextEditingController();
  bool _sendingComment = false;

  static const _defaultPemateriPool =
      'Ust. Ibrahim, Lc.; Ustzh. Siti Rahma, M.Pd.; Ust. Salim Al-Hafidz; Ust. Farhan Kamil; Ustzh. Aisyah Zahra, S.Ag.; Ust. Ali Hassan, Lc.; Ustzh. Fatimah Az-Zahra; Ust. Mahmuddin, S.Pd.I.; Ustzh. Nadia Munawarah; Ustzh. Khadijah Nabila';
  static const _defaultPendampingPool =
      'Ahmad Fauzan; Rayhan Ramadhan; Bilal Hakim; Fajar Maulana; Nadia Rahmawati; Salma Azzahra; Amina Zahra; Hanifah Putri; Muhammad Al-Fathir; Rizky Pratama; Zaid Al-Harits; Daffa Pratama; Siti Nurhaliza; Khadijah Nabila; Aisyah Humaira; Zahra Salsabila; Yusuf Rahman; Raka Pratama';

  @override
  void dispose() {
    _komentarCtrl.dispose();
    super.dispose();
  }

  List<String> _splitPool(String raw) {
    final normalized = raw.contains(';') || raw.contains('\n') ? raw : raw.replaceAll(',', ';');
    return normalized
        .split(RegExp(r'[;\n]+'))
        .map((e) => e.trim())
        .where((e) => e.isNotEmpty)
        .toList();
  }

  List<Map<String, dynamic>> get _filteredList {
    final q = _search.trim().toLowerCase();
    return widget.pengajianList.where((p) {
      final stOk = _statusFilter == 'all' || (p['status'] ?? '') == _statusFilter;
      if (!stOk) return false;
      if (q.isEmpty) return true;
      final hay = [
        p['tema'],
        p['lokasi'],
        ...(p['daftarKelas'] as List? ?? []),
        for (final r in (p['pembagianRuang'] as List? ?? []).whereType<Map>()) ...[
          r['namaRuang'],
          r['pemateri'],
        ]
      ].join(' ').toLowerCase();
      return hay.contains(q);
    }).toList();
  }

  String _statusLabel(String st) => switch (st) {
        'ongoing' => 'Berlangsung',
        'selesai' => 'Selesai',
        _ => 'Akan Datang',
      };

  Future<void> _sendKomentar(int pengajianId) async {
    final text = _komentarCtrl.text.trim();
    if (text.isEmpty) return;
    setState(() => _sendingComment = true);
    final res = await widget.api.postKomentar(pengajianId, text);
    setState(() => _sendingComment = false);
    if (res.ok) {
      _komentarCtrl.clear();
      await widget.onRefresh();
    } else if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res.error ?? 'Gagal mengirim komentar')),
      );
    }
  }

  void _openCreateOrEditAgenda([Map<String, dynamic>? existing]) {
    final temaCtrl = TextEditingController(text: existing?['tema']?.toString() ?? '');
    final tglCtrl = TextEditingController(
      text: (existing?['tanggal']?.toString() ?? DateTime.now().toIso8601String()).split('T').first,
    );
    final lokasiCtrl = TextEditingController(text: existing?['lokasi']?.toString() ?? 'Aula Utama / Masjid Al-Ikram');
    final kelasCtrl = TextEditingController(
      text: (existing?['daftarKelas'] as List? ?? ['X PPLG 1', 'X PPLG 2']).join(', '),
    );
    final catatanCtrl = TextEditingController(text: existing?['catatan']?.toString() ?? '');
    String status = existing?['status']?.toString() ?? 'upcoming';
    bool saving = false;

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          backgroundColor: const Color(0xFF17110C),
          title: Text(existing == null ? 'Buat Jadwal Pengajian' : 'Edit Agenda Pengajian', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(controller: temaCtrl, decoration: const InputDecoration(labelText: 'Tema Pengajian *')),
                const SizedBox(height: 8),
                TextField(controller: tglCtrl, decoration: const InputDecoration(labelText: 'Tanggal (YYYY-MM-DD) *')),
                const SizedBox(height: 8),
                TextField(controller: lokasiCtrl, decoration: const InputDecoration(labelText: 'Lokasi')),
                const SizedBox(height: 8),
                DropdownButtonFormField<String>(
                  initialValue: status,
                  dropdownColor: const Color(0xFF1A120C),
                  decoration: const InputDecoration(labelText: 'Status'),
                  items: const [
                    DropdownMenuItem(value: 'upcoming', child: Text('Akan Datang')),
                    DropdownMenuItem(value: 'ongoing', child: Text('Berlangsung')),
                    DropdownMenuItem(value: 'selesai', child: Text('Selesai')),
                  ],
                  onChanged: (v) => setDlg(() => status = v ?? 'upcoming'),
                ),
                const SizedBox(height: 8),
                TextField(controller: kelasCtrl, decoration: const InputDecoration(labelText: 'Daftar Kelas (pisah koma)')),
                const SizedBox(height: 8),
                TextField(controller: catatanCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Catatan (opsional)')),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
            FilledButton(
              onPressed: saving
                  ? null
                  : () async {
                      if (temaCtrl.text.trim().isEmpty || tglCtrl.text.trim().isEmpty) return;
                      setDlg(() => saving = true);
                      final daftarKelas = kelasCtrl.text
                          .split(',')
                          .map((e) => e.trim())
                          .where((e) => e.isNotEmpty)
                          .toList();
                      final payload = {
                        'tema': temaCtrl.text.trim(),
                        'tanggal': tglCtrl.text.trim(),
                        'lokasi': lokasiCtrl.text.trim(),
                        'status': status,
                        'daftarKelas': daftarKelas,
                        'jadwal': existing?['jadwal'] ?? [],
                        'panitia': existing?['panitia'] ?? [],
                        'petugas': existing?['petugas'] ?? [],
                        'pendamping': existing?['pendamping'] ?? [],
                        'pembimbing': existing?['pembimbing'] ?? [],
                        'pembagianRuang': existing?['pembagianRuang'] ?? [],
                        'catatan': catatanCtrl.text.trim(),
                      };
                      final res = existing == null
                          ? await widget.api.createPengajian(payload)
                          : await widget.api.updatePengajian(existing['id'] as int, payload);
                      setDlg(() => saving = false);
                      if (ctx.mounted && res.ok) Navigator.pop(ctx);
                      await widget.onRefresh();
                      if (mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(res.ok ? 'Agenda tersimpan!' : (res.error ?? 'Gagal'))),
                        );
                      }
                    },
              child: Text(saving ? '...' : 'Simpan'),
            ),
          ],
        ),
      ),
    );
  }

  void _openRoomEditorModal(Map<String, dynamic> p) {
    final rooms = (p['pembagianRuang'] as List? ?? [])
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    final pemateriPoolCtrl = TextEditingController(text: _defaultPemateriPool);
    final pendampingPoolCtrl = TextEditingController(text: _defaultPendampingPool);
    int perRoom = 4;
    bool saving = false;

    void randomizeAll(StateSetter setModalState) {
      final rand = Random();
      final pems = _splitPool(pemateriPoolCtrl.text)..shuffle(rand);
      final pdps = _splitPool(pendampingPoolCtrl.text);
      if (pems.isEmpty && pdps.isEmpty) return;

      for (int i = 0; i < rooms.length; i++) {
        if (pems.isNotEmpty) rooms[i]['pemateri'] = pems[i % pems.length];
        if (pdps.isNotEmpty) {
          final picked = (<String>[...pdps]..shuffle(rand)).take(perRoom).toList();
          rooms[i]['pendampingList'] = picked;
          rooms[i]['pendamping'] = picked.join(', ');
        }
      }
      setModalState(() {});
    }

    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => DraggableScrollableSheet(
          initialChildSize: 0.88,
          minChildSize: 0.55,
          maxChildSize: 0.95,
          builder: (_, scrollCtrl) => Padding(
            padding: const EdgeInsets.all(10),
            child: LiquidGlassCard(
              borderRadius: 30,
              padding: const EdgeInsets.all(18),
              child: ListView(
                controller: scrollCtrl,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Expanded(
                        child: Text(
                          'Acak & Edit Pembagian Ruangan',
                          style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800),
                        ),
                      ),
                      IconButton(
                        onPressed: () => Navigator.pop(ctx),
                        icon: const Icon(Icons.close_rounded, color: Colors.white70),
                      ),
                    ],
                  ),
                  const Text(
                    'Pisahkan nama dengan titik koma (;) agar gelar seperti , Lc. tetap utuh.',
                    style: TextStyle(fontSize: 11, color: KurmaColors.textMuted),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: pemateriPoolCtrl,
                    maxLines: 3,
                    style: const TextStyle(fontSize: 12),
                    decoration: const InputDecoration(labelText: 'Bank Nama Pemateri (1/Ruang)'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: pendampingPoolCtrl,
                    maxLines: 3,
                    style: const TextStyle(fontSize: 12),
                    decoration: const InputDecoration(labelText: 'Bank Nama Pendamping (3+/Ruang)'),
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<int>(
                          initialValue: perRoom,
                          decoration: const InputDecoration(labelText: 'Pendamping / Ruang'),
                          dropdownColor: const Color(0xFF1A120C),
                          items: const [
                            DropdownMenuItem(value: 3, child: Text('3 Orang')),
                            DropdownMenuItem(value: 4, child: Text('4 Orang')),
                            DropdownMenuItem(value: 5, child: Text('5 Orang')),
                          ],
                          onChanged: (v) {
                            if (v != null) setModalState(() => perRoom = v);
                          },
                        ),
                      ),
                      const SizedBox(width: 10),
                      AmberCapsuleButton(
                        label: 'Acak Semua',
                        icon: Icons.shuffle_rounded,
                        gold: true,
                        onPressed: () => randomizeAll(setModalState),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  for (final rm in rooms) ...[
                    Container(
                      margin: const EdgeInsets.only(bottom: 8),
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.06),
                        borderRadius: BorderRadius.circular(18),
                        border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Ruang ${rm['namaRuang']} (${(rm['kelas'] as List? ?? []).join(', ')})',
                            style: const TextStyle(fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah, fontSize: 12),
                          ),
                          const SizedBox(height: 4),
                          Text('Pemateri: ${rm['pemateri'] ?? '-'}', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
                          const SizedBox(height: 2),
                          Text(
                            'Pendamping: ${extractPendampingTags(rm).join(', ')}',
                            style: const TextStyle(fontSize: 11.5, color: KurmaColors.textMuted),
                          ),
                        ],
                      ),
                    ),
                  ],
                  const SizedBox(height: 12),
                  AmberCapsuleButton(
                    label: saving ? 'Menyimpan...' : 'Simpan Perubahan ke Server',
                    icon: Icons.check_circle_rounded,
                    onPressed: saving
                        ? null
                        : () async {
                            setModalState(() => saving = true);
                            final payload = {
                              'tanggal': p['tanggal'],
                              'tema': p['tema'],
                              'lokasi': p['lokasi'] ?? '',
                              'status': p['status'] ?? 'upcoming',
                              'daftarKelas': p['daftarKelas'] ?? [],
                              'jadwal': p['jadwal'] ?? [],
                              'panitia': p['panitia'] ?? [],
                              'petugas': p['petugas'] ?? [],
                              'pendamping': p['pendamping'] ?? [],
                              'pembimbing': p['pembimbing'] ?? [],
                              'pembagianRuang': rooms,
                              'catatan': p['catatan'] ?? '',
                            };
                            final res = await widget.api.updatePengajian(p['id'] as int, payload);
                            setModalState(() => saving = false);
                            if (ctx.mounted) Navigator.pop(ctx);
                            await widget.onRefresh();
                            if (mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(res.ok ? 'Pembagian ruangan diperbarui!' : (res.error ?? 'Gagal menyimpan'))),
                              );
                            }
                          },
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final role = (widget.user?['role'] ?? '').toString();
    final canEdit = role == 'admin' || role == 'panitia';
    final canComment = role == 'admin' || role == 'panitia' || role == 'ketua_kelas';
    final filtered = _filteredList;

    if (_selectedIdx >= filtered.length) _selectedIdx = 0;

    return RefreshIndicator(
      onRefresh: widget.onRefresh,
      color: KurmaColors.goldKiswah,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(14, 10, 14, 110),
        children: [
          // Filter & Search Header Band (mirrors guest/pengajian.blade.php)
          LiquidGlassCard(
            borderRadius: 24,
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('AGENDA KEGIATAN', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.4, color: KurmaColors.goldKiswah)),
                          Text('Jadwal Pengajian Malam', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                        ],
                      ),
                    ),
                    if (canEdit)
                      AmberCapsuleButton(
                        label: '+ Buat',
                        compact: true,
                        onPressed: () => _openCreateOrEditAgenda(),
                      ),
                  ],
                ),
                const SizedBox(height: 10),
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      for (final st in [('all', 'Semua'), ('upcoming', 'Akan Datang'), ('ongoing', 'Berlangsung'), ('selesai', 'Selesai')])
                        Padding(
                          padding: const EdgeInsets.only(right: 6),
                          child: GestureDetector(
                            onTap: () => setState(() => _statusFilter = st.$1),
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                              decoration: BoxDecoration(
                                color: _statusFilter == st.$1 ? KurmaColors.amberPrimary : Colors.white.withValues(alpha: 0.08),
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(st.$2, style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: _statusFilter == st.$1 ? Colors.white : KurmaColors.textMuted)),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  onChanged: (v) => setState(() => _search = v),
                  decoration: const InputDecoration(
                    prefixIcon: Icon(Icons.search_rounded, color: KurmaColors.goldKiswah),
                    hintText: 'Cari tema / kelas / ruang...',
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),

          if (filtered.isEmpty)
            const LiquidGlassCard(child: Center(child: Text('Tidak ada jadwal pengajian yang cocok dengan filter ini.')))
          else ...[
            // Agenda Picker Rail
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  for (int i = 0; i < filtered.length; i++)
                    Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: GestureDetector(
                        onTap: () => setState(() => _selectedIdx = i),
                        child: LiquidGlassCard(
                          borderRadius: 20,
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                          borderColor: _selectedIdx == i ? KurmaColors.goldKiswah : null,
                          tint: _selectedIdx == i ? KurmaColors.amberPrimary : null,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text((filtered[i]['tema'] ?? 'Pengajian').toString(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                              Text(formatTanggalId(filtered[i]['tanggal']?.toString()), style: const TextStyle(fontSize: 10.5, color: KurmaColors.textMuted)),
                            ],
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 12),

            Builder(
              builder: (_) {
                final p = filtered[_selectedIdx];
                final rooms = (p['pembagianRuang'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
                final jadwal = (p['jadwal'] as List? ?? []).whereType<Map>().toList();
                final pembimbing = (p['pembimbing'] as List? ?? []).whereType<Map>().toList();
                final pendamping = (p['pendamping'] as List? ?? []).whereType<Map>().toList();
                final panitia = (p['panitia'] as List? ?? []).whereType<Map>().toList();
                final petugas = (p['petugas'] as List? ?? []).whereType<Map>().toList();
                final daftarKelas = (p['daftarKelas'] as List? ?? []).map((e) => e.toString()).toList();
                final komentar = (p['komentar'] as List? ?? []).whereType<Map>().toList();

                return Column(
                  children: [
                    // Makkah Night Detail Banner (mirrors pengajian.blade.php)
                    ClipRRect(
                      borderRadius: BorderRadius.circular(26),
                      child: Stack(
                        children: [
                          Positioned.fill(child: Image.asset('assets/images/makkah-night.jpg', fit: BoxFit.cover)),
                          Positioned.fill(child: Container(color: const Color(0xFF0E0804).withValues(alpha: 0.82))),
                          Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Wrap(
                                  spacing: 8,
                                  runSpacing: 8,
                                  alignment: WrapAlignment.spaceBetween,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                      decoration: BoxDecoration(
                                        color: KurmaColors.amberPrimary.withValues(alpha: 0.25),
                                        borderRadius: BorderRadius.circular(999),
                                        border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.45)),
                                      ),
                                      child: Text(_statusLabel((p['status'] ?? '').toString()).toUpperCase(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                                    ),
                                    if (canEdit)
                                      Wrap(
                                        spacing: 6,
                                        children: [
                                          AmberCapsuleButton(
                                            label: 'Acak Ruang',
                                            icon: Icons.shuffle_rounded,
                                            compact: true,
                                            gold: true,
                                            onPressed: () => _openRoomEditorModal(p),
                                          ),
                                          AmberCapsuleButton(
                                            label: 'Edit',
                                            icon: Icons.edit_rounded,
                                            compact: true,
                                            onPressed: () => _openCreateOrEditAgenda(p),
                                          ),
                                        ],
                                      ),
                                  ],
                                ),
                                const SizedBox(height: 10),
                                Text((p['tema'] ?? '').toString(), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Colors.white)),
                                const SizedBox(height: 4),
                                Text('${formatTanggalId(p['tanggal']?.toString())} · ${p['lokasi'] ?? 'Aula Utama'}', style: const TextStyle(fontSize: 12, color: KurmaColors.goldKiswah)),
                                if ((p['catatan'] ?? '').toString().isNotEmpty) ...[
                                  const SizedBox(height: 10),
                                  Container(
                                    width: double.infinity,
                                    padding: const EdgeInsets.all(10),
                                    decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.08), borderRadius: BorderRadius.circular(14)),
                                    child: Text('Catatan: ${p['catatan']}', style: const TextStyle(fontSize: 11.5, color: Colors.white)),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),

                    if (rooms.isNotEmpty) ...[
                      RoomSpatialWidget(rooms: rooms, searchQuery: _search),
                      const SizedBox(height: 12),
                    ],

                    if (jadwal.isNotEmpty) ...[
                      LiquidGlassCard(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('RUNDOWN ACARA', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.3, color: KurmaColors.goldKiswah)),
                            const SizedBox(height: 8),
                            for (final j in jadwal)
                              Padding(
                                padding: const EdgeInsets.only(bottom: 8),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                      decoration: BoxDecoration(color: KurmaColors.amberPrimary, borderRadius: BorderRadius.circular(8)),
                                      child: Text((j['waktu'] ?? '-').toString(), style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800)),
                                    ),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text((j['kegiatan'] ?? '').toString(), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                                          if ((j['keterangan'] ?? '').toString().isNotEmpty)
                                            Text(j['keterangan'].toString(), style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 12),
                    ],

                    // Pembimbing, Pendamping, Panitia, Petugas & Kelas (exact web parity)
                    if (pembimbing.isNotEmpty || pendamping.isNotEmpty || panitia.isNotEmpty || petugas.isNotEmpty || daftarKelas.isNotEmpty) ...[
                      LiquidGlassCard(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (pembimbing.isNotEmpty) ...[
                              const Text('PEMATERI / PEMBIMBING', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                              const SizedBox(height: 4),
                              for (final pb in pembimbing) Text('• ${pb['nama'] ?? ''}', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
                              const SizedBox(height: 10),
                            ],
                            if (pendamping.isNotEmpty) ...[
                              const Text('PENDAMPING', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                              const SizedBox(height: 4),
                              for (final pd in pendamping) Text('• ${pd['nama'] ?? ''}', style: const TextStyle(fontSize: 12.5)),
                              const SizedBox(height: 10),
                            ],
                            if (panitia.isNotEmpty || petugas.isNotEmpty) ...[
                              const Text('PANITIA & PETUGAS TEKNIS', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                              const SizedBox(height: 4),
                              for (final pn in panitia) Text('${pn['nama']} — ${pn['jabatan'] ?? ''}', style: const TextStyle(fontSize: 12)),
                              for (final pt in petugas) Text('${pt['nama']} — ${pt['tugas'] ?? ''}', style: const TextStyle(fontSize: 12, color: KurmaColors.goldKiswah)),
                              const SizedBox(height: 10),
                            ],
                            if (daftarKelas.isNotEmpty) ...[
                              const Text('DAFTAR KELAS PESERTA', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                              const SizedBox(height: 6),
                              Wrap(
                                spacing: 6,
                                runSpacing: 6,
                                children: daftarKelas
                                    .map((k) => Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                          decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.08), borderRadius: BorderRadius.circular(10)),
                                          child: Text(k, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
                                        ))
                                    .toList(),
                              ),
                            ],
                          ],
                        ),
                      ),
                      const SizedBox(height: 12),
                    ],

                    // Diskusi & Komentar
                    LiquidGlassCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Catatan & Diskusi (${komentar.length})', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
                          const SizedBox(height: 10),
                          if (komentar.isEmpty)
                            const Text('Belum ada komentar pada agenda ini.', style: TextStyle(fontSize: 12, color: KurmaColors.textMuted)),
                          for (final k in komentar)
                            Container(
                              width: double.infinity,
                              margin: const EdgeInsets.only(bottom: 8),
                              padding: const EdgeInsets.all(10),
                              decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.06), borderRadius: BorderRadius.circular(16)),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          '${k['nama'] ?? 'User'}${k['kelas'] != null && k['kelas'].toString().isNotEmpty ? ' · ${k['kelas']}' : ''}',
                                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah),
                                        ),
                                        const SizedBox(height: 2),
                                        Text((k['isi'] ?? '').toString(), style: const TextStyle(fontSize: 12.5)),
                                      ],
                                    ),
                                  ),
                                  if (canEdit)
                                    IconButton(
                                      onPressed: () async {
                                        await widget.api.deleteKomentar(p['id'] as int, k['id'] as int);
                                        await widget.onRefresh();
                                      },
                                      icon: const Icon(Icons.delete_outline_rounded, size: 16, color: Colors.redAccent),
                                    ),
                                ],
                              ),
                            ),
                          if (canComment) ...[
                            const SizedBox(height: 8),
                            Row(
                              children: [
                                Expanded(
                                  child: TextField(
                                    controller: _komentarCtrl,
                                    style: const TextStyle(fontSize: 12.5),
                                    decoration: const InputDecoration(hintText: 'Tulis komentar...'),
                                  ),
                                ),
                                const SizedBox(width: 8),
                                AmberCapsuleButton(
                                  label: _sendingComment ? '...' : 'Kirim',
                                  compact: true,
                                  onPressed: _sendingComment ? null : () => _sendKomentar(p['id'] as int),
                                ),
                              ],
                            ),
                          ],
                        ],
                      ),
                    ),
                  ],
                );
              },
            ),
          ],
        ],
      ),
    );
  }
}
