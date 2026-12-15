@extends('layouts.public')
@section('title', 'Galeri Kegiatan — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

@section('content')
@php
    $galeri = $dashboard['fotoGaleri'] ?? [];
    $aktivitas = $dashboard['fotoAktivitas'] ?? [];
    $banner = $dashboard['fotoBanner'] ?? [];
@endphp

<div x-data="guestGaleri(@js($galeri), @js($aktivitas), @js($banner))"
     @keydown.window.escape="lightbox = null"
     @keydown.window.arrow-left="if (lightbox !== null) prev()"
     @keydown.window.arrow-right="if (lightbox !== null) next()">

    <section class="page-header">
        <div class="container page-header-row">
            <div class="stack-2">
                <h1>Galeri Kegiatan</h1>
                <p class="caption prose">Dokumentasi foto kegiatan organisasi dan pengajian.</p>
            </div>

            <div class="btn-row" role="tablist" aria-label="Kategori galeri foto">
                <template x-for="t in tabs" :key="t.key">
                    <button type="button"
                            role="tab"
                            class="btn-secondary"
                            :aria-selected="(tab === t.key).toString()"
                            :aria-pressed="(tab === t.key).toString()"
                            @click="tab = t.key; lightbox = null">
                        <span x-text="t.label + ' (' + t.items.length + ')'"></span>
                    </button>
                </template>
            </div>
        </div>
    </section>

    <section class="page-section" data-block aria-labelledby="heading-daftar-foto">
        <div class="container">
            <h2 id="heading-daftar-foto" class="sr-only">Daftar foto</h2>

            <template x-if="activeItems.length === 0">
                <p class="empty-state">Belum ada foto pada kategori ini.</p>
            </template>

            <div class="photo-grid" x-show="activeItems.length > 0">
                <template x-for="(f, i) in activeItems" :key="i">
                    <button type="button" @click="open(i)" class="photo-tile">
                        <img :src="f.url" :alt="f.title || 'Dokumentasi kegiatan'" loading="lazy">
                        <div style="padding: var(--sp-3);" class="stack-1" x-show="f.title || f.desc">
                            <p class="fw-600" x-text="f.title"></p>
                            <p class="caption" x-show="f.desc" x-text="f.desc"></p>
                        </div>
                    </button>
                </template>
            </div>
        </div>
    </section>

    {{-- Lightbox --}}
    <div x-show="lightbox !== null" x-cloak class="lightbox" role="dialog" aria-modal="true" aria-label="Pratinjau foto" @click="lightbox = null">
        <div class="btn-row" @click.stop>
            <button type="button" class="btn-secondary" x-show="activeItems.length > 1" @click="prev()">Foto sebelumnya</button>
            <button type="button" class="btn-secondary" x-show="activeItems.length > 1" @click="next()">Foto berikutnya</button>
            <button type="button" class="btn-primary" @click="lightbox = null">Tutup pratinjau</button>
        </div>

        <img :src="currentPhoto?.url" :alt="currentPhoto?.title || 'Foto kegiatan'" @click.stop>

        <div style="text-align: center; max-width: var(--measure);" @click.stop x-show="currentPhoto?.title || currentPhoto?.desc">
            <p class="fw-600" x-text="currentPhoto?.title"></p>
            <p style="font-size: var(--fs-caption);" x-show="currentPhoto?.desc" x-text="currentPhoto?.desc"></p>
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
