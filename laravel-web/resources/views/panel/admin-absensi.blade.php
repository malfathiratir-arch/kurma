@extends('layouts.panel')
@section('title', 'Absensi Siswa — Kurma')
@section('page_title', 'Manajemen Absensi Siswa (H1–H5)')

@section('content')
<div class="space-y-6" x-data="adminAbsensi(@js($absensiList), @js($tanggalList))">
    <div class="surface-card space-y-5 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold">Daftar siswa</h2>
                <p class="panel-caption mt-1 text-xs" x-text="rows.length + ' siswa terdaftar'"></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="openTanggalModal()" class="k-btn-secondary"><i data-lucide="calendar-days"></i>Atur tanggal H1–H5</button>
                <button type="button" @click="openTambahModal()" class="k-btn-primary"><i data-lucide="plus"></i>Tambah siswa / impor Excel</button>
            </div>
        </div>
        <div class="grid items-end gap-3 border-t border-black/10 pt-4 sm:grid-cols-3 dark:border-white/10">
            <label class="grid gap-1.5 text-xs font-semibold">Rombel
                <input type="search" x-model="searchRombel" placeholder="Cari rombel" class="k-input">
            </label>
            <label class="grid gap-1.5 text-xs font-semibold">Tingkat
                <select class="k-input" x-model="filterKelas">
                    <option value="Semua">Semua kelas</option>
                    @foreach(['X', 'XI', 'XII'] as $kelas)
                        <option value="{{ $kelas }}">Kelas {{ $kelas }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1.5 text-xs font-semibold">Jenis kelamin
                <select class="k-input" x-model="filterGender">
                    <option value="Semua">Semua siswa</option>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </label>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3" x-show="rows.length">
            <button type="button" class="text-xs font-bold text-emerald-700 dark:text-emerald-300" @click="searchRombel = ''; filterKelas = filterGender = 'Semua'">Atur ulang filter</button>
            <button type="button" @click="hapusSemua()" class="text-xs font-semibold text-red-700 dark:text-red-300">Kosongkan semua data</button>
        </div>
    </div>

    {{-- Groups --}}
    <template x-if="groups.length === 0">
        <div class="surface-card p-8 text-center text-sm panel-caption"
             x-text="rows.length ? 'Tidak ada siswa yang cocok dengan filter.' : 'Belum ada data absensi siswa.'"></div>
    </template>

    <div class="space-y-5">
        <template x-for="g in groups" :key="g.kelas + '||' + g.rombel">
            <div class="surface-card overflow-hidden">
                <div class="px-5 py-3.5 bg-emerald-50 dark:bg-teal-950 border-b border-emerald-100 dark:border-white/10 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-emerald-700 text-white" x-text="'Kelas ' + g.kelas"></span>
                        <h3 class="font-bold text-sm text-[#16110D] dark:text-white" x-text="g.rombel"></h3>
                        <span class="text-xs text-[#6C726C] dark:text-zinc-300" x-text="g.shown.length + ' dari ' + g.students.length + ' siswa'"></span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" @click="exportGroup(g)" class="k-btn-secondary !px-2.5 !py-1 !text-xs">Excel</button>
                        <button type="button" @click="openEditGroup(g)" class="k-btn-secondary !px-2.5 !py-1 !text-xs">Edit Grup</button>
                        <button type="button" @click="deleteGroup(g)" class="k-btn-secondary !px-2.5 !py-1 !text-xs !text-red-700 dark:!text-red-300">Hapus Grup</button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#FBF9F5] dark:bg-black/30 border-b border-[#EFECE4] dark:border-white/10 text-[#6C726C] dark:text-zinc-300 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-2.5 text-center w-10">No</th>
                                <th class="px-4 py-2.5">Nama</th>
                                <th class="px-4 py-2.5">Rayon</th>
                                <th class="px-3 py-2.5 text-center">L/P</th>
                                <template x-for="(tgl, h) in tanggal" :key="h">
                                    <th class="px-2 py-2.5 text-center">
                                        <span x-text="'H' + (h + 1)"></span>
                                        <span class="block text-[9px] text-[#C2600A] dark:text-amber-400" x-show="tgl" x-text="shortDate(tgl)"></span>
                                    </th>
                                </template>
                                <th class="px-3 py-2.5 text-center w-14">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EFECE4] dark:divide-white/10">
                            <template x-for="(s, idx) in g.shown" :key="s.id">
                                <tr class="hover:bg-[#FBF9F5] dark:hover:bg-white/[0.04]">
                                    <td class="px-4 py-2.5 text-center tabular-nums text-[#6C726C] dark:text-zinc-300" x-text="idx + 1"></td>
                                    <td class="px-4 py-2.5 font-semibold text-[#16110D] dark:text-white" x-text="s.nama"></td>
                                    <td class="px-4 py-2.5 text-[#6C726C] dark:text-zinc-300" x-text="s.rayon"></td>
                                    <td class="px-3 py-2.5 text-center font-bold text-[#16110D] dark:text-zinc-100" x-text="s.gender"></td>
                                    <template x-for="(val, h) in s.absensi" :key="h">
                                        <td class="px-2 py-2.5 text-center">
                                            <input type="checkbox" :aria-label="s.nama + ' H' + (h + 1)" :checked="val" @change="toggleCheck(s, h)"
                                                   class="size-5 accent-emerald-700 cursor-pointer">
                                        </td>
                                    </template>
                                    <td class="px-3 py-2.5 text-center">
                                        <button type="button" :aria-label="'Hapus ' + s.nama" @click="deleteStudent(s.id)" class="text-red-600 dark:text-red-400 font-bold hover:underline">&times;</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
    </div>

    {{-- Modal Tanggal H1-H5 --}}
    <div x-show="showTanggalModal" style="display:none" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="surface-card w-full max-w-md overflow-hidden" @click.stop>
            <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex justify-between items-center">
                <h3 class="font-bold">Atur Tanggal H1 – H5</h3>
                <button type="button" @click="showTanggalModal = false">&times;</button>
            </div>
            <div class="p-6 space-y-3">
                <template x-for="(val, i) in draftTanggal" :key="i">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="w-10 text-xs font-bold px-2 py-1 rounded bg-[#F3EFE6] dark:bg-zinc-800 text-center" x-text="'H' + (i+1)"></span>
                        <input type="date" x-model="draftTanggal[i]" class="k-input flex-1">
                    </div>
                </template>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" @click="showTanggalModal = false" class="k-btn-secondary">Batal</button>
                    <button type="button" @click="saveTanggal()" class="k-btn-primary">Simpan Tanggal</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Tambah Multi-row + Excel Import --}}
    <div x-show="showTambahModal" style="display:none" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="surface-card w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden" @click.stop>
            <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex justify-between items-center">
                <h3 class="font-bold">Tambah Siswa / Import Excel</h3>
                <button type="button" @click="showTambahModal = false">&times;</button>
            </div>
            <div class="p-5 bg-[#FBF9F5] dark:bg-[#141714] border-b border-[#EFECE4] dark:border-[#262C26] flex gap-3">
                <select x-model="tambahForm.kelas" class="k-input !w-32">
                    <option value="X">Kelas X</option>
                    <option value="XI">Kelas XI</option>
                    <option value="XII">Kelas XII</option>
                </select>
                <input type="text" x-model="tambahForm.rombel" placeholder="Nama Rombel (contoh: PPLG 1)" class="k-input flex-1">
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-2">
                <template x-for="(r, idx) in tambahForm.rows" :key="idx">
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <input type="text" x-model="r.nama" placeholder="Nama siswa" class="k-input col-span-5" @keydown.enter.prevent="tambahForm.rows.push({nama:'',rayon:'',gender:'L'})">
                        <input type="text" x-model="r.rayon" placeholder="Rayon" class="k-input col-span-4">
                        <select x-model="r.gender" class="k-input col-span-2">
                            <option value="L">L</option>
                            <option value="P">P</option>
                        </select>
                        <button type="button" @click="if (tambahForm.rows.length > 1) tambahForm.rows.splice(idx, 1)" class="col-span-1 text-red-600 text-center">&times;</button>
                    </div>
                </template>
                <button type="button" @click="tambahForm.rows.push({nama:'',rayon:'',gender:'L'})" class="k-btn-secondary !text-xs mt-2">+ Tambah Baris</button>
            </div>
            <div class="px-6 py-4 border-t border-[#EFECE4] dark:border-[#262C26] flex flex-wrap items-center justify-between gap-3">
                <label class="k-btn-secondary !text-xs cursor-pointer">
                    <i data-lucide="upload" class="w-3.5 h-3.5"></i> Import Excel (.xlsx)
                    <input type="file" accept=".xlsx,.xls" class="hidden" @change="importExcel($event)">
                </label>
                <div class="flex gap-2">
                    <button type="button" @click="showTambahModal = false" class="k-btn-secondary">Batal</button>
                    <button type="button" @click="saveBulk()" class="k-btn-primary">Simpan Siswa</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Edit Grup --}}
    <div x-show="showEditGroupModal" style="display:none" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="surface-card w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden" @click.stop>
            <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex justify-between items-center">
                <h3 class="font-bold">Edit Grup Kelas &amp; Siswa</h3>
                <button type="button" @click="showEditGroupModal = false">&times;</button>
            </div>
            <div class="p-5 bg-[#FBF9F5] dark:bg-[#141714] border-b border-[#EFECE4] dark:border-[#262C26] flex gap-3">
                <select x-model="editGroupForm.kelas" class="k-input !w-32">
                    <option value="X">X</option>
                    <option value="XI">XI</option>
                    <option value="XII">XII</option>
                </select>
                <input type="text" x-model="editGroupForm.rombel" class="k-input flex-1">
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-2">
                <template x-for="r in editGroupForm.students" :key="r.id">
                    <div class="grid grid-cols-12 gap-2 items-center" :class="r._delete ? 'opacity-40' : ''">
                        <input type="text" x-model="r.nama" @input="r._changed = true" :disabled="r._delete" class="k-input col-span-5">
                        <input type="text" x-model="r.rayon" @input="r._changed = true" :disabled="r._delete" class="k-input col-span-3">
                        <select x-model="r.gender" @change="r._changed = true" :disabled="r._delete" class="k-input col-span-2">
                            <option value="L">L</option>
                            <option value="P">P</option>
                        </select>
                        <button type="button" @click="r._delete = !r._delete" class="col-span-2 text-xs font-semibold text-red-600" x-text="r._delete ? 'Batal' : 'Hapus'"></button>
                    </div>
                </template>
                <template x-for="(nr, idx) in editGroupForm.newRows" :key="idx">
                    <div class="grid grid-cols-12 gap-2 items-center bg-[#EAF3EF]/50 p-1.5 rounded-lg">
                        <input type="text" x-model="nr.nama" placeholder="Siswa baru" class="k-input col-span-5">
                        <input type="text" x-model="nr.rayon" placeholder="Rayon" class="k-input col-span-3">
                        <select x-model="nr.gender" class="k-input col-span-2">
                            <option value="L">L</option>
                            <option value="P">P</option>
                        </select>
                        <button type="button" @click="editGroupForm.newRows.splice(idx, 1)" class="col-span-2 text-xs text-red-600">&times;</button>
                    </div>
                </template>
                <button type="button" @click="editGroupForm.newRows.push({nama:'',rayon:'',gender:'L'})" class="k-btn-secondary !text-xs mt-2">+ Siswa ke Grup Ini</button>
            </div>
            <div class="px-6 py-4 border-t border-[#EFECE4] dark:border-[#262C26] flex justify-end gap-2">
                <button type="button" @click="showEditGroupModal = false" class="k-btn-secondary">Batal</button>
                <button type="button" @click="saveEditGroup()" class="k-btn-primary">Simpan Perubahan</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function adminAbsensi(rows, tanggal) {
        const order = { X: 0, XI: 1, XII: 2 };
        return {
            rows: rows || [],
            tanggal: (tanggal && tanggal.length === 5) ? tanggal : ['', '', '', '', ''],
            draftTanggal: ['', '', '', '', ''],
            filterKelas: 'Semua',
            filterGender: 'Semua',
            searchRombel: '',
            showTanggalModal: false,
            showTambahModal: false,
            showEditGroupModal: false,
            tambahForm: { kelas: 'X', rombel: '', rows: [{ nama: '', rayon: '', gender: 'L' }] },
            editGroupForm: { origKelas: '', origRombel: '', kelas: '', rombel: '', students: [], newRows: [] },
            get groups() {
                const map = {};
                this.rows.forEach(r => {
                    const key = `${r.kelas}||${r.rombel}`;
                    if (!map[key]) map[key] = { kelas: r.kelas, rombel: r.rombel, students: [] };
                    map[key].students.push(r);
                });
                const q = this.searchRombel.trim().toLowerCase();
                return Object.values(map)
                    .sort((a, b) => ((order[a.kelas] ?? 9) - (order[b.kelas] ?? 9)) || a.rombel.localeCompare(b.rombel))
                    .filter(g => (this.filterKelas === 'Semua' || g.kelas === this.filterKelas) && (!q || g.rombel.toLowerCase().includes(q)))
                    .map(g => ({
                        ...g,
                        shown: this.filterGender === 'Semua' ? g.students : g.students.filter(s => s.gender === this.filterGender)
                    }))
                    .filter(g => g.shown.length > 0);
            },
            shortDate(d) {
                if (!d) return '';
                const dt = new Date(d);
                return Number.isNaN(dt.getTime()) ? d : dt.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
            },
            async refresh() {
                this.rows = await (await fetch('/bff/absensi')).json();
            },
            openTanggalModal() {
                this.draftTanggal = [...this.tanggal];
                this.showTanggalModal = true;
            },
            async saveTanggal() {
                try {
                    this.tanggal = await window.kurmaApi('PUT', '/absensi/tanggal', { tanggal: this.draftTanggal });
                    this.showTanggalModal = false;
                    window.kurmaToast('Tanggal H1–H5 disimpan.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            openTambahModal() {
                this.tambahForm = { kelas: 'X', rombel: '', rows: [{ nama: '', rayon: '', gender: 'L' }, { nama: '', rayon: '', gender: 'L' }] };
                this.showTambahModal = true;
            },
            async saveBulk() {
                const valid = this.tambahForm.rows.filter(r => r.nama.trim() && r.rayon.trim());
                if (!this.tambahForm.rombel.trim() || !valid.length) {
                    return window.kurmaToast('Isi rombel dan minimal 1 siswa lengkap', 'error');
                }
                try {
                    const payload = valid.map(r => ({ nama: r.nama, kelas: this.tambahForm.kelas, rombel: this.tambahForm.rombel, rayon: r.rayon, gender: r.gender }));
                    const res = await window.kurmaApi('POST', '/absensi/bulk', { rows: payload });
                    window.kurmaToast(res.message);
                    this.showTambahModal = false;
                    await this.refresh();
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            importExcel(e) {
                const file = e.target.files?.[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = async (evt) => {
                    const wb = window.XLSX.read(evt.target.result, { type: 'binary' });
                    const raw = window.XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]]);
                    const mapped = raw.map(r => ({
                        nama: String(r.Nama || r.nama || '').trim(),
                        kelas: String(r.Kelas || r.kelas || this.tambahForm.kelas).trim(),
                        rombel: String(r.Rombel || r.rombel || this.tambahForm.rombel).trim(),
                        rayon: String(r.Rayon || r.rayon || '-').trim(),
                        gender: ['P', 'Perempuan'].includes(String(r.Gender || r.gender || r['L/P'] || 'L').trim()) ? 'P' : 'L',
                    })).filter(r => r.nama && r.rombel);
                    if (!mapped.length) return window.kurmaToast('Format Excel membutuhkan kolom Nama, Kelas, Rombel, Rayon', 'error');
                    try {
                        const res = await window.kurmaApi('POST', '/absensi/bulk', { rows: mapped });
                        window.kurmaToast(res.message);
                        this.showTambahModal = false;
                        await this.refresh();
                    } catch (err) { window.kurmaToast(err.message, 'error'); }
                };
                reader.readAsBinaryString(file);
                e.target.value = '';
            },
            async toggleCheck(s, h) {
                try {
                    const updated = await window.kurmaApi('PATCH', `/absensi/${s.id}/check`, { indexHari: h });
                    s.absensi = updated.absensi;
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            async deleteStudent(id) {
                if (!confirm('Hapus siswa ini?')) return;
                try {
                    await window.kurmaApi('DELETE', `/absensi/${id}`);
                    this.rows = this.rows.filter(r => r.id !== id);
                    window.kurmaToast('Siswa dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            async deleteGroup(g) {
                if (!confirm(`Hapus seluruh siswa di Kelas ${g.kelas} - ${g.rombel}?`)) return;
                try {
                    await window.kurmaApi('DELETE', '/absensi/bulk', { ids: g.students.map(s => s.id) });
                    const ids = new Set(g.students.map(s => s.id));
                    this.rows = this.rows.filter(r => !ids.has(r.id));
                    window.kurmaToast('Grup dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            async hapusSemua() {
                if (prompt("Ketik 'HAPUS' untuk menghapus semua data absensi:") !== 'HAPUS') return;
                try {
                    await window.kurmaApi('DELETE', '/absensi/all');
                    this.rows = [];
                    window.kurmaToast('Semua data absensi dikosongkan.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            openEditGroup(g) {
                this.editGroupForm = {
                    origKelas: g.kelas,
                    origRombel: g.rombel,
                    kelas: g.kelas,
                    rombel: g.rombel,
                    students: g.students.map(s => ({ ...s, _changed: false, _delete: false })),
                    newRows: [],
                };
                this.showEditGroupModal = true;
            },
            async saveEditGroup() {
                try {
                    const f = this.editGroupForm;
                    if (f.kelas !== f.origKelas || f.rombel !== f.origRombel) {
                        await window.kurmaApi('PATCH', '/absensi/group/update', {
                            ids: f.students.map(s => s.id),
                            kelas: f.kelas,
                            rombel: f.rombel,
                        });
                    }
                    const toDel = f.students.filter(s => s._delete).map(s => s.id);
                    if (toDel.length) await window.kurmaApi('DELETE', '/absensi/bulk', { ids: toDel });
                    for (const s of f.students.filter(s => s._changed && !s._delete)) {
                        await window.kurmaApi('PATCH', `/absensi/${s.id}`, { nama: s.nama, rayon: s.rayon, gender: s.gender });
                    }
                    const newValid = f.newRows.filter(r => r.nama.trim() && r.rayon.trim());
                    if (newValid.length) {
                        await window.kurmaApi('POST', '/absensi/bulk', {
                            rows: newValid.map(r => ({ ...r, kelas: f.kelas, rombel: f.rombel }))
                        });
                    }
                    this.showEditGroupModal = false;
                    window.kurmaToast('Perubahan grup disimpan.');
                    await this.refresh();
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            exportGroup(g) {
                const data = g.students.map((s, i) => ({
                    No: i + 1,
                    Nama: s.nama,
                    Kelas: s.kelas,
                    Rombel: s.rombel,
                    Rayon: s.rayon,
                    Gender: s.gender,
                    H1: s.absensi[0] ? 'Hadir' : '-',
                    H2: s.absensi[1] ? 'Hadir' : '-',
                    H3: s.absensi[2] ? 'Hadir' : '-',
                    H4: s.absensi[3] ? 'Hadir' : '-',
                    H5: s.absensi[4] ? 'Hadir' : '-',
                }));
                const ws = window.XLSX.utils.json_to_sheet(data);
                const wb = window.XLSX.utils.book_new();
                window.XLSX.utils.book_append_sheet(wb, ws, `${g.kelas} ${g.rombel}`.slice(0, 30));
                window.XLSX.writeFile(wb, `Absensi_${g.kelas}_${g.rombel}.xlsx`);
            }
        };
    }
</script>
@endpush
@endsection
