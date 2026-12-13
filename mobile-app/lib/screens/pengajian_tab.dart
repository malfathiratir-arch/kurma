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
  int _selectedIdx = 0;
  final _komentarCtrl = TextEditingController();
  bool _sendingComment = false;

  static const _defaultPemateriPool =
      'Ust. Ibrahim, Lc.; Ustzh. Siti Rahma, M.Pd.; Ust. Salim Al-Hafidz; Ust. Farhan Kamil; Ustzh. Aisyah Zahra, S.Ag.; Ust. Ali Hassan, Lc.; Ustzh. Fatimah Az-Zahra; Ust. Mahmuddin, S.Pd.I.; Ustzh. Nadia Munawarah; Ustzh. Khadijah Nabila';
  static const _defaultPendampingPool =
      'Ahmad Fauzan; Rayhan Ramadhan; Bilal Hakim; Fajar Maulana; Nadia Rahmawati; Salma Azzahra; Amina Zahra; Hanifah Putri; Muhammad Al-Fathir; Rizky Pratama; Zaid Al-Harits; Daffa Pratama; Siti Nurhaliza; Khadijah Nabila; Aisyah Humaira; Zahra Salsabila; Yusuf Rahman; Raka Pratama';

  List<String> _splitPool(String raw) {
    final normalized = raw.contains(';') || raw.contains('\n') ? raw : raw.replaceAll(',', ';');
    return normalized
        .split(RegExp(r'[;\n]+'))
        .map((e) => e.trim())
        .where((e) => e.isNotEmpty)
        .toList();
  }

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
        if (pems.isNotEmpty) {
          rooms[i]['pemateri'] = pems[i % pems.length];
        }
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
                          'Acak Pemateri & Pendamping',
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
                                SnackBar(
                                  content: Text(res.ok ? 'Pembagian ruangan berhasil diperbarui!' : (res.error ?? 'Gagal menyimpan')),
                                ),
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
    final list = widget.pengajianList;
    if (list.isEmpty) {
      return RefreshIndicator(
        onRefresh: widget.onRefresh,
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: const [
            LiquidGlassCard(
              child: Center(child: Text('Belum ada jadwal pengajian tersedia.')),
            ),
          ],
        ),
      );
    }

    if (_selectedIdx >= list.length) _selectedIdx = 0;
    final p = list[_selectedIdx];
    final role = (widget.user?['role'] ?? '').toString();
    final canEdit = role == 'admin' || role == 'panitia';
    final canComment = role == 'admin' || role == 'panitia' || role == 'ketua_kelas';

    final rooms = (p['pembagianRuang'] as List? ?? [])
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    final jadwal = (p['jadwal'] as List? ?? []).whereType<Map>().toList();
    final komentar = (p['komentar'] as List? ?? []).whereType<Map>().toList();

    return RefreshIndicator(
      onRefresh: widget.onRefresh,
      color: KurmaColors.goldKiswah,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(14, 10, 14, 110),
        children: [
          // Agenda Picker Strip
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                for (int i = 0; i < list.length; i++)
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
                            Text(
                              (list[i]['tema'] ?? 'Pengajian').toString(),
                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
                            ),
                            Text(
                              formatTanggalId(list[i]['tanggal']?.toString()),
                              style: const TextStyle(fontSize: 10.5, color: KurmaColors.textMuted),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 12),

          // Agenda Detail Banner
          LiquidGlassCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: KurmaColors.amberPrimary.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.4)),
                      ),
                      child: Text(
                        (p['status'] ?? 'upcoming').toString().toUpperCase(),
                        style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah),
                      ),
                    ),
                    const Spacer(),
                    if (canEdit)
                      AmberCapsuleButton(
                        label: 'Acak & Edit Ruang',
                        icon: Icons.shuffle_rounded,
                        compact: true,
                        gold: true,
                        onPressed: () => _openRoomEditorModal(p),
                      ),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  (p['tema'] ?? '').toString(),
                  style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 4),
                Text(
                  '${formatTanggalId(p['tanggal']?.toString())} · ${p['lokasi'] ?? 'Aula Utama'}',
                  style: const TextStyle(fontSize: 12, color: KurmaColors.textMuted),
                ),
                if ((p['catatan'] ?? '').toString().isNotEmpty) ...[
                  const SizedBox(height: 10),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: KurmaColors.amberPrimary.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Text(p['catatan'].toString(), style: const TextStyle(fontSize: 12, color: KurmaColors.goldKiswah)),
                  ),
                ],
                if (jadwal.isNotEmpty) ...[
                  const SizedBox(height: 14),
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
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.08),
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Text(
                              (j['waktu'] ?? '-').toString(),
                              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text((j['kegiatan'] ?? '').toString(), style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                                if ((j['keterangan'] ?? '').toString().isNotEmpty)
                                  Text(j['keterangan'].toString(), style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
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
          const SizedBox(height: 14),

          // Rooms
          if (rooms.isNotEmpty) ...[
            RoomSpatialWidget(rooms: rooms),
            const SizedBox(height: 14),
          ],

          // Diskusi / Komentar
          LiquidGlassCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Catatan & Diskusi (${komentar.length})',
                  style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                ),
                const SizedBox(height: 10),
                if (komentar.isEmpty)
                  const Text('Belum ada komentar pada agenda ini.', style: TextStyle(fontSize: 12, color: KurmaColors.textMuted)),
                for (final k in komentar) ...[
                  Container(
                    width: double.infinity,
                    margin: const EdgeInsets.only(bottom: 8),
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.06),
                      borderRadius: BorderRadius.circular(16),
                    ),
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
                ],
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
      ),
    );
  }
}
