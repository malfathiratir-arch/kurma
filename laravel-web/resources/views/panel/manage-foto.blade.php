@extends('layouts.panel')
@section('title', 'Kelola Foto — Kurma')
@section('page_title', 'Kelola Foto & Galeri')

@section('content')
<div class="space-y-6" x-data="fotoManager(@js($dashboard))">
    @foreach([
        ['key' => 'banner', 'endpoint' => 'foto-banner', 'field' => 'fotoBanner', 'title' => 'Foto Banner Beranda'],
        ['key' => 'galeri', 'endpoint' => 'foto-galeri', 'field' => 'fotoGaleri', 'title' => 'Koleksi Galeri'],
        ['key' => 'aktivitas', 'endpoint' => 'foto-aktivitas', 'field' => 'fotoAktivitas', 'title' => 'Dokumentasi Aktivitas'],
    ] as $sec)
    <div class="surface-card overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex items-center justify-between">
            <h2 class="font-bold text-sm">{{ $sec['title'] }}</h2>
            <span class="text-xs text-[#6C726C]" x-text="(dash.{{ $sec['field'] }} || []).length + ' foto'"></span>
        </div>

        <form @submit.prevent="upload('{{ $sec['key'] }}', '{{ $sec['endpoint'] }}', $refs.file_{{ $sec['key'] }})"
              class="p-6 bg-[#FBF9F5] dark:bg-[#141714] border-b border-[#EFECE4] dark:border-[#262C26] grid sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold mb-1">Pilih Gambar</label>
                <input type="file" accept="image/*" x-ref="file_{{ $sec['key'] }}" required class="k-input !py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Judul</label>
                <input type="text" x-model="forms.{{ $sec['key'] }}.title" placeholder="Judul foto" class="k-input">
            </div>
            <div class="flex gap-2">
                <input type="text" x-model="forms.{{ $sec['key'] }}.desc" placeholder="Deskripsi singkat" class="k-input flex-1">
                <button type="submit" :disabled="uploading === '{{ $sec['key'] }}'" class="k-btn-primary shrink-0">
                    <span x-text="uploading === '{{ $sec['key'] }}' ? '...' : 'Upload'"></span>
                </button>
            </div>
        </form>

        <div class="p-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4" x-show="(dash.{{ $sec['field'] }} || []).length > 0">
                <template x-for="f in (dash.{{ $sec['field'] }} || [])" :key="f.id">
                    <div class="surface-card overflow-hidden group relative">
                        <div class="aspect-video bg-[#F3EFE6]">
                            <img :src="f.url" class="w-full h-full object-cover">
                        </div>
                        <button type="button" @click="hapusFoto(f.id)" class="absolute top-2 right-2 w-7 h-7 rounded-full bg-red-600/90 text-white text-xs opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity flex items-center justify-center shadow-md cursor-pointer">&times;</button>
                        <div class="p-2.5" x-show="f.title || f.desc">
                            <p class="text-xs font-semibold truncate" x-text="f.title"></p>
                            <p class="text-[11px] text-[#6C726C] truncate" x-text="f.desc"></p>
                        </div>
                    </div>
                </template>
            </div>
            <p class="text-xs text-[#6C726C] text-center py-6" x-show="(dash.{{ $sec['field'] }} || []).length === 0">Belum ada foto tersimpan.</p>
        </div>
    </div>
    @endforeach
</div>

@push('scripts')
<script>
    function fotoManager(initial) {
        return {
            dash: initial || { fotoBanner: [], fotoGaleri: [], fotoAktivitas: [] },
            uploading: null,
            forms: {
                banner: { title: '', desc: '' },
                galeri: { title: '', desc: '' },
                aktivitas: { title: '', desc: '' },
            },
            async upload(key, endpoint, inputEl) {
                const file = inputEl?.files?.[0];
                if (!file) return;
                this.uploading = key;
                try {
                    const fd = new FormData();
                    fd.append('foto', file);
                    fd.append('title', this.forms[key].title || '');
                    fd.append('desc', this.forms[key].desc || '');
                    this.dash = await window.kurmaApi('POST', `/upload/dashboard/${endpoint}`, fd);
                    this.forms[key] = { title: '', desc: '' };
                    inputEl.value = '';
                    window.kurmaToast('Foto berhasil diunggah.');
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                } finally { this.uploading = null; }
            },
            async hapusFoto(id) {
                if (!confirm('Hapus foto ini?')) return;
                try {
                    this.dash = await window.kurmaApi('DELETE', '/dashboard/foto', { id });
                    window.kurmaToast('Foto dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            }
        };
    }
</script>
@endpush
@endsection
