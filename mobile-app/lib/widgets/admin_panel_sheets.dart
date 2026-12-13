import 'package:flutter/material.dart';
import '../core/app_theme.dart';
import '../core/kurma_api.dart';

class AdminPanelModals {
  static Future<void> openPenggunaModal(
    BuildContext context,
    KurmaApi api,
    String currentRole,
  ) async {
    await showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (_) => _UsersManagerSheet(api: api, canManageAdmins: currentRole == 'admin'),
    );
  }

  static Future<void> openPengaturanModal(
    BuildContext context,
    KurmaApi api,
    Map<String, dynamic> dashboard,
    Future<void> Function() onRefresh,
  ) async {
    await showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (_) => _SettingsSheet(api: api, dashboard: dashboard, onRefresh: onRefresh),
    );
  }

  static Future<void> openPengurusModal(
    BuildContext context,
    KurmaApi api,
    List<Map<String, dynamic>> pengurusList,
    Future<void> Function() onRefresh,
  ) async {
    await showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (_) => _PengurusManagerSheet(api: api, initialList: pengurusList, onRefresh: onRefresh),
    );
  }

  static Future<void> openAbsensiManager(
    BuildContext context,
    KurmaApi api,
    List<Map<String, dynamic>> absensiList,
    List<String> tanggalList,
    Future<void> Function() onRefresh,
  ) async {
    await showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (_) => _AbsensiManagerSheet(
        api: api,
        initialList: absensiList,
        initialTanggal: tanggalList,
        onRefresh: onRefresh,
      ),
    );
  }

  static Future<void> openKasDakwahTerpalPiket(
    BuildContext context,
    KurmaApi api,
    List<Map<String, dynamic>> sumbanganList,
    List<Map<String, dynamic>> dakwahList,
    List<Map<String, dynamic>> terpalList,
    List<Map<String, dynamic>> piketList,
    Future<void> Function() onRefresh,
  ) async {
    await showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (_) => _OperationalCrudSheet(
        api: api,
        sumbangan: sumbanganList,
        dakwah: dakwahList,
        terpal: terpalList,
        piket: piketList,
        onRefresh: onRefresh,
      ),
    );
  }
}

class _UsersManagerSheet extends StatefulWidget {
  final KurmaApi api;
  final bool canManageAdmins;

  const _UsersManagerSheet({required this.api, required this.canManageAdmins});

  @override
  State<_UsersManagerSheet> createState() => _UsersManagerSheetState();
}

class _UsersManagerSheetState extends State<_UsersManagerSheet> {
  List<Map<String, dynamic>> _users = [];
  bool _loading = true;
  String _search = '';

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    final res = await widget.api.listUsers();
    if (!mounted) return;
    setState(() {
      _loading = false;
      if (res.ok && res.data is List) {
        _users = (res.data as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
      }
    });
  }

  Future<void> _openUserForm([Map<String, dynamic>? existing]) async {
    final namaCtrl = TextEditingController(text: existing?['nama']?.toString() ?? '');
    final kelasCtrl = TextEditingController(text: existing?['kelas']?.toString() ?? '');
    final userCtrl = TextEditingController(text: existing?['username']?.toString() ?? '');
    final passCtrl = TextEditingController();
    String role = existing?['role']?.toString() ?? 'ketua_kelas';
    bool busy = false;

    await showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          backgroundColor: const Color(0xFF17110C),
          title: Text(existing == null ? 'Tambah Akun' : 'Edit Akun', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(controller: namaCtrl, decoration: const InputDecoration(labelText: 'Nama Lengkap *')),
                const SizedBox(height: 8),
                TextField(controller: kelasCtrl, decoration: const InputDecoration(labelText: 'Kelas (opsional)')),
                const SizedBox(height: 8),
                TextField(
                  controller: userCtrl,
                  autocorrect: false,
                  textCapitalization: TextCapitalization.none,
                  decoration: const InputDecoration(labelText: 'Username *'),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: passCtrl,
                  obscureText: true,
                  decoration: InputDecoration(labelText: existing == null ? 'Password (min 6)' : 'Password baru (kosong = tetap)'),
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: role,
                  dropdownColor: const Color(0xFF1A120C),
                  decoration: const InputDecoration(labelText: 'Role'),
                  items: [
                    const DropdownMenuItem(value: 'ketua_kelas', child: Text('Ketua Kelas')),
                    if (widget.canManageAdmins) const DropdownMenuItem(value: 'panitia', child: Text('Panitia')),
                    if (widget.canManageAdmins) const DropdownMenuItem(value: 'admin', child: Text('Super Admin')),
                  ],
                  onChanged: (v) {
                    if (v != null) setDlg(() => role = v);
                  },
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
            FilledButton(
              onPressed: busy
                  ? null
                  : () async {
                      setDlg(() => busy = true);
                      final payload = <String, dynamic>{
                        'nama': namaCtrl.text.trim(),
                        'kelas': kelasCtrl.text.trim(),
                        'username': userCtrl.text.trim(),
                        'role': role,
                        if (passCtrl.text.trim().isNotEmpty) 'password': passCtrl.text.trim(),
                      };
                      final res = existing == null
                          ? await widget.api.createUser(payload)
                          : await widget.api.updateUser(existing['id'] as int, payload);
                      setDlg(() => busy = false);
                      if (ctx.mounted && res.ok) Navigator.pop(ctx);
                      if (mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(res.ok ? 'Data user tersimpan' : (res.error ?? 'Gagal menyimpan user'))),
                        );
                      }
                      if (res.ok) await _load();
                    },
              child: Text(busy ? '...' : 'Simpan'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final filtered = _users.where((u) {
      final q = _search.trim().toLowerCase();
      if (q.isEmpty) return true;
      return (u['nama'] ?? '').toString().toLowerCase().contains(q) ||
          (u['username'] ?? '').toString().toLowerCase().contains(q);
    }).toList();

    return DraggableScrollableSheet(
      initialChildSize: 0.85,
      minChildSize: 0.5,
      maxChildSize: 0.95,
      builder: (_, ctrl) => Padding(
        padding: const EdgeInsets.all(10),
        child: LiquidGlassCard(
          borderRadius: 28,
          padding: const EdgeInsets.all(16),
          child: Column(
            children: [
              Row(
                children: [
                  const Expanded(
                    child: Text('Kelola Pengguna (/admin/users)', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  ),
                  AmberCapsuleButton(
                    label: '+ Akun',
                    compact: true,
                    onPressed: () => _openUserForm(),
                  ),
                  const SizedBox(width: 4),
                  IconButton(onPressed: () => Navigator.pop(context), icon: const Icon(Icons.close_rounded)),
                ],
              ),
              TextField(
                onChanged: (v) => setState(() => _search = v),
                decoration: const InputDecoration(prefixIcon: Icon(Icons.search_rounded), hintText: 'Cari nama atau username...'),
              ),
              const SizedBox(height: 10),
              Expanded(
                child: _loading
                    ? const Center(child: CircularProgressIndicator(color: KurmaColors.goldKiswah))
                    : ListView.builder(
                        controller: ctrl,
                        itemCount: filtered.length,
                        itemBuilder: (_, i) {
                          final u = filtered[i];
                          final aktif = u['aktif'] == true;
                          return Container(
                            margin: const EdgeInsets.only(bottom: 8),
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.06),
                              borderRadius: BorderRadius.circular(18),
                              border: Border.all(color: Colors.white.withValues(alpha: 0.1)),
                            ),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        '${u['nama']} ${aktif ? '' : '(Nonaktif)'}',
                                        style: TextStyle(fontWeight: FontWeight.w700, color: aktif ? Colors.white : Colors.redAccent),
                                      ),
                                      Text(
                                        '@${u['username']} · ${(u['role'] ?? '').toString().toUpperCase()}',
                                        style: const TextStyle(fontSize: 11, color: KurmaColors.goldKiswah),
                                      ),
                                    ],
                                  ),
                                ),
                                IconButton(
                                  tooltip: aktif ? 'Nonaktifkan' : 'Aktifkan',
                                  onPressed: () async {
                                    await widget.api.toggleUserAktif(u['id'] as int);
                                    await _load();
                                  },
                                  icon: Icon(aktif ? Icons.toggle_on_rounded : Icons.toggle_off_rounded, color: KurmaColors.goldKiswah),
                                ),
                                IconButton(
                                  onPressed: () => _openUserForm(u),
                                  icon: const Icon(Icons.edit_rounded, size: 18, color: Colors.white70),
                                ),
                                if (widget.canManageAdmins)
                                  IconButton(
                                    onPressed: () async {
                                      final res = await widget.api.deleteUser(u['id'] as int);
                                      if (context.mounted) {
                                        ScaffoldMessenger.of(context).showSnackBar(
                                          SnackBar(content: Text(res.ok ? 'User dihapus' : (res.error ?? 'Gagal hapus'))),
                                        );
                                      }
                                      if (res.ok) await _load();
                                    },
                                    icon: const Icon(Icons.delete_outline_rounded, size: 18, color: Colors.redAccent),
                                  ),
                              ],
                            ),
                          );
                        },
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _SettingsSheet extends StatefulWidget {
  final KurmaApi api;
  final Map<String, dynamic> dashboard;
  final Future<void> Function() onRefresh;

  const _SettingsSheet({required this.api, required this.dashboard, required this.onRefresh});

  @override
  State<_SettingsSheet> createState() => _SettingsSheetState();
}

class _SettingsSheetState extends State<_SettingsSheet> {
  late final TextEditingController _namaCtrl;
  late final TextEditingController _mottoCtrl;
  late final TextEditingController _deskCtrl;
  late final TextEditingController _alamatCtrl;
  late final TextEditingController _waCtrl;
  bool _regOpen = false;
  bool _showMasukan = true;
  bool _saving = false;
  List<Map<String, dynamic>> _masukan = [];

  @override
  void initState() {
    super.initState();
    final d = widget.dashboard;
    final kontak = (d['kontakInfo'] as Map?) ?? {};
    _namaCtrl = TextEditingController(text: (d['namaOrganisasi'] ?? 'Organisasi Kurma').toString());
    _mottoCtrl = TextEditingController(text: (d['motto'] ?? '').toString());
    _deskCtrl = TextEditingController(text: (d['deskripsi'] ?? '').toString());
    _alamatCtrl = TextEditingController(text: (kontak['alamat'] ?? '').toString());
    _waCtrl = TextEditingController(text: (kontak['telepon'] ?? kontak['whatsapp'] ?? '').toString());
    _regOpen = d['registerTerbuka'] == true;
    _showMasukan = d['showMasukan'] != false;
    _loadMasukan();
  }

  Future<void> _loadMasukan() async {
    final res = await widget.api.fetchMasukan();
    if (!mounted) return;
    if (res.ok && res.data is List) {
      setState(() => _masukan = (res.data as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList());
    }
  }

  @override
  Widget build(BuildContext context) {
    return DraggableScrollableSheet(
      initialChildSize: 0.88,
      minChildSize: 0.5,
      maxChildSize: 0.95,
      builder: (_, ctrl) => Padding(
        padding: const EdgeInsets.all(10),
        child: LiquidGlassCard(
          borderRadius: 28,
          padding: const EdgeInsets.all(16),
          child: ListView(
            controller: ctrl,
            children: [
              Row(
                children: [
                  const Expanded(child: Text('Pengaturan Sistem & Moderasi', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
                  IconButton(onPressed: () => Navigator.pop(context), icon: const Icon(Icons.close_rounded)),
                ],
              ),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Buka Pendaftaran Ketua Kelas (/register)', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                value: _regOpen,
                onChanged: (_) async {
                  final res = await widget.api.toggleRegister();
                  if (res.ok && res.data is Map && mounted) {
                    setState(() => _regOpen = res.data['registerTerbuka'] == true);
                    await widget.onRefresh();
                  }
                },
              ),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Tampilkan Kotak Masukan di Beranda', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                value: _showMasukan,
                onChanged: (_) async {
                  final res = await widget.api.toggleMasukanSetting();
                  if (res.ok && res.data is Map && mounted) {
                    setState(() => _showMasukan = res.data['showMasukan'] == true);
                    await widget.onRefresh();
                  }
                },
              ),
              const Divider(color: Colors.white12),
              TextField(controller: _namaCtrl, decoration: const InputDecoration(labelText: 'Nama Organisasi')),
              const SizedBox(height: 8),
              TextField(controller: _mottoCtrl, decoration: const InputDecoration(labelText: 'Motto')),
              const SizedBox(height: 8),
              TextField(controller: _deskCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Deskripsi')),
              const SizedBox(height: 8),
              TextField(controller: _alamatCtrl, decoration: const InputDecoration(labelText: 'Alamat Sekretariat')),
              const SizedBox(height: 8),
              TextField(controller: _waCtrl, decoration: const InputDecoration(labelText: 'Telepon / WhatsApp')),
              const SizedBox(height: 12),
              AmberCapsuleButton(
                label: _saving ? 'Menyimpan...' : 'Simpan Profil Organisasi',
                onPressed: _saving
                    ? null
                    : () async {
                        setState(() => _saving = true);
                        final res = await widget.api.updateDashboard({
                          'namaOrganisasi': _namaCtrl.text.trim(),
                          'motto': _mottoCtrl.text.trim(),
                          'deskripsi': _deskCtrl.text.trim(),
                          'kontakInfo': {
                            ...(widget.dashboard['kontakInfo'] as Map? ?? {}),
                            'alamat': _alamatCtrl.text.trim(),
                            'telepon': _waCtrl.text.trim(),
                          },
                        });
                        setState(() => _saving = false);
                        if (res.ok) await widget.onRefresh();
                        if (context.mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text(res.ok ? 'Profil tersimpan!' : (res.error ?? 'Gagal'))),
                          );
                        }
                      },
              ),
              const SizedBox(height: 18),
              Text('Moderasi Masukan (${_masukan.length})', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
              const SizedBox(height: 8),
              for (final m in _masukan)
                Container(
                  margin: const EdgeInsets.only(bottom: 8),
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.06), borderRadius: BorderRadius.circular(14)),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('${m['nama']} (${m['rombel']})', style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: KurmaColors.goldKiswah)),
                            Text((m['masukan'] ?? '').toString(), style: const TextStyle(fontSize: 12)),
                          ],
                        ),
                      ),
                      IconButton(
                        onPressed: () async {
                          await widget.api.toggleMasukanVisible(m['id'] as int);
                          await _loadMasukan();
                          await widget.onRefresh();
                        },
                        icon: Icon(m['isVisible'] == true ? Icons.visibility_rounded : Icons.visibility_off_rounded, size: 18),
                      ),
                      IconButton(
                        onPressed: () async {
                          await widget.api.deleteMasukan(m['id'] as int);
                          await _loadMasukan();
                          await widget.onRefresh();
                        },
                        icon: const Icon(Icons.delete_outline_rounded, size: 18, color: Colors.redAccent),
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
}

class _PengurusManagerSheet extends StatefulWidget {
  final KurmaApi api;
  final List<Map<String, dynamic>> initialList;
  final Future<void> Function() onRefresh;

  const _PengurusManagerSheet({required this.api, required this.initialList, required this.onRefresh});

  @override
  State<_PengurusManagerSheet> createState() => _PengurusManagerSheetState();
}

class _PengurusManagerSheetState extends State<_PengurusManagerSheet> {
  late List<Map<String, dynamic>> _list = List.from(widget.initialList);

  Future<void> _reload() async {
    final res = await widget.api.fetchPengurus();
    if (res.ok && res.data is List && mounted) {
      setState(() => _list = (res.data as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList());
    }
    await widget.onRefresh();
  }

  Future<void> _openForm() async {
    final namaCtrl = TextEditingController();
    final jabCtrl = TextEditingController();
    final kelasCtrl = TextEditingController();
    String divisi = 'anggota';
    await showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          backgroundColor: const Color(0xFF17110C),
          title: const Text('Tambah Pengurus Kurma', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: namaCtrl, decoration: const InputDecoration(labelText: 'Nama Lengkap *')),
              const SizedBox(height: 8),
              TextField(controller: jabCtrl, decoration: const InputDecoration(labelText: 'Jabatan *')),
              const SizedBox(height: 8),
              TextField(controller: kelasCtrl, decoration: const InputDecoration(labelText: 'Kelas (opsional)')),
              const SizedBox(height: 8),
              DropdownButtonFormField<String>(
                initialValue: divisi,
                dropdownColor: const Color(0xFF1A120C),
                decoration: const InputDecoration(labelText: 'Divisi'),
                items: const [
                  DropdownMenuItem(value: 'ketua', child: Text('Ketua Kurma')),
                  DropdownMenuItem(value: 'wakil', child: Text('Wakil Kurma')),
                  DropdownMenuItem(value: 'media', child: Text('Bagian Media')),
                  DropdownMenuItem(value: 'pendakwah', child: Text('Bagian Pendakwah')),
                  DropdownMenuItem(value: 'harian', child: Text('Bagian Harian')),
                  DropdownMenuItem(value: 'anggota', child: Text('Anggota Kurma')),
                ],
                onChanged: (v) => setDlg(() => divisi = v ?? 'anggota'),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
            FilledButton(
              onPressed: () async {
                final res = await widget.api.createPengurus({
                  'nama': namaCtrl.text.trim(),
                  'jabatan': jabCtrl.text.trim(),
                  'divisi': divisi,
                  'kelas': kelasCtrl.text.trim(),
                  'urutan': _list.length + 1,
                });
                if (ctx.mounted && res.ok) Navigator.pop(ctx);
                if (res.ok) await _reload();
              },
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return DraggableScrollableSheet(
      initialChildSize: 0.85,
      minChildSize: 0.5,
      maxChildSize: 0.95,
      builder: (_, ctrl) => Padding(
        padding: const EdgeInsets.all(10),
        child: LiquidGlassCard(
          borderRadius: 28,
          padding: const EdgeInsets.all(16),
          child: Column(
            children: [
              Row(
                children: [
                  const Expanded(child: Text('Kelola Struktur Pengurus', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
                  AmberCapsuleButton(label: '+ Tambah', compact: true, onPressed: _openForm),
                  IconButton(onPressed: () => Navigator.pop(context), icon: const Icon(Icons.close_rounded)),
                ],
              ),
              Expanded(
                child: ListView.builder(
                  controller: ctrl,
                  itemCount: _list.length,
                  itemBuilder: (_, i) {
                    final m = _list[i];
                    return ListTile(
                      dense: true,
                      title: Text((m['nama'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('${m['jabatan']} · ${(m['divisi'] ?? 'anggota').toString().toUpperCase()}', style: const TextStyle(fontSize: 11, color: KurmaColors.goldKiswah)),
                      trailing: IconButton(
                        icon: const Icon(Icons.delete_outline_rounded, color: Colors.redAccent),
                        onPressed: () async {
                          await widget.api.deletePengurus(m['id'] as int);
                          await _reload();
                        },
                      ),
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _AbsensiManagerSheet extends StatefulWidget {
  final KurmaApi api;
  final List<Map<String, dynamic>> initialList;
  final List<String> initialTanggal;
  final Future<void> Function() onRefresh;

  const _AbsensiManagerSheet({
    required this.api,
    required this.initialList,
    required this.initialTanggal,
    required this.onRefresh,
  });

  @override
  State<_AbsensiManagerSheet> createState() => _AbsensiManagerSheetState();
}

class _AbsensiManagerSheetState extends State<_AbsensiManagerSheet> {
  late List<Map<String, dynamic>> _list = List.from(widget.initialList);
  String _search = '';

  Future<void> _reload() async {
    final res = await widget.api.fetchAbsensi();
    if (res.ok && res.data is Map && mounted) {
      setState(() {
        _list = (res.data['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
      });
    }
    await widget.onRefresh();
  }

  Future<void> _addSiswa() async {
    final namaCtrl = TextEditingController();
    final kelasCtrl = TextEditingController(text: 'X');
    final rombelCtrl = TextEditingController();
    final rayonCtrl = TextEditingController();
    String gender = 'L';

    await showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          backgroundColor: const Color(0xFF17110C),
          title: const Text('Tambah Siswa Absensi', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: namaCtrl, decoration: const InputDecoration(labelText: 'Nama Siswa *')),
              const SizedBox(height: 8),
              TextField(controller: kelasCtrl, decoration: const InputDecoration(labelText: 'Tingkat (X / XI / XII) *')),
              const SizedBox(height: 8),
              TextField(controller: rombelCtrl, decoration: const InputDecoration(labelText: 'Rombel (PPLG X-1) *')),
              const SizedBox(height: 8),
              TextField(controller: rayonCtrl, decoration: const InputDecoration(labelText: 'Rayon *')),
              const SizedBox(height: 8),
              DropdownButtonFormField<String>(
                initialValue: gender,
                dropdownColor: const Color(0xFF1A120C),
                items: const [
                  DropdownMenuItem(value: 'L', child: Text('Laki-laki (L)')),
                  DropdownMenuItem(value: 'P', child: Text('Perempuan (P)')),
                ],
                onChanged: (v) => setDlg(() => gender = v ?? 'L'),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
            FilledButton(
              onPressed: () async {
                final res = await widget.api.createSiswa({
                  'nama': namaCtrl.text.trim(),
                  'kelas': kelasCtrl.text.trim(),
                  'rombel': rombelCtrl.text.trim(),
                  'rayon': rayonCtrl.text.trim(),
                  'gender': gender,
                });
                if (ctx.mounted && res.ok) Navigator.pop(ctx);
                if (res.ok) await _reload();
              },
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final filtered = _list.where((s) {
      final q = _search.trim().toLowerCase();
      return q.isEmpty || (s['nama'] ?? '').toString().toLowerCase().contains(q) || (s['rombel'] ?? '').toString().toLowerCase().contains(q);
    }).toList();

    return DraggableScrollableSheet(
      initialChildSize: 0.85,
      minChildSize: 0.5,
      maxChildSize: 0.95,
      builder: (_, ctrl) => Padding(
        padding: const EdgeInsets.all(10),
        child: LiquidGlassCard(
          borderRadius: 28,
          padding: const EdgeInsets.all(16),
          child: Column(
            children: [
              Row(
                children: [
                  const Expanded(child: Text('Kelola Absensi H1–H5', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
                  AmberCapsuleButton(label: '+ Siswa', compact: true, onPressed: _addSiswa),
                  IconButton(onPressed: () => Navigator.pop(context), icon: const Icon(Icons.close_rounded)),
                ],
              ),
              TextField(
                onChanged: (v) => setState(() => _search = v),
                decoration: const InputDecoration(prefixIcon: Icon(Icons.search_rounded), hintText: 'Cari siswa / rombel (ketuk H1-H5 untuk ubah)...'),
              ),
              const SizedBox(height: 8),
              Expanded(
                child: ListView.builder(
                  controller: ctrl,
                  itemCount: filtered.length,
                  itemBuilder: (_, i) {
                    final s = filtered[i];
                    final abs = (s['absensi'] as List? ?? []);
                    return Container(
                      margin: const EdgeInsets.only(bottom: 8),
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.06), borderRadius: BorderRadius.circular(16)),
                      child: Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text((s['nama'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                                Text('${s['kelas']} · ${s['rombel']}', style: const TextStyle(fontSize: 10.5, color: KurmaColors.textMuted)),
                              ],
                            ),
                          ),
                          for (int h = 0; h < 5; h++)
                            GestureDetector(
                              onTap: () async {
                                await widget.api.toggleAbsensiCheck(s['id'] as int, h);
                                await _reload();
                              },
                              child: Container(
                                margin: const EdgeInsets.only(left: 4),
                                width: 25,
                                height: 25,
                                decoration: BoxDecoration(
                                  color: (h < abs.length && abs[h] == true) ? KurmaColors.amberPrimary : Colors.white.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(7),
                                ),
                                child: Center(child: Text('H${h + 1}', style: const TextStyle(fontSize: 9, fontWeight: FontWeight.w800))),
                              ),
                            ),
                          IconButton(
                            icon: const Icon(Icons.delete_outline_rounded, size: 17, color: Colors.redAccent),
                            onPressed: () async {
                              await widget.api.deleteSiswa(s['id'] as int);
                              await _reload();
                            },
                          ),
                        ],
                      ),
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _OperationalCrudSheet extends StatefulWidget {
  final KurmaApi api;
  final List<Map<String, dynamic>> sumbangan;
  final List<Map<String, dynamic>> dakwah;
  final List<Map<String, dynamic>> terpal;
  final List<Map<String, dynamic>> piket;
  final Future<void> Function() onRefresh;

  const _OperationalCrudSheet({
    required this.api,
    required this.sumbangan,
    required this.dakwah,
    required this.terpal,
    required this.piket,
    required this.onRefresh,
  });

  @override
  State<_OperationalCrudSheet> createState() => _OperationalCrudSheetState();
}

class _OperationalCrudSheetState extends State<_OperationalCrudSheet> {
  final _kasNama = TextEditingController();
  final _kasNom = TextEditingController();
  String _kasTipe = 'Infaq';

  final _dakwahJudul = TextEditingController();
  final _dakwahPemateri = TextEditingController();
  final _dakwahDesk = TextEditingController();
  final _dakwahYt = TextEditingController();

  @override
  Widget build(BuildContext context) {
    return DraggableScrollableSheet(
      initialChildSize: 0.85,
      minChildSize: 0.5,
      maxChildSize: 0.95,
      builder: (_, ctrl) => Padding(
        padding: const EdgeInsets.all(10),
        child: LiquidGlassCard(
          borderRadius: 28,
          padding: const EdgeInsets.all(16),
          child: ListView(
            controller: ctrl,
            children: [
              Row(
                children: [
                  const Expanded(child: Text('Input Kas Sumbangan & Materi Dakwah', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
                  IconButton(onPressed: () => Navigator.pop(context), icon: const Icon(Icons.close_rounded)),
                ],
              ),
              const Text('TAMBAH SUMBANGAN / INFAQ', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
              const SizedBox(height: 8),
              TextField(controller: _kasNama, decoration: const InputDecoration(hintText: 'Nama Donatur / Kelas')),
              const SizedBox(height: 8),
              TextField(controller: _kasNom, keyboardType: TextInputType.number, decoration: const InputDecoration(hintText: 'Nominal (contoh: 150000)')),
              const SizedBox(height: 8),
              DropdownButtonFormField<String>(
                initialValue: _kasTipe,
                dropdownColor: const Color(0xFF1A120C),
                items: const [
                  DropdownMenuItem(value: 'Infaq', child: Text('Infaq')),
                  DropdownMenuItem(value: 'Takziah', child: Text('Takziah')),
                  DropdownMenuItem(value: 'Acara', child: Text('Acara')),
                ],
                onChanged: (v) => setState(() => _kasTipe = v ?? 'Infaq'),
              ),
              const SizedBox(height: 10),
              AmberCapsuleButton(
                label: 'Simpan Kas Sumbangan',
                compact: true,
                onPressed: () async {
                  final nom = int.tryParse(_kasNom.text.trim()) ?? 0;
                  if (_kasNama.text.trim().isEmpty || nom <= 0) return;
                  final res = await widget.api.createSumbangan({
                    'nama': _kasNama.text.trim(),
                    'nominal': nom,
                    'tipe': _kasTipe,
                    'tanggal': DateTime.now().toIso8601String().split('T').first,
                  });
                  if (res.ok) {
                    _kasNama.clear();
                    _kasNom.clear();
                    await widget.onRefresh();
                  }
                  if (context.mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text(res.ok ? 'Data sumbangan disimpan!' : (res.error ?? 'Gagal'))),
                    );
                  }
                },
              ),
              const SizedBox(height: 18),
              const Divider(color: Colors.white12),
              const SizedBox(height: 10),
              const Text('TAMBAH MATERI DAKWAH / KAJIAN', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: KurmaColors.goldKiswah)),
              const SizedBox(height: 8),
              TextField(controller: _dakwahJudul, decoration: const InputDecoration(hintText: 'Judul Kajian')),
              const SizedBox(height: 8),
              TextField(controller: _dakwahPemateri, decoration: const InputDecoration(hintText: 'Pemateri')),
              const SizedBox(height: 8),
              TextField(controller: _dakwahDesk, maxLines: 2, decoration: const InputDecoration(hintText: 'Ringkasan Materi')),
              const SizedBox(height: 8),
              TextField(controller: _dakwahYt, decoration: const InputDecoration(hintText: 'ID Video YouTube (opsional, misal: dQw4w9WgXcQ)')),
              const SizedBox(height: 10),
              AmberCapsuleButton(
                label: 'Terbitkan Materi Dakwah',
                compact: true,
                onPressed: () async {
                  if (_dakwahJudul.text.trim().isEmpty || _dakwahDesk.text.trim().isEmpty) return;
                  final res = await widget.api.createDakwah({
                    'judul': _dakwahJudul.text.trim(),
                    'pemateri': _dakwahPemateri.text.trim(),
                    'deskripsi': _dakwahDesk.text.trim(),
                    'youtubeId': _dakwahYt.text.trim(),
                    'tanggal': DateTime.now().toIso8601String().split('T').first,
                  });
                  if (res.ok) {
                    _dakwahJudul.clear();
                    _dakwahPemateri.clear();
                    _dakwahDesk.clear();
                    _dakwahYt.clear();
                    await widget.onRefresh();
                  }
                  if (context.mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text(res.ok ? 'Materi dakwah terbit!' : (res.error ?? 'Gagal'))),
                    );
                  }
                },
              ),
            ],
          ),
        ),
      ),
    );
  }
}
