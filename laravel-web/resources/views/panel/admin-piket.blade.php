@extends('layouts.panel')
@section('title', 'Piket Masjid — Kurma')
@section('page_title', 'Manajemen Piket Masjid Al-Ikram')

@section('content')
<div class="space-y-6" x-data="adminPiket(@js($piketList))">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-xs text-[#6C726C]">Atur regu petugas kebersihan masjid per tanggal dan ekspor jadwal ke Excel.</p>
        <div class="flex gap-2">
            <button type="button" @click="exportExcel()" class="k-btn-secondary !text-xs">
                <i data-lucide="download" class="w-4 h-4"></i> Export Excel
            </button>
            <button type="button" @click="openCreate()" class="k-btn-primary !text-xs">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Paket Piket
            </button>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 xl:grid-cols-3 gap-6">
        <template x-for="group in list" :key="group.id">
            <div class="surface-card p-6 space-y-4">
                <div class="flex items-start justify-between border-b border-[#EFECE4] dark:border-[#262C26] pb-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#C2600A] dark:text-amber-400">Tanggal Piket</p>
                        <h3 class="font-bold text-base mt-0.5" x-text="window.formatTanggalID(group.tanggal)"></h3>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="openEdit(group)" class="k-btn-secondary !px-2.5 !py-1 !text-xs">Edit</button>
                        <button type="button" @click="hapus(group.id)" class="k-btn-secondary !px-2.5 !py-1 !text-xs !text-red-700 dark:!text-red-300">Hapus</button>
                    </div>
                </div>

                <div class="space-y-2">
                    <template x-for="(p, idx) in (group.petugas || [])" :key="idx">
                        <div class="p-3 rounded-xl bg-[#FBF9F5] dark:bg-[#141714] border border-[#E8E3DA] dark:border-[#262B26] flex items-center justify-between gap-3 text-xs">
                            <div>
                                <p class="font-bold"><span class="font-mono text-[#6C726C] mr-1.5" x-text="p.nis || '—'"></span><span x-text="p.nama"></span></p>
                                <p class="text-[#6C726C] mt-0.5" x-text="p.rombel + ' · ' + p.rayon + ' (' + p.gender + ')'"></p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-[#FAF3E4] dark:bg-amber-950/40 text-[#8D682B] dark:text-amber-300 font-semibold" x-text="p.tugas || 'Umum'"></span>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- Modal --}}
    <div x-show="showModal" style="display:none" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="surface-card w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden" @click.stop>
            <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex justify-between items-center">
                <h3 class="font-bold" x-text="editId ? 'Edit Paket Piket' : 'Paket Piket Baru'"></h3>
                <button type="button" @click="showModal = false">&times;</button>
            </div>

            <form @submit.prevent="save()" class="flex-1 overflow-y-auto p-6 space-y-5">
                <div class="sm:w-64">
                    <label class="block text-xs font-semibold mb-1">Tanggal Piket *</label>
                    <input type="date" x-model="form.tanggal" required class="k-input">
                </div>

                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#6C726C]">Daftar Santri Petugas</p>
                        <button type="button" @click="form.petugas.push({nis:'',nama:'',tugas:'',rombel:'',rayon:'',gender:'Ikhwan'})" class="k-btn-secondary !text-xs">+ Baris Petugas</button>
                    </div>
                    <template x-for="(pt, idx) in form.petugas" :key="idx">
                        <div class="grid grid-cols-12 gap-2 items-center p-3 rounded-xl bg-[#FBF9F5] dark:bg-[#141714] border border-[#E8E3DA] dark:border-[#262B26]">
                            <input type="text" x-model="pt.nis" placeholder="NIS" class="k-input col-span-6 sm:col-span-2">
                            <input type="text" x-model="pt.nama" required placeholder="Nama" class="k-input col-span-6 sm:col-span-3">
                            <input type="text" x-model="pt.tugas" placeholder="Tugas" class="k-input col-span-6 sm:col-span-2">
                            <input type="text" x-model="pt.rombel" placeholder="Rombel" class="k-input col-span-6 sm:col-span-2">
                            <input type="text" x-model="pt.rayon" placeholder="Rayon" class="k-input col-span-5 sm:col-span-1">
                            <select x-model="pt.gender" class="k-input col-span-5 sm:col-span-1">
                                <option value="Ikhwan">Ikhwan</option>
                                <option value="Akhwat">Akhwat</option>
                            </select>
                            <button type="button" @click="if (form.petugas.length > 1) form.petugas.splice(idx, 1)" class="col-span-2 sm:col-span-1 text-red-600 text-center">&times;</button>
                        </div>
                    </template>
                </div>

                <div class="pt-3 border-t border-[#EFECE4] dark:border-[#262C26] flex justify-end gap-2">
                    <button type="button" @click="showModal = false" class="k-btn-secondary">Batal</button>
                    <button type="submit" :disabled="saving" class="k-btn-primary">Simpan Paket</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function adminPiket(initial) {
        return {
            list: initial || [],
            showModal: false, editId: null, saving: false,
            form: { tanggal: '', petugas: [{ nis: '', nama: '', tugas: '', rombel: '', rayon: '', gender: 'Ikhwan' }] },
            openCreate() {
                this.editId = null;
                this.form = { tanggal: new Date().toISOString().slice(0, 10), petugas: [{ nis: '', nama: '', tugas: '', rombel: '', rayon: '', gender: 'Ikhwan' }] };
                this.showModal = true;
            },
            openEdit(g) {
                this.editId = g.id;
                this.form = {
                    tanggal: (g.tanggal || '').slice(0, 10),
                    petugas: JSON.parse(JSON.stringify(g.petugas || []))
                };
                this.showModal = true;
            },
            async save() {
                this.saving = true;
                try {
                    if (this.editId) {
                        const updated = await window.kurmaApi('PUT', `/piket/${this.editId}`, this.form);
                        this.list = this.list.map(x => x.id === updated.id ? updated : x);
                        window.kurmaToast('Paket piket diperbarui.');
                    } else {
                        const created = await window.kurmaApi('POST', '/piket', this.form);
                        this.list.unshift(created);
                        window.kurmaToast('Paket piket ditambahkan.');
                    }
                    this.showModal = false;
                } catch (err) { window.kurmaToast(err.message, 'error'); }
                finally { this.saving = false; }
            },
            async hapus(id) {
                if (!confirm('Hapus paket piket ini?')) return;
                try {
                    await window.kurmaApi('DELETE', `/piket/${id}`);
                    this.list = this.list.filter(x => x.id !== id);
                    window.kurmaToast('Paket piket dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            exportExcel() {
                const rows = this.list.flatMap(g => (g.petugas || []).map(p => ({
                    Tanggal: (g.tanggal || '').slice(0, 10),
                    NIS: p.nis,
                    Nama: p.nama,
                    Tugas: p.tugas || 'Umum',
                    Rombel: p.rombel,
                    Rayon: p.rayon,
                    Gender: p.gender,
                })));
                if (!rows.length) return window.kurmaToast('Data piket masih kosong', 'error');
                const ws = window.XLSX.utils.json_to_sheet(rows);
                const wb = window.XLSX.utils.book_new();
                window.XLSX.utils.book_append_sheet(wb, ws, 'Jadwal Piket');
                window.XLSX.writeFile(wb, `Jadwal_Piket_${new Date().toISOString().slice(0,10)}.xlsx`);
            }
        };
    }
</script>
@endpush
@endsection
