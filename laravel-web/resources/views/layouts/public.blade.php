@php
    $user = session('kurma_user');
    $dash = $dashboard ?? [];
    $orgName = $dash['namaOrganisasi'] ?? 'Organisasi Kurma';
    $motto = $dash['motto'] ?? 'Bersama Meraih Ridho Allah';
    $kontak = $dash['kontakInfo'] ?? [];
    $panelUrl = match ($user['role'] ?? null) {
        'admin' => '/admin',
        'panitia' => '/panitia',
        'ketua_kelas' => '/ketua',
        default => '/login',
    };
    $layananActive = request()->is('galeri', 'uang-sumbangan', 'dakwah', 'piket', 'absen', 'aplikasi');
    $seoDesc = trim($__env->yieldContent('meta_description', $dash['deskripsi'] ?? ($orgName . ' SMK Wikrama Bogor — Jadwal pengajian malam, denah ruangan 2D & 3D, struktur pengurus, absensi, gelar terpal, kas infaq, mushaf Al-Quran 30 juz, serta aplikasi Android resmi.')));
    $seoTitle = trim($__env->yieldContent('title', $orgName . ' — Portal Kegiatan'));
    $canonicalUrl = url()->current();
    $ogImage = url('/media/makkah-hero.jpg');
    $schemaOrg = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                'name' => $orgName . ' — SMK Wikrama Bogor',
                'url' => url('/'),
                'logo' => url('/media/logo-kurma.png'),
                'description' => $seoDesc,
            ],
            [
                '@type' => 'WebSite',
                'name' => $orgName,
                'url' => url('/'),
                'inLanguage' => 'id-ID',
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="keywords" content="Organisasi Kurma, Kurma Sistem, Kurma SMK Wikrama Bogor, Pengajian Malam Wikrama, Masjid Al-Ikram, Jadwal Pengajian, Aplikasi Kurma Android">
    <meta name="author" content="{{ $orgName }}">
    <meta name="robots" content="index, follow">
    @if(config('services.google.site_verification'))
        <meta name="google-site-verification" content="{{ config('services.google.site_verification') }}">
    @endif
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ $orgName }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <script type="application/ld+json">{!! json_encode($schemaOrg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <link rel="icon" type="image/png" href="/media/logo-kurma.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <script>
        (function () {
            const pref = localStorage.getItem('kurma_theme_v3');
            if (pref === 'light') {
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
            }
            const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            let entered = false;
            try { entered = sessionStorage.getItem('kurma_entered_v1') === '1'; } catch (e) {}
            const isHome = window.location.pathname === '/' || window.location.pathname === '';
            if (!reduced && (isHome || !entered)) {
                document.documentElement.classList.add('kurma-intro-active');
            }
        })();
    </script>
    <noscript><style>#kurma-intro-curtain,#kurma-page-veil{display:none!important}</style></noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen flex flex-col relative selection:bg-amber-600 selection:text-white overflow-x-hidden"
      x-data="publicShell()"
      @scroll.window="scrolled = (window.scrollY > 18)">

    {{-- Top Specular Scroll Progress Hairline --}}
    <div id="kurma-scroll-progress" aria-hidden="true"></div>

    {{-- Grand Cinematic Opening Curtain (Preloader) --}}
    <div id="kurma-intro-curtain" aria-label="Animasi Pembuka Organisasi Kurma" role="status">
        <img src="/media/makkah-hero.jpg" alt="" aria-hidden="true" class="kurma-intro-bg">
        <div class="absolute inset-0 bg-gradient-to-b from-[#090604]/78 via-[#0B0704]/68 to-[#050302]/92"></div>

        {{-- Subtle Architectural Islamic Octagram Hairline --}}
        <svg class="kurma-intro-star" viewBox="0 0 200 200" fill="none" aria-hidden="true">
            <rect x="42" y="42" width="116" height="116" stroke="#F3B34C" stroke-width="0.6" />
            <rect x="42" y="42" width="116" height="116" transform="rotate(45 100 100)" stroke="#F3B34C" stroke-width="0.6" />
            <circle cx="100" cy="100" r="82" stroke="#F3B34C" stroke-width="0.45" stroke-dasharray="2 4" />
        </svg>

        <div class="relative z-10 flex flex-col items-center text-center px-6 max-w-md w-full">
            {{-- Liquid Glass Emblem Seal + Sweeping Gold Orbital Ring --}}
            <div class="kurma-intro-emblem mb-7">
                <svg class="kurma-intro-ring" viewBox="0 0 128 128" fill="none" aria-hidden="true">
                    <circle cx="64" cy="64" r="58" stroke="rgba(255,228,185,0.16)" stroke-width="1.5" />
                    <circle id="kurma-intro-ring-stroke" cx="64" cy="64" r="58" stroke="url(#kurmaRingGrad)" stroke-width="2.2" stroke-linecap="round" stroke-dasharray="364.42" stroke-dashoffset="364.42" />
                    <defs>
                        <linearGradient id="kurmaRingGrad" x1="0" y1="0" x2="128" y2="128" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#D97706" />
                            <stop offset="55%" stop-color="#F5CB76" />
                            <stop offset="100%" stop-color="#FFF5DC" />
                        </linearGradient>
                    </defs>
                </svg>
                <div class="w-16 h-16 sm:w-18 sm:h-18 rounded-full bg-[#140D08]/90 p-2 border border-amber-400/35 flex items-center justify-center">
                    <img src="/media/logo-kurma.png" alt="{{ $orgName }}" class="w-full h-full object-contain">
                </div>
            </div>

            {{-- Calligraphic Bismillah Masked Reveal --}}
            <div class="overflow-hidden pb-1">
                <p class="kurma-intro-bismillah font-arabic text-2xl sm:text-3xl text-amber-300 drop-shadow-[0_4px_20px_rgba(243,179,76,0.4)]">
                    بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ
                </p>
            </div>

            {{-- Brand Title & Subline --}}
            <p class="kurma-intro-title font-display text-lg sm:text-2xl font-bold uppercase text-white mt-3">
                {{ $orgName }}
            </p>
            <div class="overflow-hidden mt-1.5">
                <p class="kurma-intro-sub font-mono text-[10px] sm:text-[11px] uppercase tracking-[0.22em] text-amber-200/75">
                    Masjid Al-Ikram &middot; SMK Wikrama Bogor
                </p>
            </div>

            {{-- Precision Progress Hairline + Counter --}}
            <div class="w-48 sm:w-56 mt-7 space-y-2">
                <div class="h-[2px] w-full rounded-full bg-white/12 overflow-hidden">
                    <div id="kurma-intro-bar" class="h-full w-full origin-left scale-x-0 bg-gradient-to-r from-[#D97706] via-[#F3B34C] to-[#FFF4D6]"></div>
                </div>
                <div class="flex items-center justify-between font-mono text-[10px] text-amber-200/65">
                    <span>MENYIAPKAN PORTAL</span>
                    <span id="kurma-intro-pct" class="tabular-nums font-bold text-amber-300">00%</span>
                </div>
            </div>
        </div>

        <button type="button" id="kurma-intro-skip"
                class="absolute bottom-6 right-6 z-20 px-4 py-1.5 rounded-full bg-white/[0.07] hover:bg-white/[0.15] border border-white/15 text-[11px] font-semibold text-amber-200/80 hover:text-white transition-colors cursor-pointer">
            Lewati &rarr;
        </button>
    </div>

    {{-- Crisp Page-to-Page Silk Veil --}}
    <div id="kurma-page-veil" aria-hidden="true"></div>

    {{-- Full-Screen Rotating Makkah & Arab Architecture Wallpaper Behind Smoked Glass --}}
    <div class="fixed inset-0 -z-10 pointer-events-none overflow-hidden bg-[#090706]">
        <template x-for="(bg, i) in wallpapers" :key="bg.url">
            <img :src="bg.url" :alt="bg.label"
                 x-show="bgIdx === i"
                 x-transition:enter="transition ease-out duration-1500"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-1200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="absolute inset-0 w-full h-full object-cover object-center haram-backdrop-motion">
        </template>

        <div class="dark:hidden absolute inset-0 bg-[#F6F1EA]/38"></div>
        <div class="hidden dark:block absolute inset-0 bg-gradient-to-b from-[#090604]/44 via-[#0C0805]/30 to-[#060403]/56"></div>
    </div>

    {{-- Full-Width Floating iOS-Style Glass Topbar --}}
    <div class="sticky top-0 z-40 px-3 sm:px-6 lg:px-8 pt-2.5 sm:pt-3 pb-1">
        <header class="max-w-[1680px] mx-auto liquid-nav rounded-[26px] lg:rounded-full transition-all duration-200">
            <div class="px-3.5 sm:px-5 h-14 sm:h-15 flex items-center justify-between gap-3">
                {{-- Brand --}}
                <a href="/" class="flex items-center gap-2.5 sm:gap-3 min-w-0 group">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#16100B] p-1 flex items-center justify-center overflow-hidden border border-amber-500/40 shrink-0">
                        <img src="/media/logo-kurma.png" alt="Logo Kurma" class="w-full h-full object-contain">
                    </div>
                    <div class="leading-none min-w-0">
                        <span class="font-display block text-sm sm:text-[15px] font-bold tracking-tight text-[#16110D] dark:text-white truncate">{{ $orgName }}</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-[0.14em] text-amber-700 dark:text-amber-400 mt-1 truncate">SMK Wikrama Bogor</span>
                    </div>
                </a>

                {{-- Centered Clean Capsule Navigation Tabs --}}
                <nav class="hidden lg:flex items-center gap-1 p-1 rounded-full liquid-track">
                    <a href="/"
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ request()->is('/')
                           ? 'bg-[#E07A16] text-white'
                           : 'text-[#3F2E22] dark:text-zinc-300 hover:text-[#16110D] dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/[0.07]' }}">
                        Beranda
                    </a>

                    <a href="/pengajian"
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ request()->is('pengajian')
                           ? 'bg-[#E07A16] text-white'
                           : 'text-[#3F2E22] dark:text-zinc-300 hover:text-[#16110D] dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/[0.07]' }}">
                        Pengajian &amp; Denah
                    </a>

                    <a href="/terpal"
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ request()->is('terpal')
                           ? 'bg-[#E07A16] text-white'
                           : 'text-[#3F2E22] dark:text-zinc-300 hover:text-[#16110D] dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/[0.07]' }}">
                        Gelar Terpal
                    </a>

                    <a href="/organisasi"
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ request()->is('organisasi')
                           ? 'bg-[#E07A16] text-white'
                           : 'text-[#3F2E22] dark:text-zinc-300 hover:text-[#16110D] dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/[0.07]' }}">
                        Struktur
                    </a>

                    <div class="relative" @mouseenter="layananOpen = true" @mouseleave="layananOpen = false">
                        <button type="button" @click="layananOpen = !layananOpen"
                                class="px-3.5 py-1.5 rounded-full text-xs font-semibold inline-flex items-center gap-1 transition-colors cursor-pointer {{ $layananActive
                                    ? 'bg-[#E07A16] text-white'
                                    : 'text-[#3F2E22] dark:text-zinc-300 hover:text-[#16110D] dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/[0.07]' }}">
                            Layanan
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform" :class="layananOpen ? 'rotate-180' : ''"></i>
                        </button>

                        <div x-show="layananOpen" x-transition.opacity.duration.150ms style="display:none"
                             class="absolute left-0 mt-2.5 w-72 rounded-[24px] liquid-nav p-2 z-50">
                            <a href="/piket" class="flex items-start gap-3 p-2.5 rounded-2xl hover:bg-white/10 transition-colors">
                                <div class="w-8 h-8 rounded-full bg-amber-500/15 border border-amber-500/20 text-amber-400 flex items-center justify-center shrink-0"><i data-lucide="clipboard-check" class="w-4 h-4"></i></div>
                                <div><p class="text-xs font-semibold text-[#16110D] dark:text-white">Jadwal Piket Masjid</p><p class="text-[11px] text-zinc-400">Petugas kebersihan Al-Ikram</p></div>
                            </a>
                            <a href="/absen" class="flex items-start gap-3 p-2.5 rounded-2xl hover:bg-white/10 transition-colors">
                                <div class="w-8 h-8 rounded-full bg-amber-500/15 border border-amber-500/20 text-amber-400 flex items-center justify-center shrink-0"><i data-lucide="user-check" class="w-4 h-4"></i></div>
                                <div><p class="text-xs font-semibold text-[#16110D] dark:text-white">Monitoring Absensi</p><p class="text-[11px] text-zinc-400">Rekap kehadiran siswa H1–H5</p></div>
                            </a>
                            <a href="/uang-sumbangan" class="flex items-start gap-3 p-2.5 rounded-2xl hover:bg-white/10 transition-colors">
                                <div class="w-8 h-8 rounded-full bg-amber-500/15 border border-amber-500/20 text-amber-400 flex items-center justify-center shrink-0"><i data-lucide="hand-coins" class="w-4 h-4"></i></div>
                                <div><p class="text-xs font-semibold text-[#16110D] dark:text-white">Kas Sumbangan</p><p class="text-[11px] text-zinc-400">Laporan infaq &amp; acara</p></div>
                            </a>
                            <a href="/dakwah" class="flex items-start gap-3 p-2.5 rounded-2xl hover:bg-white/10 transition-colors">
                                <div class="w-8 h-8 rounded-full bg-amber-500/15 border border-amber-500/20 text-amber-400 flex items-center justify-center shrink-0"><i data-lucide="book-open-text" class="w-4 h-4"></i></div>
                                <div><p class="text-xs font-semibold text-[#16110D] dark:text-white">Dakwah &amp; Al-Quran</p><p class="text-[11px] text-zinc-400">Mushaf 30 juz &amp; materi kajian</p></div>
                            </a>
                            <a href="/galeri" class="flex items-start gap-3 p-2.5 rounded-2xl hover:bg-white/10 transition-colors">
                                <div class="w-8 h-8 rounded-full bg-white/10 border border-white/15 text-zinc-200 flex items-center justify-center shrink-0"><i data-lucide="image" class="w-4 h-4"></i></div>
                                <div><p class="text-xs font-semibold text-[#16110D] dark:text-white">Galeri Dokumentasi</p><p class="text-[11px] text-zinc-400">Arsip foto kegiatan</p></div>
                            </a>
                            <a href="/aplikasi" class="flex items-start gap-3 p-2.5 rounded-2xl hover:bg-white/10 transition-colors">
                                <div class="w-8 h-8 rounded-full bg-amber-500/20 border border-amber-400/35 text-amber-300 flex items-center justify-center shrink-0"><i data-lucide="smartphone" class="w-4 h-4"></i></div>
                                <div><p class="text-xs font-semibold text-[#16110D] dark:text-white">Aplikasi HP (Android)</p><p class="text-[11px] text-zinc-400">Unduh APK resmi Kurma</p></div>
                            </a>
                        </div>
                    </div>
                </nav>

                {{-- Right Actions --}}
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="toggleAudio()" title="Putar/Jeda Murottal"
                            :class="audioPlaying ? 'bg-amber-500/20 border-amber-400/40 text-amber-300' : 'liquid-track text-zinc-300 hover:text-white'"
                            class="hidden sm:inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full border text-[11px] font-semibold transition-colors cursor-pointer">
                        <i data-lucide="volume-2" class="w-3.5 h-3.5 text-amber-400" x-show="audioPlaying" style="display:none"></i>
                        <i data-lucide="music" class="w-3.5 h-3.5 text-amber-400" x-show="!audioPlaying"></i>
                        <span x-text="audioPlaying ? 'Murottal On' : 'Murottal'"></span>
                    </button>

                    <button type="button" @click="nextWallpaper()" :title="'Latar: ' + wallpapers[bgIdx].label"
                            class="hidden md:inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full liquid-track text-[11px] font-semibold text-[#3F2E22] dark:text-zinc-200 hover:bg-white/10 transition-colors cursor-pointer">
                        <i data-lucide="image" class="w-3.5 h-3.5 text-amber-400"></i>
                        <span class="max-w-[96px] truncate" x-text="wallpapers[bgIdx].short"></span>
                    </button>

                    <button type="button" @click="toggleTheme()" title="Ganti Tema"
                            class="w-8 h-8 sm:w-9 sm:h-9 rounded-full liquid-track flex items-center justify-center text-[#3F2E22] dark:text-amber-300 hover:bg-white/10 transition-colors cursor-pointer">
                        <i data-lucide="moon" class="w-4 h-4" x-show="!isDark" style="display:none"></i>
                        <i data-lucide="sun" class="w-4 h-4" x-show="isDark"></i>
                    </button>

                    @if($user)
                        <a href="{{ $panelUrl }}" class="k-btn-primary !py-1.5 sm:!py-2 !px-3.5 sm:!px-4 !text-xs">
                            <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
                            <span class="hidden sm:inline">Panel Kerja</span>
                            <span class="sm:hidden">Panel</span>
                        </a>
                    @else
                        <a href="/login" class="k-btn-primary !py-1.5 sm:!py-2 !px-3.5 sm:!px-4 !text-xs">
                            Masuk
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif

                    <button type="button" @click="mobileOpen = !mobileOpen" aria-label="Menu Navigasi"
                            class="lg:hidden w-8 h-8 sm:w-9 sm:h-9 rounded-full liquid-track flex items-center justify-center text-[#16110D] dark:text-white">
                        <i data-lucide="menu" class="w-4 h-4" x-show="!mobileOpen"></i>
                        <i data-lucide="x" class="w-4 h-4" x-show="mobileOpen" style="display:none"></i>
                    </button>
                </div>
            </div>

            {{-- Mobile Nav Drawer --}}
            <div x-show="mobileOpen" x-transition.opacity style="display:none"
                 class="lg:hidden border-t border-white/10 px-3 py-3 space-y-2.5">
                <div class="grid grid-cols-2 gap-1.5 text-xs font-semibold">
                    <a href="/" @click="mobileOpen=false" class="px-3.5 py-2.5 rounded-2xl {{ request()->is('/') ? 'bg-[#E07A16] text-white' : 'bg-white/[0.06]' }}">Beranda</a>
                    <a href="/pengajian" @click="mobileOpen=false" class="px-3.5 py-2.5 rounded-2xl {{ request()->is('pengajian') ? 'bg-[#E07A16] text-white' : 'bg-white/[0.06]' }}">Pengajian &amp; Denah</a>
                    <a href="/terpal" @click="mobileOpen=false" class="px-3.5 py-2.5 rounded-2xl {{ request()->is('terpal') ? 'bg-[#E07A16] text-white' : 'bg-white/[0.06]' }}">Gelar Terpal</a>
                    <a href="/organisasi" @click="mobileOpen=false" class="px-3.5 py-2.5 rounded-2xl {{ request()->is('organisasi') ? 'bg-[#E07A16] text-white' : 'bg-white/[0.06]' }}">Struktur</a>
                    <a href="/piket" @click="mobileOpen=false" class="px-3.5 py-2.5 rounded-2xl {{ request()->is('piket') ? 'bg-[#E07A16] text-white' : 'bg-white/[0.06]' }}">Jadwal Piket</a>
                    <a href="/absen" @click="mobileOpen=false" class="px-3.5 py-2.5 rounded-2xl {{ request()->is('absen') ? 'bg-[#E07A16] text-white' : 'bg-white/[0.06]' }}">Absensi Siswa</a>
                    <a href="/uang-sumbangan" @click="mobileOpen=false" class="px-3.5 py-2.5 rounded-2xl {{ request()->is('uang-sumbangan') ? 'bg-[#E07A16] text-white' : 'bg-white/[0.06]' }}">Kas Sumbangan</a>
                    <a href="/dakwah" @click="mobileOpen=false" class="px-3.5 py-2.5 rounded-2xl {{ request()->is('dakwah') ? 'bg-[#E07A16] text-white' : 'bg-white/[0.06]' }}">Dakwah &amp; Quran</a>
                    <a href="/galeri" @click="mobileOpen=false" class="px-3.5 py-2.5 rounded-2xl {{ request()->is('galeri') ? 'bg-[#E07A16] text-white' : 'bg-white/[0.06]' }}">Galeri Foto</a>
                    <a href="/aplikasi" @click="mobileOpen=false" class="px-3.5 py-2.5 rounded-2xl {{ request()->is('aplikasi') ? 'bg-[#E07A16] text-white' : 'bg-amber-500/15 text-amber-300' }}">Unduh App HP</a>
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                    <button type="button" @click="toggleAudio()" class="py-2 px-3 rounded-full bg-white/[0.06] border border-white/10 text-xs font-semibold text-amber-300 flex items-center justify-center gap-1.5">
                        <i data-lucide="music" class="w-3.5 h-3.5"></i>
                        <span x-text="audioPlaying ? 'Jeda Murottal' : 'Putar Murottal'"></span>
                    </button>
                    <button type="button" @click="nextWallpaper()" class="py-2 px-3 rounded-full bg-white/[0.06] border border-white/10 text-xs font-semibold text-zinc-200 flex items-center justify-center gap-1.5">
                        <i data-lucide="image" class="w-3.5 h-3.5 text-amber-400"></i>
                        <span x-text="wallpapers[bgIdx].short"></span>
                    </button>
                </div>
            </div>
        </header>
    </div>

    <main id="kurma-main-stage" class="flex-1">
        @yield('content')
    </main>

    {{-- Clean Wide Institutional Footer --}}
    <footer class="relative bg-[#0A0705]/90 backdrop-blur-xl text-[#D8CEC2] border-t border-white/10 mt-14">
        <div class="max-w-[1680px] mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid md:grid-cols-12 gap-8 pb-8 border-b border-white/10">
                <div class="md:col-span-5 space-y-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-[#16100B] p-1 border border-amber-500/40">
                            <img src="/media/logo-kurma.png" alt="Logo Kurma" class="w-full h-full object-contain">
                        </div>
                        <p class="font-arabic text-2xl text-amber-300">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
                    </div>
                    <h3 class="font-display text-xl font-bold text-white tracking-tight">{{ $orgName }}</h3>
                    <p class="text-xs sm:text-sm text-[#AFA396] leading-relaxed max-w-md">{{ $dash['deskripsi'] ?? $motto }}</p>
                    <p class="text-xs font-medium text-amber-400">“{{ $motto }}”</p>
                </div>

                <div class="md:col-span-3 space-y-2.5">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-zinc-400">Navigasi</p>
                    <div class="grid grid-cols-2 gap-y-2 text-xs sm:text-sm">
                        <a href="/" class="hover:text-amber-300 transition-colors">Beranda</a>
                        <a href="/pengajian" class="hover:text-amber-300 transition-colors">Pengajian</a>
                        <a href="/terpal" class="hover:text-amber-300 transition-colors">Gelar Terpal</a>
                        <a href="/organisasi" class="hover:text-amber-300 transition-colors">Struktur</a>
                        <a href="/piket" class="hover:text-amber-300 transition-colors">Piket</a>
                        <a href="/absen" class="hover:text-amber-300 transition-colors">Absensi</a>
                        <a href="/uang-sumbangan" class="hover:text-amber-300 transition-colors">Sumbangan</a>
                        <a href="/dakwah" class="hover:text-amber-300 transition-colors">Dakwah</a>
                        <a href="/aplikasi" class="col-span-2 inline-flex items-center gap-1.5 text-amber-300 font-semibold hover:text-amber-200 transition-colors mt-1">
                            <i data-lucide="smartphone" class="w-3.5 h-3.5"></i> Unduh Aplikasi HP (APK)
                        </a>
                    </div>
                </div>

                <div class="md:col-span-4 space-y-2.5">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-zinc-400">Sekretariat &amp; Kontak</p>
                    <div class="space-y-2 text-xs sm:text-sm">
                        @if(!empty($kontak['alamat']))
                            <p class="flex items-start gap-2"><i data-lucide="map-pin" class="w-4 h-4 text-amber-400 shrink-0 mt-0.5"></i><span>{{ $kontak['alamat'] }}</span></p>
                        @endif
                        @if(!empty($kontak['email']))
                            <p class="flex items-center gap-2"><i data-lucide="mail" class="w-4 h-4 text-amber-400 shrink-0"></i><span>{{ $kontak['email'] }}</span></p>
                        @endif
                        @if(!empty($kontak['telepon']) || !empty($kontak['whatsapp']))
                            <p class="flex items-center gap-2"><i data-lucide="phone" class="w-4 h-4 text-amber-400 shrink-0"></i><span>{{ $kontak['telepon'] ?: $kontak['whatsapp'] }}</span></p>
                        @endif
                        @if(!empty($kontak['instagram']))
                            <p class="flex items-center gap-2"><i data-lucide="at-sign" class="w-4 h-4 text-amber-400 shrink-0"></i><span>{{ $kontak['instagram'] }}</span></p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-500">
                <p>&copy; {{ date('Y') }} {{ $orgName }}. Hak cipta dilindungi.</p>
                <p>Masjid Al-Ikram &middot; SMK Wikrama Bogor</p>
            </div>
        </div>
    </footer>

    <audio x-ref="audio" loop preload="none">
        <source src="/media/music/murottal.mp3" type="audio/mpeg">
    </audio>

    <div id="kurma-toast-root" class="fixed top-20 right-4 sm:right-6 z-[60] flex flex-col gap-2 pointer-events-none max-w-[calc(100vw-2rem)]"></div>

    {{-- Floating Orbital Scroll-to-Top Button --}}
    <button type="button" id="kurma-back-top" aria-label="Kembali ke atas" title="Kembali ke atas">
        <svg class="absolute inset-0 w-full h-full -rotate-90 pointer-events-none" viewBox="0 0 46 46" fill="none" aria-hidden="true">
            <circle cx="23" cy="23" r="20" stroke="rgba(255,228,190,0.12)" stroke-width="1.5" />
            <circle id="kurma-back-top-ring" cx="23" cy="23" r="20" stroke="#F3B34C" stroke-width="2" stroke-linecap="round" stroke-dasharray="125.66" stroke-dashoffset="125.66" />
        </svg>
        <i data-lucide="arrow-up" class="w-4 h-4 relative z-10"></i>
    </button>

    <script>
        function publicShell() {
            const wallpapers = [
                { url: '/media/makkah-hero.jpg', short: 'Makkah Senja', label: 'Masjidil Haram, Makkah (Senja)' },
                { url: '/media/madinah-courtyard.jpg', short: 'Madinah Pagi', label: 'Masjid Nabawi, Madinah (Pagi)' },
                { url: '/media/makkah-colonnade.jpg', short: 'Serambi Fajar', label: 'Serambi Marmer Masjidil Haram' },
                { url: '/media/makkah-night.jpg', short: 'Ka\'bah Malam', label: 'Pelataran Ka\'bah, Makkah (Malam)' },
                { url: '/media/masjid-zayed.jpg', short: 'Masjid Agung', label: 'Arsitektur Masjid Agung' },
                { url: '/media/masjid-madinah.jpg', short: 'Nabawi Senja', label: 'Pelataran Masjid Nabawi, Madinah' },
            ];
            const savedIdx = parseInt(localStorage.getItem('kurma_bg_idx') || '', 10);
            const initialIdx = Number.isInteger(savedIdx) && savedIdx >= 0 && savedIdx < wallpapers.length
                ? savedIdx
                : Math.floor(Date.now() / 120000) % wallpapers.length;

            return {
                wallpapers,
                bgIdx: initialIdx,
                scrolled: false,
                layananOpen: false,
                mobileOpen: false,
                isDark: localStorage.getItem('kurma_theme_v3') !== 'light',
                audioPlaying: false,
                init() {
                    document.documentElement.classList.toggle('dark', this.isDark);
                    setInterval(() => {
                        this.bgIdx = (this.bgIdx + 1) % this.wallpapers.length;
                        localStorage.setItem('kurma_bg_idx', String(this.bgIdx));
                    }, 120000);
                },
                nextWallpaper() {
                    this.bgIdx = (this.bgIdx + 1) % this.wallpapers.length;
                    localStorage.setItem('kurma_bg_idx', String(this.bgIdx));
                    window.kurmaToast('Latar: ' + this.wallpapers[this.bgIdx].label);
                },
                toggleTheme() {
                    this.isDark = !this.isDark;
                    document.documentElement.classList.toggle('dark', this.isDark);
                    localStorage.setItem('kurma_theme_v3', this.isDark ? 'dark' : 'light');
                },
                toggleAudio() {
                    const el = this.$refs.audio;
                    if (!el) return;
                    if (this.audioPlaying) {
                        el.pause();
                        this.audioPlaying = false;
                    } else {
                        el.play().then(() => { this.audioPlaying = true; }).catch(() => {
                            window.kurmaToast('Klik lagi untuk memutar audio murottal', 'error');
                        });
                    }
                }
            };
        }
    </script>
    @if(session('toast_success'))
        <script>document.addEventListener('DOMContentLoaded', () => window.kurmaToast(@json(session('toast_success'))));</script>
    @endif
    @stack('scripts')
</body>
</html>
