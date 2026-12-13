<div class="space-y-6" x-data="{
    uploading: null,
    forms: { banner: { title: '', desc: '' }, galeri: { title: '', desc: '' }, aktivitas: { title: '', desc: '' } },
    async uploadFoto(key, endpoint, inputEl) {
        const file = inputEl?.files?.[0];
        if (!file) return;
        this.uploading = key;
        try {
            const fd = new FormData();
            fd.append('foto', file);
            fd.append('title', this.forms[key].title || '');
            fd.append('desc', this.forms[key].desc || '');
            dash = await window.kurmaApi('POST', `/upload/dashboard/${endpoint}`, fd);
            this.forms[key] = { title: '', desc: '' };
            inputEl.value = '';
            window.kurmaToast('Foto berhasil diunggah.');
        } catch (err) { window.kurmaToast(err.message, 'error'); }
        finally { this.uploading = null; }
    },
    async hapusFoto(id) {
        if (!confirm('Hapus foto ini?')) return;
        try {
            dash = await window.kurmaApi('DELETE', '/dashboard/foto', { id });
            window.kurmaToast('Foto dihapus.');
        } catch (err) { window.kurmaToast(err.message, 'error'); }
    }
}">
    @foreach([
        ['key' => 'banner', 'endpoint' => 'foto-banner', 'field' => 'fotoBanner', 'title' => 'Foto Banner Beranda'],
        ['key' => 'galeri', 'endpoint' => 'foto-galeri', 'field' => 'fotoGaleri', 'title' => 'Koleksi Galeri'],
        ['key' => 'aktivitas', 'endpoint' => 'foto-aktivitas', 'field' => 'fotoAktivitas', 'title' => 'Dokumentasi Aktivitas'],
    ] as $sec)
    <div class="surface-card overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex items-center justify-between">
            <h3 class="font-bold text-sm">{{ $sec['title'] }}</h3>
            <span class="text-xs text-[#6C726C]" x-text="(dash.{{ $sec['field'] }} || []).length + ' foto'"></span>
        </div>

        <form @submit.prevent="uploadFoto('{{ $sec['key'] }}', '{{ $sec['endpoint'] }}', $refs.file_{{ $sec['key'] }})"
              class="p-5 bg-[#FBF9F5] dark:bg-[#141714] border-b border-[#EFECE4] dark:border-[#262C26] grid sm:grid-cols-3 gap-3 items-end">
            <input type="file" accept="image/*" x-ref="file_{{ $sec['key'] }}" required class="k-input !py-1.5 text-xs">
            <input type="text" x-model="forms.{{ $sec['key'] }}.title" placeholder="Judul foto" class="k-input">
            <div class="flex gap-2">
                <input type="text" x-model="forms.{{ $sec['key'] }}.desc" placeholder="Deskripsi singkat" class="k-input flex-1">
                <button type="submit" :disabled="uploading === '{{ $sec['key'] }}'" class="k-btn-primary shrink-0">
                    <span x-text="uploading === '{{ $sec['key'] }}' ? '...' : 'Upload'"></span>
                </button>
            </div>
        </form>

        <div class="p-5">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3" x-show="(dash.{{ $sec['field'] }} || []).length > 0">
                <template x-for="f in (dash.{{ $sec['field'] }} || [])" :key="f.id">
                    <div class="surface-card overflow-hidden group relative">
                        <div class="aspect-video bg-[#F3EFE6]"><img :src="f.url" class="w-full h-full object-cover"></div>
                        <button type="button" @click="hapusFoto(f.id)" class="absolute top-2 right-2 w-7 h-7 rounded-full bg-red-600/90 text-white text-xs opacity-100 sm:opacity-0 sm:group-hover:opacity-100 flex items-center justify-center shadow-md cursor-pointer">&times;</button>
                    </div>
                </template>
            </div>
            <p class="text-xs text-[#6C726C] text-center py-4" x-show="(dash.{{ $sec['field'] }} || []).length === 0">Belum ada foto.</p>
        </div>
    </div>
    @endforeach
</div>
