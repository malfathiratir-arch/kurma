@extends('layouts.panel')
@section('title', 'Pengaturan Sistem — Kurma')
@section('page_title', 'Pengaturan Sistem & Moderasi')

@section('content')
<div class="space-y-6" x-data="adminSettings(@js($dashboard), @js($masukanList))">
    {{-- Feature Toggles --}}
    <div class="grid sm:grid-cols-2 gap-4">
        <div class="surface-card p-5 flex items-center justify-between gap-4">
            <div>
                <p class="font-bold text-sm" x-text="dash.registerTerbuka ? 'Pendaftaran Ketua Kelas: Dibuka' : 'Pendaftaran Ketua Kelas: Ditutup'"></p>
                <p class="text-xs text-[#6C726C] mt-0.5">Izinkan registrasi mandiri di halaman /register</p>
            </div>
            <button type="button" @click="toggleRegister()" class="k-btn-primary !text-xs shrink-0"
                    x-text="dash.registerTerbuka ? 'Tutup' : 'Buka'"></button>
        </div>
        <div class="surface-card p-5 flex items-center justify-between gap-4">
            <div>
                <p class="font-bold text-sm" x-text="dash.showMasukan ? 'Kotak Aspirasi Publik: Aktif' : 'Kotak Aspirasi Publik: Nonaktif'"></p>
                <p class="text-xs text-[#6C726C] mt-0.5">Tampilkan formulir masukan di beranda</p>
            </div>
            <button type="button" @click="toggleMasukan()" class="k-btn-secondary !text-xs shrink-0"
                    x-text="dash.showMasukan ? 'Matikan' : 'Aktifkan'"></button>
        </div>
    </div>

    {{-- Profil Organisasi --}}
    <div class="surface-card p-6 space-y-4">
        <h2 class="font-bold text-base">Profil &amp; Kontak Organisasi</h2>
        <form @submit.prevent="saveInfo()" class="space-y-4">
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Organisasi</label>
                    <input type="text" x-model="info.namaOrganisasi" class="k-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Motto</label>
                    <input type="text" x-model="info.motto" class="k-input">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Deskripsi Singkat</label>
                <textarea x-model="info.deskripsi" rows="2" class="k-input"></textarea>
            </div>
            <div class="grid sm:grid-cols-4 gap-3">
                <input type="email" x-model="info.kontakInfo.email" placeholder="Email" class="k-input">
                <input type="text" x-model="info.kontakInfo.telepon" placeholder="Telepon / WA" class="k-input">
                <input type="text" x-model="info.kontakInfo.instagram" placeholder="Instagram" class="k-input">
                <input type="text" x-model="info.kontakInfo.alamat" placeholder="Alamat Sekretariat" class="k-input">
            </div>
            <div class="flex justify-end">
                <button type="submit" :disabled="saving" class="k-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    {{-- Moderasi Masukan --}}
    <div class="surface-card overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex justify-between items-center">
            <h2 class="font-bold text-sm">Moderasi Masukan &amp; Aspirasi (<span x-text="masukan.length"></span>)</h2>
            <a href="/admin/organisasi" class="text-xs font-semibold text-[#144534] dark:text-emerald-400">Kelola Galeri di Menu Foto &rarr;</a>
        </div>
        <div class="divide-y divide-[#EFECE4] dark:divide-[#262C26]">
            <template x-if="masukan.length === 0">
                <div class="p-8 text-center text-xs text-[#6C726C]">Belum ada masukan masuk.</div>
            </template>
            <template x-for="m in masukan" :key="m.id">
                <div class="p-4 px-6 flex items-start justify-between gap-4 text-sm">
                    <div>
                        <p class="font-semibold text-xs" x-text="m.nama + ' (' + m.rombel + ')'"></p>
                        <p class="text-[#4E544E] dark:text-zinc-300 mt-1" x-text="m.masukan"></p>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <button type="button" @click="toggleVis(m)" class="k-btn-secondary !px-2.5 !py-1 !text-xs" x-text="m.isVisible ? 'Sembunyikan' : 'Tampilkan'"></button>
                        <button type="button" @click="delMasukan(m.id)" class="k-btn-secondary !px-2.5 !py-1 !text-xs !text-red-700">Hapus</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Galeri Upload Cepat --}}
    @include('panel.manage-foto-partial')
</div>

@push('scripts')
<script>
    function adminSettings(dash, masukanList) {
        return {
            dash: dash || {},
            masukan: masukanList || [],
            saving: false,
            info: {
                namaOrganisasi: dash?.namaOrganisasi || 'Organisasi Kurma',
                motto: dash?.motto || '',
                deskripsi: dash?.deskripsi || '',
                kontakInfo: {
                    email: dash?.kontakInfo?.email || '',
                    telepon: dash?.kontakInfo?.telepon || '',
                    instagram: dash?.kontakInfo?.instagram || '',
                    alamat: dash?.kontakInfo?.alamat || '',
                }
            },
            async toggleRegister() {
                try {
                    const res = await window.kurmaApi('PATCH', '/dashboard/toggle-register');
                    this.dash.registerTerbuka = res.registerTerbuka;
                    window.kurmaToast(res.message);
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            async toggleMasukan() {
                try {
                    const res = await window.kurmaApi('PATCH', '/dashboard/toggle-masukan');
                    this.dash.showMasukan = res.showMasukan;
                    window.kurmaToast(res.message);
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            async saveInfo() {
                this.saving = true;
                try {
                    this.dash = await window.kurmaApi('PUT', '/dashboard', this.info);
                    window.kurmaToast('Profil organisasi disimpan.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
                finally { this.saving = false; }
            },
            async toggleVis(m) {
                try {
                    const updated = await window.kurmaApi('PATCH', `/masukan/${m.id}/toggle`);
                    m.isVisible = updated.isVisible;
                    window.kurmaToast('Visibilitas diperbarui.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            async delMasukan(id) {
                if (!confirm('Hapus masukan ini?')) return;
                try {
                    await window.kurmaApi('DELETE', `/masukan/${id}`);
                    this.masukan = this.masukan.filter(x => x.id !== id);
                    window.kurmaToast('Masukan dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            }
        };
    }
</script>
@endpush
@endsection
