@php
    $user = session('kurma_user');
    $dash = $dashboard ?? [];
    $orgName = $dash['namaOrganisasi'] ?? 'Organisasi Kurma';
    $kontak = $dash['kontakInfo'] ?? [];
    $panelUrl = match ($user['role'] ?? null) {
        'admin' => '/admin',
        'panitia' => '/panitia',
        'ketua_kelas' => '/ketua',
        default => '/login',
    };
    $moreActive = request()->is('piket', 'absen', 'dakwah', 'galeri', 'aplikasi');
    $seoDesc = trim($__env->yieldContent('meta_description', $orgName . ' — Jadwal pengajian malam, pembagian ruangan, gelar terpal, piket masjid, absensi siswa, catatan kas, dan struktur pengurus.'));
    $seoTitle = trim($__env->yieldContent('title', $orgName));
    $canonicalUrl = url()->current();
    $ogImage = url('/media/senja-bogor.webp');
    $schemaOrg = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                'name' => $orgName,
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
    $hasKontak = !empty($kontak['alamat']) || !empty($kontak['email']) || !empty($kontak['telepon']) || !empty($kontak['whatsapp']) || !empty($kontak['instagram']);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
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
    <script type="application/ld+json">{!! json_encode($schemaOrg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <link rel="icon" type="image/png" href="/media/logo-kurma.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:ital,opsz,wght@0,48,500;0,48,600;1,48,500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body style="--colonnade: url('/media/makkah-colonnade.jpg')" x-data="publicShell()" @keydown.escape.window="mobileOpen = false; moreOpen = false">
    <x-kurma-intro />
    <a href="#konten-utama" class="skip-link">Langsung ke konten utama</a>

    <header class="site-header">
        <div class="container nav-bar">
            <a href="/" class="brand-link" aria-label="{{ $orgName }} — Beranda">
                <img src="/media/logo-kurma.png" width="44" height="44" alt="">
                <span>KURMA<small>SMK Wikrama Bogor</small></span>
            </a>

            <nav class="nav-desktop" aria-label="Navigasi utama">
                <ul class="nav-links">
                    <li>
                        <a href="/" class="nav-link" @if(request()->is('/')) aria-current="page" @endif>Beranda</a>
                    </li>
                    <li>
                        <a href="/pengajian" class="nav-link" @if(request()->is('pengajian')) aria-current="page" @endif>Pengajian</a>
                    </li>
                    <li>
                        <a href="/terpal" class="nav-link" @if(request()->is('terpal')) aria-current="page" @endif>Terpal</a>
                    </li>
                    <li>
                        <a href="/uang-sumbangan" class="nav-link" @if(request()->is('uang-sumbangan')) aria-current="page" @endif>Kas</a>
                    </li>
                    <li>
                        <a href="/organisasi" class="nav-link" @if(request()->is('organisasi')) aria-current="page" @endif>Organisasi</a>
                    </li>
                    <li class="nav-dropdown-wrap" @click.outside="moreOpen = false">
                        <button type="button"
                                class="nav-link {{ $moreActive ? 'is-active' : '' }}"
                                :aria-expanded="moreOpen.toString()"
                                aria-controls="nav-more-menu"
                                @click="moreOpen = !moreOpen">
                            Lainnya <i data-lucide="chevron-down"></i>
                        </button>
                        <div id="nav-more-menu" class="nav-dropdown" x-show="moreOpen" x-cloak>
                            <a href="/piket" @if(request()->is('piket')) aria-current="page" @endif>Jadwal piket</a>
                            <a href="/absen" @if(request()->is('absen')) aria-current="page" @endif>Absensi siswa</a>
                            <a href="/dakwah" @if(request()->is('dakwah')) aria-current="page" @endif>Dakwah &amp; Al-Quran</a>
                            <a href="/galeri" @if(request()->is('galeri')) aria-current="page" @endif>Galeri foto</a>
                            <a href="/aplikasi" @if(request()->is('aplikasi')) aria-current="page" @endif>Aplikasi Android</a>
                        </div>
                    </li>
                </ul>

                @if($user)
                    <a href="{{ $panelUrl }}" class="btn-primary">Buka panel</a>
                @else
                    <a href="/login" class="btn-primary" @if(request()->is('login')) aria-current="page" @endif><i data-lucide="log-in"></i>Masuk</a>
                @endif
            </nav>

            <div class="nav-mobile-actions">
                @if($user)
                    <a href="{{ $panelUrl }}" class="btn-primary">Panel</a>
                @else
                    <a href="/login" class="btn-primary">Masuk</a>
                @endif
                <button type="button"
                        class="btn-secondary"
                        :aria-expanded="mobileOpen.toString()"
                        aria-controls="nav-mobile"
                        @click="mobileOpen = !mobileOpen"
                        :aria-label="mobileOpen ? 'Tutup menu' : 'Buka menu'">
                    <span x-show="!mobileOpen"><i data-lucide="menu"></i></span>
                    <span x-show="mobileOpen" x-cloak><i data-lucide="x"></i></span>
                </button>
            </div>
        </div>

        <nav id="nav-mobile" class="mobile-menu" aria-label="Navigasi seluler" x-show="mobileOpen" x-cloak>
            <div class="container">
                <ul class="mobile-menu-list">
                    <li><a href="/" @click="mobileOpen = false" @if(request()->is('/')) aria-current="page" @endif>Beranda</a></li>
                    <li><a href="/pengajian" @click="mobileOpen = false" @if(request()->is('pengajian')) aria-current="page" @endif>Pengajian &amp; Denah</a></li>
                    <li><a href="/terpal" @click="mobileOpen = false" @if(request()->is('terpal')) aria-current="page" @endif>Gelar Terpal</a></li>
                    <li><a href="/uang-sumbangan" @click="mobileOpen = false" @if(request()->is('uang-sumbangan')) aria-current="page" @endif>Kas &amp; Sumbangan</a></li>
                    <li><a href="/organisasi" @click="mobileOpen = false" @if(request()->is('organisasi')) aria-current="page" @endif>Struktur Organisasi</a></li>
                    <li><a href="/piket" @click="mobileOpen = false" @if(request()->is('piket')) aria-current="page" @endif>Jadwal Piket</a></li>
                    <li><a href="/absen" @click="mobileOpen = false" @if(request()->is('absen')) aria-current="page" @endif>Absensi Siswa</a></li>
                    <li><a href="/dakwah" @click="mobileOpen = false" @if(request()->is('dakwah')) aria-current="page" @endif>Dakwah &amp; Al-Quran</a></li>
                    <li><a href="/galeri" @click="mobileOpen = false" @if(request()->is('galeri')) aria-current="page" @endif>Galeri Foto</a></li>
                    <li><a href="/aplikasi" @click="mobileOpen = false" @if(request()->is('aplikasi')) aria-current="page" @endif>Aplikasi Android</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main id="konten-utama" tabindex="-1">
        @if(!request()->is('/', 'uang-sumbangan') && request()->attributes->get('kurmaDisconnected'))
            <p role="status" class="connection-note">Koneksi ke server terputus. <a href="{{ url()->current() }}">Coba lagi</a></p>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="stack-2">
                    <p class="fw-600" style="font-family: var(--font-serif); font-size: var(--fs-h3);">{{ $orgName }}</p>
                    @if(!empty($dash['deskripsi']))
                        <p class="caption prose">{{ $dash['deskripsi'] }}</p>
                    @endif
                    <div>
                        <button type="button" class="btn-link" @click="toggleAudio()" x-text="audioPlaying ? 'Jeda audio murottal' : 'Putar audio murottal'">Putar audio murottal</button>
                    </div>
                </div>

                @if($hasKontak)
                    <div class="stack-2">
                        <p class="fw-600">Kontak sekretariat</p>
                        <div class="stack-1 caption">
                            @if(!empty($kontak['alamat']))
                                <p>{{ $kontak['alamat'] }}</p>
                            @endif
                            @if(!empty($kontak['email']))
                                <p>Email: {{ $kontak['email'] }}</p>
                            @endif
                            @if(!empty($kontak['telepon']) || !empty($kontak['whatsapp']))
                                <p>Telepon: {{ $kontak['telepon'] ?: $kontak['whatsapp'] }}</p>
                            @endif
                            @if(!empty($kontak['instagram']))
                                <p>Instagram: {{ $kontak['instagram'] }}</p>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="stack-2">
                    <p class="fw-600">Halaman</p>
                    <ul class="footer-links">
                        <li><a href="/">Beranda</a></li>
                        <li><a href="/pengajian">Pengajian</a></li>
                        <li><a href="/terpal">Gelar Terpal</a></li>
                        <li><a href="/uang-sumbangan">Kas</a></li>
                        <li><a href="/organisasi">Organisasi</a></li>
                        <li><a href="/piket">Piket Masjid</a></li>
                        <li><a href="/absen">Absensi</a></li>
                        <li><a href="/dakwah">Dakwah &amp; Quran</a></li>
                        <li><a href="/galeri">Galeri</a></li>
                        <li><a href="/aplikasi">Aplikasi Android</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; {{ date('Y') }} {{ $orgName }}.</p>
                <p>Masjid Al-Ikram, SMK Wikrama Bogor</p>
            </div>
        </div>
    </footer>

    <audio x-ref="audio" loop preload="none">
        <source src="/media/music/murottal.mp3" type="audio/mpeg">
    </audio>

    <div id="kurma-toast-root" class="toast-root" aria-live="polite"></div>

    <script>
        function publicShell() {
            return {
                moreOpen: false,
                mobileOpen: false,
                audioPlaying: false,
                toggleAudio() {
                    const el = this.$refs.audio;
                    if (!el) return;
                    if (this.audioPlaying) {
                        el.pause();
                        this.audioPlaying = false;
                    } else {
                        el.play().then(() => {
                            this.audioPlaying = true;
                        }).catch(() => {
                            window.kurmaToast('Audio tidak dapat diputar. Coba tekan tombol sekali lagi.', 'error');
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
