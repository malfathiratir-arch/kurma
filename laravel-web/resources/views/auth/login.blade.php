@php
    $orgName = $dashboard['namaOrganisasi'] ?? 'Organisasi Kurma';
@endphp
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — {{ $orgName }}</title>
    <link rel="icon" type="image/png" href="/media/logo-kurma.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#080504] text-white grid lg:grid-cols-12 relative overflow-hidden">

    {{-- Full Background Makkah --}}
    <img src="/media/makkah-hero.jpg" alt="" aria-hidden="true" class="fixed inset-0 -z-10 w-full h-full object-cover opacity-35 blur-[28px] scale-110 pointer-events-none">

    {{-- Left Editorial Feature with Makkah Photography --}}
    <div class="hidden lg:flex lg:col-span-6 bg-[#0B0603] text-[#FFF5E8] p-12 flex-col justify-between relative overflow-hidden border-r border-orange-400/20">
        <img src="/media/makkah-hero.jpg" alt="Masjidil Haram Makkah" class="absolute inset-0 w-full h-full object-cover object-right opacity-65">
        <div class="absolute inset-0 bg-gradient-to-t from-[#0A0503]/94 via-[#120A05]/65 to-[#0A0503]/50"></div>
        <div class="relative z-10 flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-orange-500/25 via-[#180E08] to-amber-500/20 p-1.5 border border-amber-400/55 shadow-[0_0_24px_-4px_rgba(249,115,22,0.55)]">
                <img src="/media/logo-kurma.png" alt="Logo Kurma" class="w-full h-full object-contain">
            </div>
            <div>
                <p class="font-display font-bold text-base tracking-tight text-white">{{ $orgName }}</p>
                <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-amber-300">Sistem Organisasi</p>
            </div>
        </div>

        <div class="relative z-10 max-w-md space-y-5">
            <p class="font-arabic text-3xl text-amber-300">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
            <h1 class="font-display font-bold text-4xl sm:text-5xl leading-[1.06] tracking-[-0.03em] text-white">
                Mengelola amanah majelis dengan <span class="text-amber-300">tertib &amp; terang.</span>
            </h1>
            <p class="text-sm text-amber-50/85 leading-relaxed">
                Portal terpadu untuk pengurus, panitia, dan ketua kelas dalam mengoordinasikan jadwal pengajian malam, pemateri &amp; pendamping ruang, gelar terpal, serta laporan kas.
            </p>
        </div>

        <div class="relative z-10 flex items-center justify-between text-xs text-amber-100/75 border-t border-white/15 pt-5">
            <span>{{ $dashboard['motto'] ?? 'Bersama Meraih Ridho Allah' }}</span>
            <span class="font-mono text-[11px] text-amber-300">Masjid Al-Ikram</span>
        </div>
    </div>

    {{-- Right Dark Liquid Glass Login Form --}}
    <div class="lg:col-span-6 relative flex items-center justify-center p-4 sm:p-10">
        <div class="relative z-10 w-full max-w-md surface-card p-6 sm:p-9 space-y-6" x-data="{ showPass: false }">
            <div class="flex items-center justify-between">
                <a href="/" class="inline-flex items-center gap-2 text-xs font-semibold text-amber-200/80 hover:text-amber-300">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    Kembali ke Beranda
                </a>
                <div class="lg:hidden w-10 h-10 rounded-xl bg-gradient-to-br from-orange-500/25 to-amber-500/15 p-1 border border-amber-400/50">
                    <img src="/media/logo-kurma.png" alt="Logo" class="w-full h-full object-contain">
                </div>
            </div>

            <div>
                <p class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-amber-300 mb-2">Akses Pengurus &amp; Perwakilan</p>
                <h2 class="font-display font-bold text-3xl sm:text-4xl tracking-[-0.03em] text-white">Masuk ke Panel</h2>
                <p class="text-sm text-zinc-300 mt-1">Gunakan akun yang telah didaftarkan oleh panitia atau admin.</p>
            </div>

            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-red-500/15 border border-red-400/40 text-red-200 text-xs font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-amber-100/90 mb-1.5">Username</label>
                    <input type="text" name="username" value="{{ old('username') }}" required autofocus
                           placeholder="Masukkan username" class="k-input">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-amber-100/90 mb-1.5">Password</label>
                    <div class="relative">
                        <input :type="showPass ? 'text' : 'password'" name="password" required
                               placeholder="Masukkan password" class="k-input pr-10">
                        <button type="button" @click="showPass = !showPass"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-white cursor-pointer">
                            <i data-lucide="eye" class="w-4 h-4" x-show="!showPass"></i>
                            <i data-lucide="eye-off" class="w-4 h-4" x-show="showPass" style="display:none"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="k-btn-primary w-full !py-3">
                    Masuk Sekarang
                </button>
            </form>

            <div class="pt-4 border-t border-white/15 flex items-center justify-between text-xs text-zinc-300">
                <span>Perwakilan kelas baru?</span>
                <a href="/register" class="font-semibold text-amber-300 hover:underline">Daftar Ketua Kelas &rarr;</a>
            </div>
        </div>
    </div>
</body>
</html>
