@extends('layouts.panel')
@section('title', 'Kelola Gelar Terpal — Kurma')
@section('page_title', 'Manajemen Gelar Terpal')

@section('content')
<div class="space-y-6" x-data="manageTerpal(@js($pengajianList), @js($gelarList))">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
            <template x-for="p in pengajianList" :key="p.id">
                <button type="button" @click="selectedPengajianId = p.id"
                        :class="selectedPengajianId === p.id ? 'bg-[#E07A16] text-white border-[#E07A16]' : 'surface-card'"
                        class="shrink-0 px-4 py-2 rounded-xl border text-left">
                    <p class="text-xs font-bold" x-text="p.tema"></p>
                    <p class="text-[10px] opacity-75" x-text="window.formatTanggalID(p.tanggal)"></p>
                </button>
            </template>
        </div>
        <button type="button" @click="openCreate()" class="k-btn-primary shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Plot Terpal
        </button>
    </div>

    <div class="grid md:grid-cols-2 gap-5">
        <template x-for="gt in filtered" :key="gt.id">
            <div class="surface-card p-6 space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#EFECE4] dark:border-[#262C26] pb-3">
                    <div>
                        <h3 class="text-lg font-bold" x-text="'Kelas ' + gt.kelas"></h3>
                        <p class="text-xs text-[#C2600A] dark:text-amber-400 font-semibold" x-text="gt.lokasi"></p>
                    </div>
                    <div class="flex gap-1.5">
                        <button type="button" @click="openEdit(gt)" class="k-btn-secondary !px-2.5 !py-1 !text-xs">Edit</button>
                        <button type="button" @click="hapus(gt.id)" class="k-btn-secondary !px-2.5 !py-1 !text-xs !text-red-700">Hapus</button>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div>
                        <p class="font-bold uppercase text-[#6C726C] mb-1">Pendamping</p>
                        <template x-for="(p, i) in (gt.pendamping || [])" :key="i"><p x-text="p.nama"></p></template>
                    </div>
                    <div>
                        <p class="font-bold uppercase text-[#6C726C] mb-1">Pembimbing</p>
                        <template x-for="(p, i) in (gt.pembimbing || [])" :key="i"><p x-text="p.nama"></p></template>
                    </div>
                    <div>
                        <p class="font-bold uppercase text-[#6C726C] mb-1">Panitia</p>
                        <template x-for="(p, i) in (gt.panitia || [])" :key="i"><p x-text="p.nama + (p.jabatan ? ' (' + p.jabatan + ')' : '')"></p></template>
                    </div>
                    <div>
                        <p class="font-bold uppercase text-[#6C726C] mb-1">Petugas</p>
                        <template x-for="(p, i) in (gt.petugas || [])" :key="i"><p x-text="p.nama + (p.tugas ? ' (' + p.tugas + ')' : '')"></p></template>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Modal --}}
    <div x-show="showModal" style="display:none" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="surface-card w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden" @click.stop>
            <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex justify-between items-center">
                <h3 class="font-bold" x-text="editId ? 'Edit Gelar Terpal' : 'Tambah Plot Gelar Terpal'"></h3>
                <button type="button" @click="showModal = false">&times;</button>
            </div>
            <form @submit.prevent="save()" novalidate class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Pengajian Rujukan *</label>
                        <select x-model="form.pengajianId" required class="k-input">
                            <template x-for="p in pengajianList" :key="p.id">
                                <option :value="p.id" x-text="p.tema"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status</label>
                        <select x-model="form.status" class="k-input">
                            <option value="upcoming">Akan Datang</option>
                            <option value="ongoing">Berlangsung</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kelas *</label>
                        <input type="text" x-model="form.kelas" required placeholder="Contoh: XI IPA 1" class="k-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Lokasi Terpal *</label>
                        <input type="text" x-model="form.lokasi" required placeholder="Contoh: Serambi Utara" class="k-input">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Label Hari &amp; Tanggal</label>
                    <input type="text" x-model="form.tanggalHari" placeholder="Contoh: Ahad, 20 Desember 2026" class="k-input">
                </div>

                @foreach([['pendamping', 'Pendamping', 'jabatan', 'Jabatan'], ['pembimbing', 'Pembimbing', 'jabatan', 'Jabatan'], ['panitia', 'Panitia', 'jabatan', 'Jabatan'], ['petugas', 'Petugas', 'tugas', 'Tugas']] as [$key, $label, $subKey, $subPh])
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#6C726C] mb-1.5">{{ $label }}</p>
                    <template x-for="(item, i) in form.{{ $key }}" :key="i">
                        <div class="grid grid-cols-12 gap-2 mb-1.5">
                            <input type="text" x-model="item.nama" placeholder="Nama" class="k-input col-span-5">
                            <input type="text" x-model="item.{{ $subKey }}" placeholder="{{ $subPh }}" class="k-input col-span-6">
                            <button type="button" @click="form.{{ $key }}.splice(i, 1)" class="col-span-1 text-red-600">&times;</button>
                        </div>
                    </template>
                    <button type="button" @click="form.{{ $key }}.push({nama:'', kelas:'', jabatan:'', tugas:''})" class="k-btn-secondary !text-xs">+ {{ $label }}</button>
                </div>
                @endforeach

                <div>
                    <label class="block text-xs font-semibold mb-1">Catatan</label>
                    <textarea x-model="form.catatan" rows="2" class="k-input"></textarea>
                </div>

                <div class="pt-3 border-t border-[#EFECE4] dark:border-[#262C26] flex justify-end gap-2">
                    <button type="button" @click="showModal = false" class="k-btn-secondary">Batal</button>
                    <button type="submit" :disabled="saving" class="k-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function manageTerpal(pengajianList, gelarList) {
        const blank = (pid) => ({
            pengajianId: pid || (pengajianList[0]?.id ?? ''),
            kelas: '', lokasi: '', tanggalHari: window.formatTanggalID(new Date().toISOString()),
            catatan: '', status: 'upcoming',
            pendamping: [], pembimbing: [], panitia: [], petugas: []
        });
        return {
            pengajianList: pengajianList || [],
            gelarList: gelarList || [],
            selectedPengajianId: (pengajianList && pengajianList[0]) ? pengajianList[0].id : null,
            showModal: false, editId: null, saving: false,
            form: blank(),
            get filtered() {
                if (!this.selectedPengajianId) return this.gelarList;
                return this.gelarList.filter(g => Number(g.pengajianId) === Number(this.selectedPengajianId));
            },
            openCreate() {
                this.editId = null;
                this.form = blank(this.selectedPengajianId);
                this.showModal = true;
            },
            openEdit(gt) {
                this.editId = gt.id;
                this.form = {
                    pengajianId: gt.pengajianId,
                    kelas: gt.kelas,
                    lokasi: gt.lokasi,
                    tanggalHari: gt.tanggalHari || '',
                    catatan: gt.catatan || '',
                    status: gt.status || 'upcoming',
                    pendamping: JSON.parse(JSON.stringify(gt.pendamping || [])),
                    pembimbing: JSON.parse(JSON.stringify(gt.pembimbing || [])),
                    panitia: JSON.parse(JSON.stringify(gt.panitia || [])),
                    petugas: JSON.parse(JSON.stringify(gt.petugas || [])),
                };
                this.showModal = true;
            },
            async save() {
                this.saving = true;
                try {
                    const payload = {
                        ...this.form,
                        pengajianId: Number(this.form.pengajianId),
                        pendamping: this.form.pendamping.filter(x => x.nama),
                        pembimbing: this.form.pembimbing.filter(x => x.nama),
                        panitia: this.form.panitia.filter(x => x.nama),
                        petugas: this.form.petugas.filter(x => x.nama),
                    };
                    if (this.editId) {
                        const res = await window.kurmaApi('PUT', `/gelar-terpal/${this.editId}`, payload);
                        this.gelarList = this.gelarList.map(x => x.id === res.id ? res : x);
                        window.kurmaToast('Gelar Terpal diperbarui.');
                    } else {
                        const res = await window.kurmaApi('POST', '/gelar-terpal', payload);
                        this.gelarList.unshift(res);
                        window.kurmaToast('Gelar Terpal ditambahkan.');
                    }
                    this.showModal = false;
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                } finally { this.saving = false; }
            },
            async hapus(id) {
                if (!confirm('Hapus data Gelar Terpal ini?')) return;
                try {
                    await window.kurmaApi('DELETE', `/gelar-terpal/${id}`);
                    this.gelarList = this.gelarList.filter(x => x.id !== id);
                    window.kurmaToast('Data dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            }
        };
    }
</script>
@endpush
@endsection
