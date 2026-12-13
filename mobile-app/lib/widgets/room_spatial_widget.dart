import 'dart:math' as math;
import 'package:flutter/material.dart';
import '../core/app_theme.dart';

List<String> extractPendampingTags(Map<String, dynamic> room) {
  final list = room['pendampingList'];
  if (list is List && list.isNotEmpty) {
    return list.map((e) => e.toString().trim()).where((e) => e.isNotEmpty).toList();
  }
  final raw = (room['pendamping'] ?? '').toString().trim();
  if (raw.isEmpty) return [];
  return raw.split(RegExp(r'[,;\n]+')).map((e) => e.trim()).where((e) => e.isNotEmpty).toList();
}

String detectRoomFloor(Map<String, dynamic> room) {
  final manual = (room['lantai'] ?? '').toString().trim();
  if (manual.isNotEmpty) return manual;
  final name = (room['namaRuang'] ?? '').toString().trim();
  if (name.startsWith('4')) return 'Lantai 4';
  if (name.startsWith('3')) return 'Lantai 3';
  if (name.startsWith('2')) return 'Lantai 2';
  if (name.startsWith('1')) return 'Lantai 1';
  return 'Aula / Lainnya';
}

class RoomSpatialWidget extends StatefulWidget {
  final List<Map<String, dynamic>> rooms;
  final String searchQuery;

  const RoomSpatialWidget({
    super.key,
    required this.rooms,
    this.searchQuery = '',
  });

  @override
  State<RoomSpatialWidget> createState() => _RoomSpatialWidgetState();
}

class _RoomSpatialWidgetState extends State<RoomSpatialWidget> {
  String _mode = '2d'; // 2d, 3d, list
  String _floorFilter = 'Semua';
  double _yaw = -12;
  double _pitch = 30;
  bool _exploded = true;

  bool _matches(Map<String, dynamic> r) {
    final q = widget.searchQuery.trim().toLowerCase();
    if (q.isEmpty) return false;
    final ruang = (r['namaRuang'] ?? '').toString().toLowerCase();
    final pemateri = (r['pemateri'] ?? '').toString().toLowerCase();
    final kelas = (r['kelas'] as List? ?? []).join(' ').toLowerCase();
    final pendamping = extractPendampingTags(r).join(' ').toLowerCase();
    return ruang.contains(q) || pemateri.contains(q) || kelas.contains(q) || pendamping.contains(q);
  }

  List<String> get _floors {
    final set = <String>{};
    for (final r in widget.rooms) {
      set.add(detectRoomFloor(r));
    }
    final list = set.toList()..sort();
    return list;
  }

  List<Map<String, dynamic>> get _filtered {
    if (_floorFilter == 'Semua') return widget.rooms;
    return widget.rooms.where((r) => detectRoomFloor(r) == _floorFilter).toList();
  }

  Map<String, List<Map<String, dynamic>>> get _grouped {
    final map = <String, List<Map<String, dynamic>>>{};
    for (final r in _filtered) {
      final f = detectRoomFloor(r);
      map.putIfAbsent(f, () => []).add(r);
    }
    final sortedKeys = map.keys.toList()..sort();
    return {for (final k in sortedKeys) k: map[k]!};
  }

  void _openRoomInspector(Map<String, dynamic> room) {
    final pendamping = extractPendampingTags(room);
    final kelas = (room['kelas'] as List? ?? []).map((e) => e.toString()).toList();
    final pemateri = (room['pemateri'] ?? '').toString();

    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (ctx) => Padding(
        padding: const EdgeInsets.all(14),
        child: LiquidGlassCard(
          borderRadius: 30,
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                        decoration: BoxDecoration(
                          color: KurmaColors.amberPrimary,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Text(
                          'Ruang ${room['namaRuang'] ?? '-'}',
                          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        detectRoomFloor(room),
                        style: const TextStyle(color: KurmaColors.goldKiswah, fontSize: 12, fontWeight: FontWeight.w600),
                      ),
                    ],
                  ),
                  IconButton(
                    onPressed: () => Navigator.pop(ctx),
                    icon: const Icon(Icons.close_rounded, color: Colors.white70),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              const Text('KELAS PESERTA', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, letterSpacing: 1.3, color: KurmaColors.textMuted)),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: kelas.map((c) => _pillChip(c, highlight: true)).toList(),
              ),
              const SizedBox(height: 16),
              const Text('PEMATERI KAJIAN (1 USTADZ/USTADZAH)', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, letterSpacing: 1.3, color: KurmaColors.goldKiswah)),
              const SizedBox(height: 6),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: KurmaColors.amberPrimary.withValues(alpha: 0.16),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: KurmaColors.amberBright.withValues(alpha: 0.35)),
                ),
                child: Text(
                  pemateri.isNotEmpty ? pemateri : 'Belum ditentukan',
                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: Colors.white),
                ),
              ),
              const SizedBox(height: 16),
              Text(
                'PENDAMPING RUANGAN (${pendamping.length} ORANG)',
                style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, letterSpacing: 1.3, color: KurmaColors.textMuted),
              ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: pendamping.isEmpty
                    ? [const Text('-', style: TextStyle(color: Colors.white54))]
                    : pendamping.map((p) => _pillChip(p)).toList(),
              ),
              const SizedBox(height: 10),
            ],
          ),
        ),
      ),
    );
  }

  Widget _pillChip(String text, {bool highlight = false}) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: highlight
            ? Colors.white.withValues(alpha: 0.14)
            : Colors.white.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(
          color: highlight
              ? KurmaColors.goldKiswah.withValues(alpha: 0.4)
              : Colors.white.withValues(alpha: 0.14),
        ),
      ),
      child: Text(
        text,
        style: TextStyle(
          fontSize: 11.5,
          fontWeight: highlight ? FontWeight.w700 : FontWeight.w500,
          color: Colors.white,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (widget.rooms.isEmpty) {
      return const LiquidGlassCard(
        child: Center(
          child: Text('Pembagian ruangan belum diatur.', style: TextStyle(color: KurmaColors.textMuted)),
        ),
      );
    }

    final grouped = _grouped;
    final floorsDesc = grouped.keys.toList().reversed.toList();

    return LiquidGlassCard(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header + Mode Switcher
          Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: const BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: LinearGradient(colors: [Color(0xFFF59E0B), KurmaColors.amberPrimary]),
                ),
                child: const Icon(Icons.apartment_rounded, size: 20, color: Colors.white),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'DENAH RUANG & PEMATERI',
                      style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1.4, color: KurmaColors.goldKiswah),
                    ),
                    Text(
                      '${widget.rooms.length} Ruang Aktif',
                      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),

          // Segmented 2D / 3D / Tabel Track
          Container(
            padding: const EdgeInsets.all(4),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.06),
              borderRadius: BorderRadius.circular(999),
              border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
            ),
            child: Row(
              children: [
                _modeBtn('2d', '2D Denah', Icons.grid_view_rounded),
                _modeBtn('3d', '3D Gedung', Icons.view_in_ar_rounded),
                _modeBtn('list', 'Daftar', Icons.format_list_bulleted_rounded),
              ],
            ),
          ),
          const SizedBox(height: 10),

          // Floor Chips
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: ['Semua', ..._floors].map((fl) {
                final active = _floorFilter == fl;
                return Padding(
                  padding: const EdgeInsets.only(right: 6),
                  child: GestureDetector(
                    onTap: () => setState(() => _floorFilter = fl),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                      decoration: BoxDecoration(
                        color: active ? KurmaColors.amberPrimary : Colors.white.withValues(alpha: 0.07),
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(
                          color: active ? KurmaColors.goldKiswah : Colors.white.withValues(alpha: 0.14),
                        ),
                      ),
                      child: Text(
                        fl == 'Semua' ? 'Semua Lantai' : fl,
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w600,
                          color: active ? Colors.white : KurmaColors.textMuted,
                        ),
                      ),
                    ),
                  ),
                );
              }).toList(),
            ),
          ),
          const SizedBox(height: 14),

          if (_mode == '2d') ...[
            for (final entry in grouped.entries) ...[
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: KurmaColors.amberPrimary,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(entry.key, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800)),
                  ),
                  const SizedBox(width: 8),
                  Expanded(child: Container(height: 1, color: Colors.white.withValues(alpha: 0.1))),
                  const SizedBox(width: 8),
                  Text('${entry.value.length} Ruang', style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted)),
                ],
              ),
              const SizedBox(height: 10),
              GridView.builder(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: entry.value.length,
                gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                  crossAxisCount: 2,
                  mainAxisSpacing: 10,
                  crossAxisSpacing: 10,
                  childAspectRatio: 0.84,
                ),
                itemBuilder: (ctx, idx) {
                  final rm = entry.value[idx];
                  return _buildRoomTile(rm);
                },
              ),
              const SizedBox(height: 16),
            ],
          ] else if (_mode == '3d') ...[
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFF0A0604),
                borderRadius: BorderRadius.circular(24),
                border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.25)),
              ),
              child: Column(
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text(
                        'Geser layar untuk putar 3D',
                        style: TextStyle(fontSize: 11, color: KurmaColors.goldKiswah, fontWeight: FontWeight.w600),
                      ),
                      Row(
                        children: [
                          GestureDetector(
                            onTap: () => setState(() {
                              _yaw = -12;
                              _pitch = 30;
                              _exploded = true;
                            }),
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                              decoration: BoxDecoration(
                                color: Colors.white.withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: const Text('Reset', style: TextStyle(fontSize: 10.5)),
                            ),
                          ),
                          const SizedBox(width: 6),
                          GestureDetector(
                            onTap: () => setState(() => _exploded = !_exploded),
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                              decoration: BoxDecoration(
                                color: _exploded ? KurmaColors.amberPrimary : Colors.white.withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(_exploded ? 'Renggang' : 'Rapat', style: const TextStyle(fontSize: 10.5)),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  GestureDetector(
                    onPanUpdate: (d) {
                      setState(() {
                        _yaw = (_yaw + d.delta.dx * 0.35).clamp(-35.0, 35.0);
                        _pitch = (_pitch - d.delta.dy * 0.25).clamp(12.0, 52.0);
                      });
                    },
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(20),
                      child: Container(
                        width: double.infinity,
                        padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 12),
                        color: const Color(0xFF100A07),
                        child: Transform(
                          alignment: Alignment.center,
                          transform: Matrix4.identity()
                            ..setEntry(3, 2, 0.0012)
                            ..rotateX(_pitch * math.pi / 180)
                            ..rotateZ(_yaw * math.pi / 180),
                          child: Column(
                            children: [
                              for (final floor in floorsDesc) ...[
                                Container(
                                  width: double.infinity,
                                  margin: EdgeInsets.only(bottom: _exploded ? 14 : 6),
                                  padding: const EdgeInsets.all(10),
                                  decoration: BoxDecoration(
                                    borderRadius: BorderRadius.circular(18),
                                    color: Colors.white.withValues(alpha: 0.08),
                                    border: Border.all(color: KurmaColors.goldKiswah.withValues(alpha: 0.38)),
                                    boxShadow: [
                                      BoxShadow(
                                        color: Colors.black.withValues(alpha: 0.6),
                                        blurRadius: 12,
                                        offset: const Offset(0, 8),
                                      ),
                                    ],
                                  ),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        floor.toUpperCase(),
                                        style: const TextStyle(
                                          fontSize: 10,
                                          fontWeight: FontWeight.w800,
                                          color: KurmaColors.goldKiswah,
                                        ),
                                      ),
                                      const SizedBox(height: 6),
                                      Wrap(
                                        spacing: 6,
                                        runSpacing: 6,
                                        children: grouped[floor]!.map((rm) {
                                          final hit = _matches(rm);
                                          return GestureDetector(
                                            onTap: () => _openRoomInspector(rm),
                                            child: Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                              decoration: BoxDecoration(
                                                color: hit
                                                    ? KurmaColors.amberPrimary
                                                    : Colors.white.withValues(alpha: 0.11),
                                                borderRadius: BorderRadius.circular(12),
                                                border: Border.all(
                                                  color: hit
                                                      ? KurmaColors.goldKiswah
                                                      : Colors.white.withValues(alpha: 0.18),
                                                ),
                                              ),
                                              child: Column(
                                                crossAxisAlignment: CrossAxisAlignment.start,
                                                children: [
                                                  Text(
                                                    'R. ${rm['namaRuang']}',
                                                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800),
                                                  ),
                                                  Text(
                                                    (rm['kelas'] as List? ?? []).join(', '),
                                                    style: const TextStyle(fontSize: 9.5, color: KurmaColors.textMuted),
                                                  ),
                                                ],
                                              ),
                                            ),
                                          );
                                        }).toList(),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ] else ...[
            Column(
              children: _filtered.map((rm) {
                final pendamping = extractPendampingTags(rm);
                return Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: InkWell(
                    onTap: () => _openRoomInspector(rm),
                    borderRadius: BorderRadius.circular(20),
                    child: Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.06),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'Ruang ${rm['namaRuang']} · ${detectRoomFloor(rm)}',
                                style: const TextStyle(fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah, fontSize: 12),
                              ),
                              Text(
                                '${pendamping.length} Pendamping',
                                style: const TextStyle(fontSize: 11, color: KurmaColors.textMuted),
                              ),
                            ],
                          ),
                          const SizedBox(height: 6),
                          Text(
                            (rm['kelas'] as List? ?? []).join(', '),
                            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            'Pemateri: ${rm['pemateri'] ?? '-'}',
                            style: const TextStyle(fontSize: 12, color: KurmaColors.amberBright),
                          ),
                          if (pendamping.isNotEmpty) ...[
                            const SizedBox(height: 4),
                            Text(
                              pendamping.join(', '),
                              style: const TextStyle(fontSize: 11.5, color: KurmaColors.textMuted),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                );
              }).toList(),
            ),
          ],
        ],
      ),
    );
  }

  Widget _modeBtn(String key, String label, IconData icon) {
    final active = _mode == key;
    return Expanded(
      child: GestureDetector(
        onTap: () => setState(() => _mode = key),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 8),
          decoration: BoxDecoration(
            color: active ? KurmaColors.amberPrimary : Colors.transparent,
            borderRadius: BorderRadius.circular(999),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 14, color: active ? Colors.white : KurmaColors.textMuted),
              const SizedBox(width: 5),
              Text(
                label,
                style: TextStyle(
                  fontSize: 11.5,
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

  Widget _buildRoomTile(Map<String, dynamic> rm) {
    final hit = _matches(rm);
    final pendamping = extractPendampingTags(rm);
    final kelas = (rm['kelas'] as List? ?? []).map((e) => e.toString()).toList();
    final pemateri = (rm['pemateri'] ?? '').toString();

    return InkWell(
      onTap: () => _openRoomInspector(rm),
      borderRadius: BorderRadius.circular(22),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(22),
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: hit
                ? [
                    KurmaColors.amberPrimary.withValues(alpha: 0.45),
                    const Color(0xFF1A100A).withValues(alpha: 0.8),
                  ]
                : [
                    Colors.white.withValues(alpha: 0.10),
                    Colors.white.withValues(alpha: 0.03),
                  ],
          ),
          border: Border.all(
            color: hit ? KurmaColors.goldKiswah : Colors.white.withValues(alpha: 0.16),
            width: hit ? 1.5 : 1,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                  decoration: BoxDecoration(
                    color: hit ? KurmaColors.goldKiswah : KurmaColors.amberPrimary,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    'R. ${rm['namaRuang'] ?? '-'}',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: hit ? Colors.black : Colors.white,
                    ),
                  ),
                ),
                const Icon(Icons.open_in_new_rounded, size: 13, color: Colors.white54),
              ],
            ),
            Wrap(
              spacing: 4,
              runSpacing: 4,
              children: kelas
                  .take(3)
                  .map(
                    (c) => Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(c, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700)),
                    ),
                  )
                  .toList(),
            ),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: KurmaColors.amberPrimary.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: KurmaColors.amberBright.withValues(alpha: 0.28)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('PEMATERI', style: TextStyle(fontSize: 8.5, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
                  Text(
                    pemateri.isNotEmpty ? pemateri : '-',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, height: 1.2),
                  ),
                ],
              ),
            ),
            Text(
              pendamping.isEmpty ? 'Pendamping: -' : '${pendamping.length} Pdp: ${pendamping.take(2).join(', ')}${pendamping.length > 2 ? '...' : ''}',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 10, color: KurmaColors.textMuted),
            ),
          ],
        ),
      ),
    );
  }
}
