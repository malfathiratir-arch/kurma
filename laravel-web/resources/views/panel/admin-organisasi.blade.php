@extends('layouts.panel')
@section('title', 'Struktur & Dakwah — Kurma')
@section('page_title', 'Struktur Organisasi & Materi Dakwah')

@section('content')
<div class="space-y-10" x-data="adminOrganisasi(@js($pengurusList), @js($dakwahList))">
    {{-- Struktur Pengurus --}}
    <section class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 surface-card p-6 space-y-4">
            <h2 class="font-bold text-base" x-text="editPgId ? 'Edit Personil Organisasi' : 'Tambah Pengurus / Anggota Kurma'"></h2>
            <form @submit.prevent="savePengurus()" class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Lengkap *</label>
                    <input type="text" x-model="pgForm.nama" required placeholder="Contoh: Muhammad Al-Fathir" class="k-input">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tingkatan / Bagian *</label>
                        <select x-model="pgForm.divisi" class="k-input">
                            <option value="ketua">Ketua Kurma</option>
                            <option value="wakil">Wakil Kurma</option>
                            <option value="media">Bagian Media</option>
                            <option value="pendakwah">Bagian Pendakwah</option>
                            <option value="harian">Bagian Harian</option>
                            <option value="anggota">Anggota Kurma</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Jabatan / Peran *</label>
                        <input type="text" x-model="pgForm.jabatan" required placeholder="Koordinator Media" class="k-input">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kelas (Opsional)</label>
                        <input type="text" x-model="pgForm.kelas" placeholder="XI PPLG 1" class="k-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Urutan Tampil</label>
                        <input type="number" x-model="pgForm.urutan" class="k-input">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Foto Profil (Opsional)</label>
                    <input type="file" accept="image/*" x-ref="pgFile" class="k-input !py-1.5 text-xs">
                </div>
                <div class="flex gap-2">
                    <button type="submit" :disabled="savingPg" class="k-btn-primary flex-1">Simpan Personil</button>
                    <button type="button" x-show="editPgId" @click="resetPg()" class="k-btn-secondary">Batal</button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-7 surface-card overflow-hidden">
            <div class="px-6 py-4 bg-[#F3EFE6]/60 dark:bg-[#191D1B] border-b border-[#E4E2DC] dark:border-[#262B28] flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-bold text-sm">Daftar Struktur Organisasi (<span x-text="pengurus.length"></span>)</h3>
                <select x-model="filterDivisi" class="k-input !w-auto !py-1 text-xs">
                    <option value="all">Semua Bagian</option>
                    <option value="ketua">Ketua Kurma</option>
                    <option value="wakil">Wakil Kurma</option>
                    <option value="media">Bagian Media</option>
                    <option value="pendakwah">Bagian Pendakwah</option>
                    <option value="harian">Bagian Harian</option>
                    <option value="anggota">Anggota Kurma</option>
                </select>
            </div>
            <div class="divide-y divide-[#EFECE4] dark:divide-[#262C26] max-h-[540px] overflow-y-auto">
                <template x-for="pg in filteredPengurus" :key="pg.id">
                    <div class="p-4 px-6 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <template x-if="pg.foto">
                                <img :src="pg.foto" class="w-11 h-11 rounded-xl object-cover shrink-0">
                            </template>
                            <template x-if="!pg.foto">
                                <div class="w-11 h-11 rounded-xl bg-amber-500/15 dark:bg-amber-500/15 text-[#C2600A] dark:text-amber-300 flex items-center justify-center font-bold shrink-0" x-text="(pg.nama || 'P').charAt(0)"></div>
                            </template>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-bold text-sm truncate" x-text="pg.nama"></p>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-500/10 dark:bg-zinc-800 text-[#C2600A] dark:text-amber-400" x-text="divisiLabel(pg.divisi)"></span>
                                </div>
                                <p class="text-xs text-[#6C726C] truncate" x-text="pg.jabatan + (pg.kelas ? ' · ' + pg.kelas : '') + ' · #' + pg.urutan"></p>
                            </div>
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <button type="button" @click="editPg(pg)" class="k-btn-secondary !px-2.5 !py-1 !text-xs">Edit</button>
                            <button type="button" @click="delPg(pg.id)" class="k-btn-secondary !px-2.5 !py-1 !text-xs !text-red-700">Hapus</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>

    {{-- Materi Dakwah --}}
    <section class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 surface-card p-6 space-y-4">
            <h2 class="font-bold text-base">Tambah Materi Dakwah / Kajian</h2>
            <form @submit.prevent="saveDakwah()" class="space-y-3">
                <input type="text" x-model="dkForm.judul" required placeholder="Judul kajian" class="k-input">
                <input type="text" x-model="dkForm.pemateri" placeholder="Pemateri (misal: Ust. Ali)" class="k-input">
                <input type="text" x-model="dkForm.youtubeId" placeholder="ID Video YouTube (opsional, misal: oV87CfmOTtY)" class="k-input">
                <textarea x-model="dkForm.deskripsi" required rows="3" placeholder="Ringkasan materi kajian..." class="k-input"></textarea>
                <button type="submit" :disabled="savingDk" class="k-btn-primary w-full">Terbitkan Materi</button>
            </form>
        </div>

        <div class="lg:col-span-7 surface-card overflow-hidden divide-y divide-[#EFECE4] dark:divide-[#262C26]">
            <div class="px-6 py-4 bg-[#F3EFE6]/60 dark:bg-[#1A1E1A]">
                <h3 class="font-bold text-sm">Materi Dakwah Terpublikasi (<span x-text="dakwah.length"></span>)</h3>
            </div>
            <template x-for="d in dakwah" :key="d.id">
                <div class="p-4 px-6 flex items-start justify-between gap-4">
                    <div>
                        <p class="font-bold text-sm" x-text="d.judul"></p>
                        <p class="text-xs text-[#6C726C]" x-text="(d.pemateri || 'Tim Kurma') + ' · ' + window.formatTanggalID(d.tanggal)"></p>
                        <p class="text-xs text-[#4E544E] dark:text-zinc-300 mt-1" x-text="d.deskripsi"></p>
                    </div>
                    <button type="button" @click="delDakwah(d.id)" class="text-xs text-red-600 hover:underline shrink-0">Hapus</button>
                </div>
            </template>
        </div>
    </section>
</div>

@push('scripts')
<script>
    function adminOrganisasi(pgList, dkList) {
        return {
            pengurus: pgList || [],
            dakwah: dkList || [],
            filterDivisi: 'all',
            editPgId: null,
            savingPg: false,
            savingDk: false,
            pgForm: { nama: '', jabatan: '', divisi: 'anggota', kelas: '', urutan: 0 },
            dkForm: { judul: '', pemateri: '', youtubeId: '', deskripsi: '' },
            get filteredPengurus() {
                if (this.filterDivisi === 'all') return this.pengurus;
                return this.pengurus.filter(p => (p.divisi || 'anggota') === this.filterDivisi);
            },
            divisiLabel(d) {
                const map = { ketua: 'Ketua', wakil: 'Wakil', media: 'Media', pendakwah: 'Pendakwah', harian: 'Harian', anggota: 'Anggota' };
                return map[d] || 'Anggota';
            },
            editPg(pg) {
                this.editPgId = pg.id;
                this.pgForm = {
                    nama: pg.nama,
                    jabatan: pg.jabatan,
                    divisi: pg.divisi || 'anggota',
                    kelas: pg.kelas || '',
                    urutan: pg.urutan || 0,
                };
            },
            resetPg() {
                this.editPgId = null;
                this.pgForm = { nama: '', jabatan: '', divisi: 'anggota', kelas: '', urutan: 0 };
                if (this.$refs.pgFile) this.$refs.pgFile.value = '';
            },
            async savePengurus() {
                this.savingPg = true;
                try {
                    const fd = new FormData();
                    fd.append('nama', this.pgForm.nama);
                    fd.append('jabatan', this.pgForm.jabatan);
                    fd.append('divisi', this.pgForm.divisi);
                    fd.append('kelas', this.pgForm.kelas || '');
                    fd.append('urutan', String(this.pgForm.urutan || 0));
                    const file = this.$refs.pgFile?.files?.[0];
                    if (file) fd.append('foto', file);
                    if (this.editPgId) {
                        const updated = await window.kurmaApi('POST', `/upload/pengurus/${this.editPgId}`, fd);
                        this.pengurus = this.pengurus.map(x => x.id === updated.id ? updated : x);
                        window.kurmaToast('Personil diperbarui.');
                    } else {
                        const created = await window.kurmaApi('POST', '/upload/pengurus', fd);
                        this.pengurus.push(created);
                        window.kurmaToast('Personil ditambahkan.');
                    }
                    this.resetPg();
                } catch (err) { window.kurmaToast(err.message, 'error'); }
                finally { this.savingPg = false; }
            },
            async delPg(id) {
                if (!confirm('Hapus personil ini?')) return;
                try {
                    await window.kurmaApi('DELETE', `/pengurus/${id}`);
                    this.pengurus = this.pengurus.filter(x => x.id !== id);
                    window.kurmaToast('Personil dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            async saveDakwah() {
                this.savingDk = true;
                try {
                    const created = await window.kurmaApi('POST', '/dakwah', this.dkForm);
                    this.dakwah.unshift(created);
                    this.dkForm = { judul: '', pemateri: '', youtubeId: '', deskripsi: '' };
                    window.kurmaToast('Materi dakwah diterbitkan.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
                finally { this.savingDk = false; }
            },
            async delDakwah(id) {
                if (!confirm('Hapus materi ini?')) return;
                try {
                    await window.kurmaApi('DELETE', `/dakwah/${id}`);
                    this.dakwah = this.dakwah.filter(x => x.id !== id);
                    window.kurmaToast('Materi dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            }
        };
    }
</script>
@endpush
@endsection
