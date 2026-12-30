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
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Kerja — Kurma Sistem')</title>
    <link rel="icon" type="image/png" href="/media/logo-kurma.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:ital,opsz,wght@0,48,500;0,48,600;1,48,500&display=swap" rel="stylesheet">
    <script>
        document.documentElement.classList.toggle('dark', localStorage.getItem('kurma_theme_v3') === 'dark');
    </script>
    @vite(['resources/css/panel.css', 'resources/js/panel.js'])
</head>
<body class="flex h-dvh overflow-hidden" x-data="panelShell()" @keydown.escape.window="sidebarOpen = false"
      @resize.window="if (window.innerWidth >= 1024) sidebarOpen = false">
    <x-kurma-intro />
    <div x-cloak x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/50 lg:hidden"></div>
    <aside id="panel-sidebar" :class="sidebarOpen ? 'flex' : 'hidden'" class="panel-sidebar fixed inset-y-0 left-0 z-50 shrink-0 flex-col lg:static lg:flex">
        <div class="flex items-center justify-between px-5 py-5">
            <a href="/" class="flex items-center gap-3">
                <img src="/media/logo-kurma.png" alt="" class="size-10 object-contain">
                <div>
                    <span class="block text-lg font-extrabold tracking-wider">KURMA</span>
                    <span class="block text-[11px] panel-caption">SMK Wikrama Bogor</span>
                </div>
            </a>
            <button class="p-2 lg:hidden" @click="sidebarOpen = false" aria-label="Tutup menu"><i data-lucide="x"></i></button>
        </div>
        <nav class="min-h-0 flex-1 overflow-y-auto px-3 pb-4" aria-label="Menu pengurus">
            <p class="nav-group">Menu utama</p>
            @foreach($menu as $item)
                @if($role === 'admin' && $item['match'] === 'admin/uang-sumbangan')
                    <p class="nav-group">Operasional</p>
                @elseif($item['match'] === 'admin/organisasi')
                    <p class="nav-group">Organisasi</p>
                @endif
                <a href="{{ $item['href'] }}" @if(request()->is($item['match'])) aria-current="page" @endif>
                    <i data-lucide="{{ $item['icon'] }}"></i>{{ $item['label'] }}
                </a>
            @endforeach
        </nav>
        <div class="border-t border-current/10 p-3">
            <a class="sidebar-link" href="/"><i data-lucide="external-link"></i> Portal publik</a>
            <div class="flex items-center gap-2.5 px-2 pt-3 pb-1">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-amber-200 font-bold text-emerald-950">
                    {{ mb_strtoupper(mb_substr($user['nama'] ?? 'U', 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold">{{ $user['nama'] ?? 'Pengguna' }}</p>
                    <p class="truncate text-xs panel-caption">{{ \App\Support\KurmaFormat::roleLabel($role) }} {{ $user['kelas'] ?? '' }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" aria-label="Keluar" title="Keluar" class="p-2 hover:text-red-500"><i data-lucide="log-out"></i></button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col" :inert="sidebarOpen">
        <header class="panel-header flex items-center gap-3 px-4 sm:px-8">
            <button type="button" @click="sidebarOpen = true" :aria-expanded="sidebarOpen" aria-controls="panel-sidebar"
                    aria-label="Buka menu" class="panel-action lg:hidden"><i data-lucide="menu"></i></button>
            <h1 class="min-w-0 flex-1 text-sm leading-tight font-extrabold tracking-tight sm:text-xl">@yield('page_title', 'Dashboard')</h1>
            <p class="panel-caption hidden items-center gap-2 text-xs font-semibold xl:flex">
                <i data-lucide="calendar-days"></i>{{ \App\Support\KurmaFormat::tanggal(now('Asia/Jakarta')->toDateString()) }}
            </p>
            <span class="mx-2 hidden h-6 border-l border-current/15 xl:block"></span>
            <button type="button" class="panel-action" @click="$refs.finder.showModal()" aria-label="Cari menu"
                    @keydown.window.ctrl.k.prevent="sidebarOpen = false; $refs.finder.showModal()">
                <i data-lucide="search"></i><span class="hidden sm:block">Cari menu</span><kbd class="hidden rounded border border-current/20 px-1.5 text-xs sm:block">Ctrl K</kbd>
            </button>
            <button type="button" class="panel-action" @click="toggleTheme()" :aria-label="isDark ? 'Mode terang' : 'Mode gelap'">
                <span x-show="isDark"><i data-lucide="sun"></i></span>
                <span x-show="!isDark"><i data-lucide="moon"></i></span>
            </button>
        </header>
        <main class="min-h-0 flex-1 overflow-y-auto">
            <div class="mx-auto w-full max-w-[1480px] p-4 sm:p-7 xl:p-8">
                @if(!request()->is('admin/uang-sumbangan') && request()->attributes->get('kurmaDisconnected'))
                    <p class="surface-card mb-4 p-4 text-sm" role="status">Koneksi ke server terputus. <a class="underline" href="{{ url()->current() }}">Coba lagi</a></p>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
    <dialog x-ref="finder" aria-label="Cari menu" class="menu-finder" @click.self="$refs.finder.close()" @close="query = ''">
        <div class="p-4">
            <div class="mb-2 flex items-center gap-2">
                <input type="search" class="k-input" x-model="query" autocomplete="off" autofocus placeholder="Cari menu pengurus" aria-label="Nama menu"
                       @keydown.enter.prevent="Array.from($refs.finder.querySelectorAll('a')).find(link => matches(link.textContent))?.click()">
                <button aria-label="Tutup pencarian" @click="$refs.finder.close()" class="panel-action"><i data-lucide="x"></i></button>
            </div>
            @foreach($menu as $item)
                <a href="{{ $item['href'] }}" x-show="matches(@js($item['label']))" class="flex items-center gap-3 rounded-xl p-3 text-sm font-semibold">
                    <i data-lucide="{{ $item['icon'] }}"></i>{{ $item['label'] }}
                </a>
            @endforeach
            <p class="p-3 text-sm" x-show="!menuLabels.some(label => matches(label))">Menu tidak ditemukan.</p>
        </div>
    </dialog>

    <div id="kurma-toast-root" class="fixed top-20 right-4 sm:right-6 z-[60] flex flex-col gap-2 pointer-events-none max-w-[calc(100vw-2rem)]"></div>

    <script>
        function panelShell() {
            const wallpapers = [
                { url: '/media/senja-bogor.webp', label: 'Senja di Bogor' },
                { url: '/media/makkah-hero.jpg', short: 'Makkah Senja', label: 'Masjidil Haram, Makkah (Senja)' },
                { url: '/media/madinah-courtyard.jpg', short: 'Madinah Pagi', label: 'Masjid Nabawi, Madinah (Pagi)' },
                { url: '/media/makkah-colonnade.jpg', short: 'Serambi Fajar', label: 'Serambi Marmer Masjidil Haram' },
                { url: '/media/makkah-night.jpg', short: 'Ka\'bah Malam', label: 'Pelataran Ka\'bah, Makkah (Malam)' },
                { url: '/media/masjid-zayed.jpg', short: 'Masjid Agung', label: 'Arsitektur Masjid Agung' },
                { url: '/media/masjid-madinah.jpg', short: 'Nabawi Senja', label: 'Pelataran Masjid Nabawi, Madinah' },
            ];
            const savedIdx = parseInt(localStorage.getItem('kurma_cover') || '', 10);
            const initialIdx = Number.isInteger(savedIdx) && savedIdx >= 0 && savedIdx < wallpapers.length
                ? savedIdx
                : 0;

            return {
                wallpapers,
                bgIdx: initialIdx,
                sidebarOpen: false,
                menuLabels: @js(array_column($menu, 'label')),
                query: '',
                matches(label) {
                    return label.toLowerCase().includes(this.query.trim().toLowerCase());
                },
                isDark: document.documentElement.classList.contains('dark'),
                nextWallpaper() {
                    this.bgIdx = (this.bgIdx + 1) % this.wallpapers.length;
                    localStorage.setItem('kurma_cover', String(this.bgIdx));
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
