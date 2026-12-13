@extends('layouts.public')
@section('title', 'Galeri Foto — ' . ($dashboard['namaOrganisasi'] ?? 'Kurma'))

@section('content')
@php
    $galeri = $dashboard['fotoGaleri'] ?? [];
    $aktivitas = $dashboard['fotoAktivitas'] ?? [];
    $banner = $dashboard['fotoBanner'] ?? [];
@endphp
<div class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 py-8 sm:py-10"
     x-data="guestGaleri(@js($galeri), @js($aktivitas), @js($banner))"
     @keydown.window.escape="lightbox = null"
     @keydown.window.arrow-left="if (lightbox) prev()"
     @keydown.window.arrow-right="if (lightbox) next()">

    <div class="glass-title-band p-5 sm:p-6 mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <span class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-600 dark:text-amber-300">Dokumentasi Kegiatan</span>
            <h1 class="font-display text-2xl sm:text-5xl font-bold tracking-[-0.03em] text-[#1A120C] dark:text-white mt-1.5">Galeri Foto Kurma</h1>
        </div>

        <div class="inline-flex p-1 rounded-xl bg-[#F3EFE6] dark:bg-[#1B1F1B] border border-[#E5DFD3] dark:border-[#2A2F2A]">
            <template x-for="t in tabs" :key="t.key">
                <button type="button" @click="tab = t.key"
                        :class="tab === t.key ? 'bg-white dark:bg-[#282E28] text-[#181A18] dark:text-white shadow-xs' : 'text-[#595F59] dark:text-zinc-400'"
                        class="px-4 py-1.5 rounded-lg text-xs font-semibold transition-all">
                    <span x-text="t.label"></span>
                    <span class="ml-1 opacity-60" x-text="'(' + t.items.length + ')'"></span>
                </button>
            </template>
        </div>
    </div>

    <template x-if="activeItems.length === 0">
        <div class="surface-card p-16 text-center space-y-2">
            <i data-lucide="image" class="w-8 h-8 text-[#9AA09A] mx-auto"></i>
            <p class="text-sm font-semibold text-[#4E544E] dark:text-zinc-300">Belum ada foto pada kategori ini</p>
            <p class="text-xs text-[#6C726C]">Foto yang diunggah melalui panel panitia/admin akan tampil di sini.</p>
        </div>
    </template>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4" x-show="activeItems.length > 0">
        <template x-for="(f, i) in activeItems" :key="i">
            <button type="button" @click="open(i)" class="surface-card overflow-hidden text-left group cursor-pointer">
                <div class="aspect-square bg-[#F3EFE6] dark:bg-[#1E221E] overflow-hidden">
                    <img :src="f.url" :alt="f.title || 'Foto'" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                </div>
                <div class="p-3.5" x-show="f.title || f.desc">
                    <p class="text-sm font-semibold text-[#181A18] dark:text-white truncate" x-text="f.title"></p>
                    <p class="text-xs text-[#6C726C] dark:text-zinc-400 line-clamp-2 mt-0.5" x-text="f.desc"></p>
                </div>
            </button>
        </template>
    </div>

    {{-- Lightbox --}}
    <div x-show="lightbox !== null" x-transition.opacity style="display:none"
         @click="lightbox = null"
         class="fixed inset-0 z-50 bg-black/92 flex flex-col items-center justify-center p-4">
        <button type="button" @click="lightbox = null" class="absolute top-5 right-5 w-10 h-10 rounded-full bg-white/10 text-white flex items-center justify-center hover:bg-white/20">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>

        <div class="relative max-w-4xl w-full flex items-center justify-center" @click.stop>
            <button type="button" x-show="activeItems.length > 1" @click="prev()" class="absolute left-2 sm:-left-12 w-10 h-10 rounded-full bg-white/15 text-white flex items-center justify-center hover:bg-white/25">
                <i data-lucide="chevron-left" class="w-5 h-5"></i>
            </button>
            <img :src="currentPhoto?.url" class="max-h-[76vh] max-w-full rounded-2xl object-contain">
            <button type="button" x-show="activeItems.length > 1" @click="next()" class="absolute right-2 sm:-right-12 w-10 h-10 rounded-full bg-white/15 text-white flex items-center justify-center hover:bg-white/25">
                <i data-lucide="chevron-right" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="mt-4 text-center text-white max-w-lg" @click.stop x-show="currentPhoto?.title || currentPhoto?.desc">
            <p class="font-semibold text-sm" x-text="currentPhoto?.title"></p>
            <p class="text-xs text-white/70 mt-1" x-text="currentPhoto?.desc"></p>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function guestGaleri(galeri, aktivitas, banner) {
        return {
            tab: 'galeri',
            lightbox: null,
            tabs: [
                { key: 'galeri', label: 'Galeri', items: galeri || [] },
                { key: 'aktivitas', label: 'Aktivitas', items: aktivitas || [] },
                { key: 'banner', label: 'Banner', items: banner || [] },
            ],
            get activeItems() {
                return (this.tabs.find(t => t.key === this.tab) || { items: [] }).items;
            },
            get currentPhoto() {
                return this.lightbox === null ? null : this.activeItems[this.lightbox];
            },
            open(i) { this.lightbox = i; },
            prev() { this.lightbox = (this.lightbox - 1 + this.activeItems.length) % this.activeItems.length; },
            next() { this.lightbox = (this.lightbox + 1) % this.activeItems.length; },
        };
    }
</script>
@endpush
@endsection
