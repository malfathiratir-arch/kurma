@php
    $user = session('kurma_user', []);
    $role = $user['role'] ?? 'guest';
    $navByRole = [
        'ketua_kelas' => [
            ['href' => '/ketua', 'label' => 'Ringkasan', 'icon' => 'layout-dashboard', 'match' => 'ketua'],
            ['href' => '/ketua/pengajian', 'label' => 'Pengajian Malam', 'icon' => 'moon-star', 'match' => 'ketua/pengajian'],
            ['href' => '/ketua/gelar-terpal', 'label' => 'Gelar Terpal', 'icon' => 'tent', 'match' => 'ketua/gelar-terpal'],
            ['href' => '/ketua/uang-makan', 'label' => 'Uang Makan', 'icon' => 'wallet', 'match' => 'ketua/uang-makan'],
        ],
        'panitia' => [
            ['href' => '/panitia', 'label' => 'Ringkasan', 'icon' => 'layout-dashboard', 'match' => 'panitia'],
            ['href' => '/panitia/pengajian', 'label' => 'Pengajian Malam', 'icon' => 'moon-star', 'match' => 'panitia/pengajian'],
            ['href' => '/panitia/gelar-terpal', 'label' => 'Gelar Terpal', 'icon' => 'tent', 'match' => 'panitia/gelar-terpal'],
            ['href' => '/panitia/foto', 'label' => 'Kelola Foto', 'icon' => 'images', 'match' => 'panitia/foto'],
            ['href' => '/panitia/users', 'label' => 'Ketua Kelas', 'icon' => 'users', 'match' => 'panitia/users'],
            ['href' => '/panitia/uang-makan', 'label' => 'Uang Makan', 'icon' => 'wallet', 'match' => 'panitia/uang-makan'],
        ],
        'admin' => [
            ['href' => '/admin', 'label' => 'Ringkasan', 'icon' => 'layout-dashboard', 'match' => 'admin'],
            ['href' => '/admin/pengajian', 'label' => 'Pengajian Malam', 'icon' => 'moon-star', 'match' => 'admin/pengajian'],
            ['href' => '/admin/gelar-terpal', 'label' => 'Gelar Terpal', 'icon' => 'tent', 'match' => 'admin/gelar-terpal'],
            ['href' => '/admin/users', 'label' => 'Kelola Pengguna', 'icon' => 'users', 'match' => 'admin/users'],
            ['href' => '/admin/uang-sumbangan', 'label' => 'Uang Sumbangan', 'icon' => 'hand-coins', 'match' => 'admin/uang-sumbangan'],
            ['href' => '/admin/uangmakan', 'label' => 'Uang Makan', 'icon' => 'wallet', 'match' => 'admin/uangmakan'],
            ['href' => '/admin/piket', 'label' => 'Piket Masjid', 'icon' => 'clipboard-check', 'match' => 'admin/piket'],
            ['href' => '/admin/absen', 'label' => 'Absensi Siswa', 'icon' => 'user-check', 'match' => 'admin/absen'],
            ['href' => '/admin/organisasi', 'label' => 'Struktur & Dakwah', 'icon' => 'building-2', 'match' => 'admin/organisasi'],
            ['href' => '/admin/settings', 'label' => 'Pengaturan Sistem', 'icon' => 'sliders-horizontal', 'match' => 'admin/settings'],
        ],
    ];
    $menu = $navByRole[$role] ?? [];
@endphp
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Kerja — Kurma Sistem')</title>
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
        })();
    </script>
    @vite(['resources/css/panel.css', 'resources/js/panel.js'])
</head>
<body class="h-screen overflow-hidden flex relative" x-data="panelShell()">

    {{-- Full-Screen Rotating Makkah & Arab Architecture Wallpaper --}}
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
        <div class="hidden dark:block absolute inset-0 bg-gradient-to-b from-[#090604]/44 via-[#0C0805]/30 to-[#060403]/58"></div>
    </div>

    {{-- Desktop Pro Docked Sidebar --}}
    <div class="hidden md:flex p-3 pr-0 shrink-0">
        <aside class="flex flex-col w-64 rounded-[28px] liquid-sidebar text-[#EFE6DA] overflow-hidden">
            <div class="h-15 px-4 flex items-center justify-between border-b border-white/[0.08]">
                <a href="/" class="flex items-center gap-3 group">
                    <div class="w-9 h-9 rounded-full bg-[#16100B] border border-amber-500/40 p-1 flex items-center justify-center">
                        <img src="/media/logo-kurma.png" alt="Logo" class="w-full h-full object-contain">
                    </div>
                    <div class="leading-none">
                        <span class="font-display block text-[15px] font-bold tracking-tight text-white">Kurma Sistem</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-[0.14em] text-amber-400 mt-1">Masjid Al-Ikram</span>
                    </div>
                </a>
            </div>

            <div class="px-3.5 py-3.5 border-b border-white/[0.08]">
                <div class="p-2.5 rounded-2xl bg-white/[0.04] border border-white/[0.08] flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-[#E07A16] text-white flex items-center justify-center font-display text-sm font-bold shrink-0">
                        {{ strtoupper(substr($user['nama'] ?? 'U', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-white truncate">{{ $user['nama'] ?? 'Pengguna' }}</p>
                        <p class="text-[11px] font-medium text-zinc-400 truncate">
                            {{ \App\Support\KurmaFormat::roleLabel($role) }}@if(!empty($user['kelas'])) &middot; {{ $user['kelas'] }}@endif
                        </p>
                    </div>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-2.5 py-3 space-y-1 no-scrollbar">
                <p class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.16em] text-zinc-500">Menu Utama</p>
                @foreach($menu as $item)
                    @php $active = request()->is($item['match']); @endphp
                    <a href="{{ $item['href'] }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-[13px] transition-colors {{ $active
                           ? 'bg-[#E07A16] text-white font-semibold'
                           : 'text-zinc-300 hover:bg-white/[0.07] hover:text-white font-medium' }}">
                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0 {{ $active ? 'text-white' : 'text-amber-400/80' }}"></i>
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="p-3 border-t border-white/[0.08] space-y-1">
                <a href="/" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium text-zinc-300 hover:bg-white/[0.07] hover:text-white transition-colors">
                    <i data-lucide="external-link" class="w-3.5 h-3.5 text-amber-400"></i>
                    Portal Publik
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-red-400 hover:bg-red-500/15 hover:text-red-300 transition-colors cursor-pointer">
                        <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                        Keluar Sesi
                    </button>
                </form>
            </div>
        </aside>
    </div>

    {{-- Mobile Drawer --}}
    <div x-show="sidebarOpen" x-transition.opacity style="display:none" class="md:hidden fixed inset-0 z-50 flex">
        <div class="fixed inset-0 bg-black/70 backdrop-blur-sm" @click="sidebarOpen = false"></div>
        <aside class="relative z-10 w-72 liquid-sidebar text-white h-full flex flex-col">
            <div class="h-15 px-4 flex items-center justify-between border-b border-white/10">
                <div class="flex items-center gap-2.5">
                    <img src="/media/logo-kurma.png" alt="Logo" class="w-7 h-7 object-contain">
                    <span class="font-display font-bold text-sm">Panel Kurma</span>
                </div>
                <button @click="sidebarOpen = false" class="p-1.5 text-zinc-400 hover:text-white"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <nav class="flex-1 overflow-y-auto p-3 space-y-1">
                @foreach($menu as $item)
                    @php $active = request()->is($item['match']); @endphp
                    <a href="{{ $item['href'] }}" @click="sidebarOpen = false"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium {{ $active ? 'bg-[#E07A16] text-white' : 'text-zinc-300' }}">
                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4"></i>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
            <div class="p-3 border-t border-white/10 space-y-2">
                <button type="button" @click="nextWallpaper()" class="w-full flex items-center justify-between px-3 py-2 rounded-xl bg-white/[0.06] border border-white/10 text-xs font-semibold text-amber-300">
                    <span>Latar Arab/Makkah</span>
                    <span class="font-mono text-[10px]" x-text="wallpapers[bgIdx].short"></span>
                </button>
                <a href="/" class="w-full flex items-center justify-center gap-2 py-2 rounded-xl bg-white/10 text-xs font-semibold text-white">Portal Publik</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded-xl bg-red-500/20 text-red-200 text-xs font-semibold">Keluar</button>
                </form>
            </div>
        </aside>
    </div>

    {{-- Full-Width Main Workspace --}}
    <div class="flex-1 flex flex-col min-w-0 p-2.5 sm:p-3 pb-0">
        <header class="h-14 sm:h-15 px-3.5 sm:px-5 rounded-full liquid-nav flex items-center justify-between gap-2 shrink-0 mb-3">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <button type="button" @click="sidebarOpen = true" aria-label="Buka Menu" class="md:hidden w-9 h-9 rounded-full liquid-track flex items-center justify-center shrink-0">
                    <i data-lucide="menu" class="w-4 h-4"></i>
                </button>
                <div class="truncate">
                    <h1 class="font-display text-sm sm:text-lg font-bold tracking-tight text-[#16110D] dark:text-white truncate">@yield('page_title', 'Dashboard')</h1>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <button type="button" @click="nextWallpaper()" :title="'Latar: ' + wallpapers[bgIdx].label"
                        class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-semibold px-3.5 py-1.5 rounded-full liquid-track text-[#3F2E22] dark:text-zinc-200 hover:bg-white/10 transition-colors cursor-pointer">
                    <i data-lucide="image" class="w-3.5 h-3.5 text-amber-400"></i>
                    <span x-text="wallpapers[bgIdx].short"></span>
                </button>

                <span class="hidden md:inline-flex items-center gap-1.5 text-[11px] font-medium px-3.5 py-1.5 rounded-full liquid-track text-zinc-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Sistem Aktif
                </span>

                <button type="button" @click="toggleTheme()" class="w-8 h-8 sm:w-9 sm:h-9 rounded-full liquid-track flex items-center justify-center text-[#3F2E22] dark:text-amber-300 hover:bg-white/10 transition-colors cursor-pointer">
                    <i data-lucide="moon" class="w-4 h-4" x-show="!isDark" style="display:none"></i>
                    <i data-lucide="sun" class="w-4 h-4" x-show="isDark"></i>
                </button>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto px-0.5 sm:px-1 pb-8 no-scrollbar">
            <div class="w-full">
                @yield('content')
            </div>
        </main>
    </div>

    <div id="kurma-toast-root" class="fixed top-20 right-4 sm:right-6 z-[60] flex flex-col gap-2 pointer-events-none max-w-[calc(100vw-2rem)]"></div>

    <script>
        function panelShell() {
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
                sidebarOpen: false,
                isDark: localStorage.getItem('kurma_theme_v3') !== 'light',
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
