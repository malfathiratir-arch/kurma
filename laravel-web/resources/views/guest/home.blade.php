@extends('layouts.public')
@section('title', ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma') . ' — Beranda')

@section('content')
@php
    $orgName = $dashboard['namaOrganisasi'] ?? 'Organisasi Kurma';
    $motto = $dashboard['motto'] ?? 'Bersama Meraih Ridho Allah';
    $deskripsi = $dashboard['deskripsi'] ?? 'Wadah pembinaan keislaman, pengajian malam, dan kegiatan dakwah siswa.';

    $haramainScenes = [
        [
            'url' => '/media/makkah-hero.jpg',
            'label' => 'Makkah · Senja',
            'location' => 'Masjidil Haram, Makkah Al-Mukarramah',
            'caption' => 'Pelataran Ka\'bah di Waktu Maghrib',
        ],
        [
            'url' => '/media/makkah-night.jpg',
            'label' => 'Ka\'bah · Malam',
            'location' => 'Pelataran Mataf, Masjidil Haram',
            'caption' => 'Ketenangan Malam di Tanah Suci',
        ],
        [
            'url' => '/media/madinah-courtyard.jpg',
            'label' => 'Madinah · Pagi',
            'location' => 'Masjid Nabawi, Madinah Al-Munawwarah',
            'caption' => 'Pelataran Payung & Kubah Hijau',
        ],
        [
            'url' => '/media/makkah-colonnade.jpg',
            'label' => 'Serambi · Fajar',
            'location' => 'Serambi Marmer, Masjidil Haram',
            'caption' => 'Cahaya Pagi di Lorong Masjid',
        ],
    ];

    foreach (($dashboard['fotoBanner'] ?? []) as $bf) {
        if (!empty($bf['url']) && count($haramainScenes) < 6) {
            $haramainScenes[] = [
                'url' => $bf['url'],
                'label' => 'Dokumentasi',
                'location' => $bf['caption'] ?? 'Dokumentasi Kurma',
                'caption' => $bf['caption'] ?? 'Kegiatan Organisasi Kurma',
            ];
        }
    }

    $showMasukan = (bool) ($dashboard['showMasukan'] ?? true);

    $featuredPengajian = collect($pengajianList)
        ->filter(fn($p) => in_array($p['status'] ?? '', ['ongoing', 'upcoming'], true))
        ->sortBy('tanggal')
        ->first() ?? ($pengajianList[0] ?? null);
    $recentPengajian = array_slice($pengajianList, 0, 3);
@endphp

{{-- 1. Panoramic Makkah & Haramain Sunset-Obsidian Liquid Glass Hero --}}
<section class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 pt-4 pb-10 sm:pb-12"
         x-data="homeDashboard(@js($featuredPengajian), @js($pengajianList), @js($haramainScenes))">

    <div class="relative rounded-[28px] sm:rounded-[36px] overflow-hidden border border-white/15 bg-[#090706] shadow-[0_24px_64px_-24px_rgba(0,0,0,0.85)] sm:min-h-[580px] flex flex-col justify-between">
        {{-- Full-bleed Crossfade Makkah & Madinah Photography (Optical Lens Settle + Subtle Scroll Depth) --}}
        <div class="absolute inset-0 pointer-events-none kurma-hero-photo" data-scroll-media data-scroll-hero>
            <template x-for="(scene, i) in scenes" :key="i">
                <img :src="scene.url" :alt="scene.location"
                     x-show="idx === i"
                     x-transition:enter="transition ease-out duration-900"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition ease-in duration-600"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="absolute inset-0 w-full h-full object-cover object-center">
            </template>
        </div>

        {{-- Warm Sunset-Obsidian Scrim --}}
        <div class="absolute inset-0 bg-gradient-to-r from-[#0B0603]/82 via-[#120A05]/40 to-transparent"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-[#090503]/76 via-transparent to-[#090503]/22"></div>

        {{-- Top Metadata Strip --}}
        <div class="relative z-10 px-4 sm:px-8 pt-5 sm:pt-6 flex flex-wrap items-center justify-between gap-2.5" data-hero-enter="0">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full glass-haram text-white">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                <span class="text-[11px] font-semibold text-amber-300">{{ $orgName }}</span>
                <span class="hidden sm:inline text-white/30">&middot;</span>
                <span class="hidden sm:inline text-[11px] text-zinc-300">{{ $dashboard['kontakInfo']['alamat'] ?? 'Masjid Al-Ikram' }}</span>
            </div>

            <div class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full glass-haram text-zinc-200 text-[11px] font-medium">
                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-amber-400 shrink-0"></i>
                <span class="truncate max-w-[200px] sm:max-w-none" x-text="scenes[idx]?.location || 'Masjidil Haram, Makkah'"></span>
            </div>
        </div>

        {{-- Main Hero Content Grid --}}
        <div class="relative z-10 px-4 sm:px-9 pb-6 sm:pb-9 pt-8 lg:pt-14 grid lg:grid-cols-12 gap-6 lg:gap-8 items-end">
            {{-- Left Column: Bismillah + Display Headline + Command Room Finder --}}
            <div class="lg:col-span-7 space-y-5 sm:space-y-6">
                <div class="space-y-3">
                    <p class="font-arabic text-2xl sm:text-3xl text-amber-300 drop-shadow-xs" data-hero-enter="1">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
                    <h1 class="font-display text-[28px] sm:text-5xl lg:text-[52px] font-bold tracking-[-0.03em] text-white leading-[1.07]" data-hero-enter="2">
                        Jadwal Pengajian, Denah Ruang, &amp; Pusat Kegiatan.
                    </h1>
                    <p class="text-xs sm:text-[15px] text-amber-50/90 leading-relaxed max-w-xl" data-hero-enter="3">
                        {{ $deskripsi }} <span class="text-amber-300 font-semibold">“{{ $motto }}”</span>
                    </p>
                </div>

                {{-- Frosted Liquid Glass Room & Pemateri Finder --}}
                <div class="glass-haram rounded-[26px] p-4 sm:p-5 space-y-3 max-w-2xl" data-hero-enter="4" data-scroll-box data-scroll-hero data-scroll-depth="-1.05">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-bold text-white inline-flex items-center gap-2">
                            <i data-lucide="compass" class="w-4 h-4 text-amber-300"></i>
                            Cek Cepat Ruangan &amp; Pemateri
                        </span>
                        <span class="text-[10px] sm:text-[11px] font-mono text-amber-300/90" x-text="featured ? featured.tema : ''"></span>
                    </div>

                    <div class="relative">
                        <i data-lucide="search" class="w-4 h-4 text-[#7D6655] absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" x-model="quickClass"
                               placeholder="Ketik kelas, nama ustadz, atau pendamping (misal: PPLG X-1)..."
                               class="w-full bg-white/95 text-[#1A120C] placeholder:text-[#7A6A5C] border border-white/40 rounded-full pl-11 pr-4 py-2.5 text-xs sm:text-sm font-medium outline-none focus:ring-3 focus:ring-orange-400/50 transition">
                    </div>

                    <template x-if="quickMatches.length > 0">
                        <div class="grid sm:grid-cols-2 gap-2 pt-0.5">
                            <template x-for="(rm, i) in quickMatches.slice(0, 4)" :key="i">
                                <a href="#denah-ruangan" class="p-3.5 rounded-[20px] bg-gradient-to-br from-orange-600/90 to-amber-600/85 border border-amber-300/45 text-white space-y-1 hover:brightness-110 transition">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-extrabold font-mono text-amber-100" x-text="'Ruang ' + rm.namaRuang + ' · ' + detectFloor(rm)"></p>
                                        <span class="text-[10px] bg-black/25 px-2 py-0.5 rounded-full" x-text="pendampingTags(rm).length + ' Pdp'"></span>
                                    </div>
                                    <p class="text-xs font-bold text-white" x-text="(rm.kelas || []).join(', ')"></p>
                                    <p class="text-[10px] text-amber-100/90 truncate" x-show="rm.pemateri" x-text="'Pemateri: ' + rm.pemateri"></p>
                                </a>
                            </template>
                        </div>
                    </template>
                    <template x-if="quickClass.trim() && quickMatches.length === 0">
                        <p class="text-xs text-amber-100/80">Belum ditemukan pada jadwal aktif. Cek daftar lengkap di halaman Pengajian.</p>
                    </template>

                    <div class="flex flex-wrap gap-2 pt-0.5" data-dock data-dock-scale="1.14" data-dock-radius="140">
                        <a href="#denah-ruangan" class="kurma-dock-item k-btn-gold !py-2 !px-4 !text-xs">
                            <i data-lucide="box" class="w-3.5 h-3.5"></i> Buka Denah 2D / 3D
                        </a>
                        <a href="/pengajian" class="kurma-dock-item inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-semibold">
                            Semua Jadwal
                        </a>
                        <a href="/organisasi" class="kurma-dock-item inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-semibold">
                            Struktur
                        </a>
                        <a href="/aplikasi" class="kurma-dock-item inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-amber-500/20 hover:bg-amber-500/35 border border-amber-300/35 text-amber-200 text-xs font-semibold">
                            <i data-lucide="smartphone" class="w-3.5 h-3.5"></i> Unduh App HP
                        </a>
                    </div>
                </div>
            </div>

            {{-- Right Column --}}
            <div class="lg:col-span-5 space-y-3">
                @if($featuredPengajian)
                <div class="glass-haram rounded-[26px] p-4 sm:p-5 space-y-3.5" data-hero-enter="4" data-scroll-box data-scroll-hero data-scroll-depth="0.92">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="inline-flex items-center gap-1.5 font-mono text-[10px] font-bold uppercase tracking-[0.18em] text-amber-300">
                                <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span>
                                Agenda Terdekat
                            </span>
                            <h2 class="font-display text-lg sm:text-2xl font-bold text-white tracking-tight mt-1 leading-snug">
                                {{ $featuredPengajian['tema'] }}
                            </h2>
                            <p class="text-xs text-amber-100/80 mt-1">
                                {{ \App\Support\KurmaFormat::tanggal($featuredPengajian['tanggal'] ?? null) }} &middot; {{ $featuredPengajian['lokasi'] ?? 'Aula Utama' }}
                            </p>
                        </div>
                        <a href="/pengajian" title="Detail Agenda" class="w-8 h-8 rounded-full bg-white/10 hover:bg-orange-500/40 flex items-center justify-center text-white shrink-0 transition-colors">
                            <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                        </a>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="py-2.5 px-2 rounded-[18px] bg-white/[0.10] backdrop-blur-md border border-amber-200/25 shadow-[inset_0_1px_0_rgba(255,248,236,0.3)]">
                            <p class="text-[9px] font-bold uppercase tracking-wider text-amber-200/80">Ruang</p>
                            <p class="font-display text-lg sm:text-xl font-bold tabular-nums text-white" data-countup="{{ count($featuredPengajian['pembagianRuang'] ?? []) }}">{{ count($featuredPengajian['pembagianRuang'] ?? []) }}</p>
                        </div>
                        <div class="py-2.5 px-2 rounded-[18px] bg-white/[0.10] backdrop-blur-md border border-amber-200/25 shadow-[inset_0_1px_0_rgba(255,248,236,0.3)]">
                            <p class="text-[9px] font-bold uppercase tracking-wider text-amber-200/80">Kelas</p>
                            <p class="font-display text-lg sm:text-xl font-bold tabular-nums text-white" data-countup="{{ count($featuredPengajian['daftarKelas'] ?? []) }}">{{ count($featuredPengajian['daftarKelas'] ?? []) }}</p>
                        </div>
                        <div class="py-2.5 px-2 rounded-[18px] bg-white/[0.10] backdrop-blur-md border border-amber-200/25 shadow-[inset_0_1px_0_rgba(255,248,236,0.3)]">
                            <p class="text-[9px] font-bold uppercase tracking-wider text-amber-200/80">Sesi</p>
                            <p class="font-display text-lg sm:text-xl font-bold tabular-nums text-amber-300" data-countup="{{ count($featuredPengajian['jadwal'] ?? []) }}">{{ count($featuredPengajian['jadwal'] ?? []) }}</p>
                        </div>
                    </div>

                    @if(!empty($featuredPengajian['jadwal']))
                    <div class="space-y-1.5 pt-1 border-t border-white/10">
                        @foreach(array_slice($featuredPengajian['jadwal'], 0, 3) as $j)
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="text-amber-50/90 truncate">{{ $j['kegiatan'] }}</span>
                                <span class="font-mono text-[11px] font-bold text-amber-300 shrink-0">{{ $j['waktu'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    @endif
                </div>
                @endif

                {{-- Responsive 2x2 Mobile / 4-col Desktop Makkah & Madinah Switcher with Dock Magnification --}}
                <div class="glass-haram rounded-[22px] p-1.5 grid grid-cols-2 sm:grid-cols-4 gap-1.5" data-hero-enter="5" data-dock data-dock-scale="1.15" data-dock-radius="150" data-scroll-box data-scroll-hero data-scroll-depth="1.22">
                    <template x-for="(scene, i) in scenes.slice(0, 4)" :key="i">
                        <button type="button" @click="idx = i"
                                :class="idx === i
                                    ? 'ring-2 ring-amber-300 border-transparent opacity-100'
                                    : 'border-white/20 opacity-80 hover:opacity-100'"
                                class="kurma-dock-item relative h-12 sm:h-13 rounded-2xl overflow-hidden border cursor-pointer text-left group">
                            <img :src="scene.url" :alt="scene.label" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/15 to-transparent"></div>
                            <span class="absolute bottom-1 left-1.5 right-1 text-[9px] font-bold text-white truncate" x-text="scene.label"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 2. Interactive 2D & 3D Room Distribution Showcase --}}
@if($featuredPengajian && !empty($featuredPengajian['pembagianRuang']))
<section id="denah-ruangan" class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 pb-12"
         x-data="{ featured: @js($featuredPengajian), spatialSource() { return this.featured; } }">
    <div class="glass-title-band px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-amber-500">Pembagian Ruangan</p>
            <h2 class="font-display text-xl sm:text-2xl font-bold tracking-tight text-[#16110D] dark:text-white mt-0.5">Peta Ruangan, Pemateri &amp; Pendamping (2D &amp; 3D)</h2>
        </div>
        <a href="/pengajian" class="k-btn-secondary !text-xs self-start sm:self-auto">
            Lihat Semua Agenda &rarr;
        </a>
    </div>

    @include('components.room-spatial-map')
</section>
@endif

{{-- Layanan & Transparansi (Full-Width Bento) --}}
<section class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 pb-12 space-y-5">
    <div class="glass-title-band px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-amber-500">Pusat Layanan</p>
            <h2 class="font-display text-xl sm:text-2xl font-bold tracking-tight text-[#16110D] dark:text-white mt-0.5">Informasi Kegiatan &amp; Transparansi Kas</h2>
        </div>
        <a href="/galeri" class="k-btn-secondary !py-1.5 !px-3.5 !text-xs self-start sm:self-auto">Galeri Dokumentasi &rarr;</a>
    </div>

    <div class="grid md:grid-cols-12 gap-5">
        {{-- Left Spotlight: Masjidil Haram Nightfall + Transparansi Kas --}}
        <a href="/uang-sumbangan" data-scroll-box data-scroll-depth="-1.1" class="md:col-span-5 relative rounded-[24px] sm:rounded-[28px] overflow-hidden border border-orange-300/25 min-h-[290px] sm:min-h-[348px] p-5 sm:p-6 flex flex-col justify-between group shadow-[0_24px_56px_-22px_rgba(0,0,0,0.65)]">
            <img src="/media/makkah-night.jpg" alt="Masjidil Haram Makkah Malam Hari" data-scroll-media
                 class="absolute inset-0 w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-[#0B0603]/88 via-[#120A05]/42 to-[#0B0603]/20"></div>

            <div class="relative z-10 flex items-center justify-between">
                <span class="px-3.5 py-1 rounded-full glass-haram font-mono text-[10px] font-bold uppercase tracking-[0.18em] text-amber-300">
                    Transparansi Kas
                </span>
                <span class="w-9 h-9 rounded-full glass-haram flex items-center justify-center text-white group-hover:bg-orange-500 group-hover:text-white transition-colors">
                    <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                </span>
            </div>

            <div class="relative z-10 glass-haram rounded-[22px] p-4 sm:p-5 space-y-3">
                <div>
                    <p class="text-xs text-amber-100/80">Total Sumbangan &amp; Infaq Terkumpul</p>
                    <p class="font-display text-3xl sm:text-4xl font-bold tabular-nums tracking-[-0.03em] text-white mt-1" data-countup="{{ (int) $totalSumbangan }}" data-countup-format="rupiah">{{ \App\Support\KurmaFormat::rupiah($totalSumbangan) }}</p>
                </div>
                <div class="flex items-center justify-between text-xs text-amber-100/75 pt-3 border-t border-white/15">
                    <span>Infaq &middot; Takziah &middot; Acara</span>
                    <span class="text-amber-300 font-bold">Buka Laporan &rarr;</span>
                </div>
            </div>
        </a>

        {{-- Right 7 Columns --}}
        <div class="md:col-span-7 flex flex-col gap-5">
            <div class="grid sm:grid-cols-2 gap-5">
                {{-- Makkah Colonnade -> Dakwah & Al-Quran --}}
                <a href="/dakwah" data-scroll-box data-scroll-depth="0.78" class="relative rounded-[24px] overflow-hidden border border-orange-300/25 min-h-[190px] sm:min-h-[200px] p-4 flex flex-col justify-between group shadow-[0_20px_46px_-20px_rgba(0,0,0,0.6)]">
                    <img src="/media/makkah-colonnade.jpg" alt="Serambi Marmer Masjidil Haram" data-scroll-media
                         class="absolute inset-0 w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#0B0603]/85 via-[#120A05]/35 to-black/15"></div>
                    <div class="relative z-10 flex items-center justify-between">
                        <span class="px-3 py-1 rounded-full glass-haram font-arabic text-base text-amber-300">وَقُل رَّبِّ زِدْنِي عِلْمًا</span>
                        <span class="w-8 h-8 rounded-full glass-haram flex items-center justify-center text-amber-300"><i data-lucide="book-open-text" class="w-3.5 h-3.5"></i></span>
                    </div>
                    <div class="relative z-10 glass-haram rounded-2xl p-3.5">
                        <p class="font-display text-base font-bold text-white leading-snug">Dakwah &amp; Al-Quran 30 Juz</p>
                        <p class="text-[11px] text-amber-100/80 mt-0.5">Mushaf digital, terjemahan, &amp; materi kajian</p>
                    </div>
                </a>

                {{-- Madinah Courtyard -> Struktur Kepengurusan --}}
                <a href="/organisasi" data-scroll-box data-scroll-depth="1.22" class="relative rounded-[24px] overflow-hidden border border-orange-300/25 min-h-[190px] sm:min-h-[200px] p-4 flex flex-col justify-between group shadow-[0_20px_46px_-20px_rgba(0,0,0,0.6)]">
                    <img src="/media/madinah-courtyard.jpg" alt="Pelataran Masjid Nabawi Madinah" data-scroll-media
                         class="absolute inset-0 w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#0B0603]/85 via-[#120A05]/35 to-black/15"></div>
                    <div class="relative z-10 flex items-center justify-between">
                        <span class="px-3 py-1 rounded-full glass-haram font-mono text-[9px] font-bold uppercase tracking-wider text-amber-300">6 Tingkat</span>
                        <span class="w-8 h-8 rounded-full glass-haram flex items-center justify-center text-amber-300"><i data-lucide="building-2" class="w-3.5 h-3.5"></i></span>
                    </div>
                    <div class="relative z-10 glass-haram rounded-2xl p-3.5">
                        <p class="font-display text-base font-bold text-white leading-snug">Struktur Organisasi Kurma</p>
                        <p class="text-[11px] text-amber-100/80 mt-0.5">Ketua &middot; Wakil &middot; Media &middot; Pendakwah &middot; Harian</p>
                    </div>
                </a>
            </div>

            {{-- 4 Crisp Operational Metric Cards --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-3.5">
                <a href="/pengajian" class="surface-card p-4 flex flex-col justify-between hover:border-orange-400 transition-colors">
                    <div class="w-8 h-8 rounded-xl bg-orange-500/15 border border-orange-400/25 text-orange-600 dark:text-amber-300 flex items-center justify-center">
                        <i data-lucide="calendar-days" class="w-4 h-4"></i>
                    </div>
                    <div class="mt-4">
                        <p class="font-display text-2xl font-bold tabular-nums text-[#1A120C] dark:text-white" data-countup="{{ (int) $totalPengajian }}">{{ $totalPengajian }}</p>
                        <p class="text-xs font-bold mt-0.5">Pengajian</p>
                    </div>
                </a>

                <a href="/terpal" class="surface-card p-4 flex flex-col justify-between hover:border-orange-400 transition-colors">
                    <div class="w-8 h-8 rounded-xl bg-amber-500/15 border border-amber-400/25 text-amber-700 dark:text-amber-300 flex items-center justify-center">
                        <i data-lucide="tent" class="w-4 h-4"></i>
                    </div>
                    <div class="mt-4">
                        <p class="font-display text-2xl font-bold tabular-nums text-[#1A120C] dark:text-white" data-countup="{{ (int) $totalTerpal }}">{{ $totalTerpal }}</p>
                        <p class="text-xs font-bold mt-0.5">Gelar Terpal</p>
                    </div>
                </a>

                <a href="/absen" class="surface-card p-4 flex flex-col justify-between hover:border-orange-400 transition-colors">
                    <div class="w-8 h-8 rounded-xl bg-orange-500/15 border border-orange-400/25 text-orange-600 dark:text-orange-300 flex items-center justify-center">
                        <i data-lucide="user-check" class="w-4 h-4"></i>
                    </div>
                    <div class="mt-4">
                        <p class="font-display text-2xl font-bold tabular-nums text-[#1A120C] dark:text-white" data-countup="{{ (int) $totalSiswa }}">{{ $totalSiswa }}</p>
                        <p class="text-xs font-bold mt-0.5">Absensi</p>
                    </div>
                </a>

                <a href="/piket" class="surface-card p-4 flex flex-col justify-between hover:border-orange-400 transition-colors">
                    <div class="w-8 h-8 rounded-xl bg-amber-500/15 border border-amber-400/25 text-amber-700 dark:text-amber-300 flex items-center justify-center">
                        <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                    </div>
                    <div class="mt-4">
                        <p class="font-display text-base font-bold text-orange-600 dark:text-amber-300">Al-Ikram</p>
                        <p class="text-xs font-bold mt-0.5">Piket Masjid</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

{{-- 4. Agenda Terkini & Kotak Masukan --}}
<section class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 pb-14 grid lg:grid-cols-12 gap-5 sm:gap-6">
    <div class="lg:col-span-6 surface-card overflow-hidden">
        <div class="px-5 sm:px-6 py-4 border-b border-black/10 dark:border-orange-400/15 flex items-center justify-between">
            <h3 class="font-display font-bold text-base">Agenda Pengajian Terkini</h3>
            <a href="/pengajian" class="text-xs font-bold text-orange-600 dark:text-amber-300 hover:underline">Semua &rarr;</a>
        </div>
        <div class="divide-y divide-black/10 dark:divide-white/10">
            @forelse($recentPengajian as $p)
                <a href="/pengajian" class="px-5 sm:px-6 py-4 flex items-center justify-between gap-4 hover:bg-orange-500/8 transition-colors">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ \App\Support\KurmaFormat::statusClass($p['status'] ?? '') }}">{{ \App\Support\KurmaFormat::statusLabel($p['status'] ?? '') }}</span>
                            <span class="text-xs text-[#6B5748] dark:text-zinc-400">{{ \App\Support\KurmaFormat::tanggalPendek($p['tanggal'] ?? null) }}</span>
                        </div>
                        <p class="font-bold text-sm mt-1 truncate">{{ $p['tema'] }}</p>
                        <p class="text-xs text-[#6B5748] dark:text-zinc-400 mt-0.5">{{ $p['lokasi'] }} &middot; {{ count($p['pembagianRuang'] ?? []) }} ruang</p>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-amber-400 shrink-0"></i>
                </a>
            @empty
                <div class="p-10 text-center text-sm text-zinc-400">Belum ada agenda.</div>
            @endforelse
        </div>
    </div>

    @if($showMasukan)
    <div class="lg:col-span-6 surface-card p-5 sm:p-6 space-y-4" x-data="masukanForm(@js($masukanList))">
        <div>
            <p class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-600 dark:text-amber-300">Suara Jamaah</p>
            <h3 class="font-display text-xl font-bold mt-0.5">Kotak Masukan Kurma</h3>
        </div>
        <form @submit.prevent="submit()" class="space-y-3">
            <div class="grid sm:grid-cols-2 gap-2.5">
                <input type="text" x-model="form.nama" required placeholder="Nama lengkap" class="k-input">
                <input type="text" x-model="form.rombel" required placeholder="Rombel (X PPLG 1)" class="k-input">
            </div>
            <textarea x-model="form.masukan" required rows="2" placeholder="Sampaikan saran untuk kegiatan pengajian..." class="k-input"></textarea>
            <button type="submit" :disabled="sending" class="k-btn-primary !text-xs">
                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                <span x-text="sending ? 'Mengirim...' : 'Kirim Masukan'"></span>
            </button>
        </form>

        <div class="grid sm:grid-cols-2 gap-2.5 pt-2" x-show="items.length > 0">
            <template x-for="m in items.slice(0, 2)" :key="m.id">
                <div class="p-3 rounded-xl surface-muted text-xs space-y-1">
                    <p class="text-[#1A120C] dark:text-amber-50 line-clamp-2">“<span x-text="m.masukan"></span>”</p>
                    <p class="text-[10px] text-[#6B5748] dark:text-amber-300/80 font-semibold" x-text="m.nama + ' · ' + m.rombel"></p>
                </div>
            </template>
        </div>
    </div>
    @endif
</section>

@push('scripts')
<script>
    function homeDashboard(featured, allPengajian, scenes) {
        return {
            featured,
            allPengajian: allPengajian || [],
            scenes: scenes || [],
            idx: 0,
            quickClass: '',
            init() {
                if (this.scenes.length > 1) {
                    setInterval(() => { this.idx = (this.idx + 1) % this.scenes.length; }, 7500);
                }
            },
            pendampingTags(rm) {
                if (!rm) return [];
                if (Array.isArray(rm.pendampingList) && rm.pendampingList.length > 0) return rm.pendampingList;
                return String(rm.pendamping || '').split(/[,;\n]/).map(s => s.trim()).filter(Boolean);
            },
            detectFloor(rm) {
                if (rm.lantai && rm.lantai.trim()) return rm.lantai.trim();
                const m = String(rm.namaRuang || '').trim().match(/^(\d)/);
                return m ? `Lantai ${m[1]}` : 'Area Masjid';
            },
            get quickMatches() {
                const q = this.quickClass.trim().toLowerCase();
                if (!q) return [];
                const sources = this.featured ? [this.featured, ...this.allPengajian.filter(p => p.id !== this.featured.id)] : this.allPengajian;
                const hits = [];
                sources.forEach(p => {
                    (p.pembagianRuang || []).forEach(rm => {
                        const match = String(rm.namaRuang || '').toLowerCase().includes(q) ||
                            String(rm.pemateri || '').toLowerCase().includes(q) ||
                            this.pendampingTags(rm).some(pd => pd.toLowerCase().includes(q)) ||
                            (rm.kelas || []).some(c => String(c).toLowerCase().includes(q));
                        if (match) hits.push({ ...rm, _tema: p.tema });
                    });
                });
                return hits;
            }
        };
    }

    function masukanForm(initial) {
        return {
            items: initial || [],
            form: { nama: '', rombel: '', masukan: '' },
            sending: false,
            async submit() {
                this.sending = true;
                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch('/bff/public/masukan', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                        body: JSON.stringify(this.form)
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Gagal mengirim');
                    this.items.unshift(data);
                    this.form = { nama: '', rombel: '', masukan: '' };
                    window.kurmaToast('Terima kasih, masukan Anda sudah dicatat.');
                } catch (err) {
                    window.kurmaToast(err.message, 'error');
                } finally {
                    this.sending = false;
                }
            }
        };
    }
</script>
@endpush
@endsection
