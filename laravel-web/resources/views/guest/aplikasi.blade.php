@extends('layouts.public')
@section('title', 'Unduh Aplikasi Android — ' . ($dashboard['namaOrganisasi'] ?? 'Kurma'))

@section('content')
@php
    $orgName = $dashboard['namaOrganisasi'] ?? 'Organisasi Kurma';
    $port = request()->getPort();
    $portSuffix = in_array($port, [80, 443], true) ? '' : ':' . $port;
    $lanDownloadUrl = 'http://' . $lanIp . $portSuffix . '/download/kurma-app.apk';
    $lanApiUrl = 'http://' . $lanIp . ':8088';
    $apkFileName = 'KurmaSistem-v' . ($appVersion ?? '1.1.0') . '.apk';
@endphp
<div class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8"
     x-data="{ copied: false, copy(text) { navigator.clipboard?.writeText(text); this.copied = true; setTimeout(() => this.copied = false, 2000); } }">

    {{-- Header Band --}}
    <div class="glass-title-band p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <span class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-amber-600 dark:text-amber-300">Aplikasi Mobile Resmi</span>
            <h1 class="font-display text-2xl sm:text-5xl font-bold tracking-[-0.03em] text-[#1A120C] dark:text-white mt-1.5">
                {{ $orgName }} untuk Android
            </h1>
            <p class="text-xs sm:text-sm text-[#4A382B] dark:text-zinc-300 mt-1.5 max-w-2xl">
                Akses jadwal pengajian malam, denah ruangan 2D &amp; 3D, pemateri ustadz &amp; pendamping, struktur organisasi 6 tingkat, login admin/panitia ke Cloud Render, serta pembaruan APK otomatis langsung di dalam aplikasi.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            @if($apkAvailable)
                <a href="{{ route('guest.download_apk') }}" class="k-btn-primary !py-3 !px-6 !text-sm">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    Unduh APK Android (v{{ $appVersion ?? '1.1.0' }} &middot; {{ $apkSizeMb }} MB)
                </a>
            @else
                <span class="k-btn-secondary !opacity-70 cursor-not-allowed">File APK sedang disiapkan</span>
            @endif
        </div>
    </div>

    {{-- Main Grid --}}
    <div class="grid lg:grid-cols-12 gap-6 items-start">
        {{-- Left Details & Specs --}}
        <div class="lg:col-span-7 space-y-6">
            {{-- Download Status & Metadata Card --}}
            <div class="surface-card p-6 sm:p-8 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-black/10 dark:border-white/10">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-[20px] bg-[#16100B] border border-amber-400/50 p-2 flex items-center justify-center shrink-0">
                            <img src="/media/logo-kurma.png" alt="Logo Kurma Mobile" class="w-full h-full object-contain">
                        </div>
                        <div>
                            <h2 class="font-display text-xl sm:text-2xl font-bold text-[#1A120C] dark:text-white">{{ $apkFileName }}</h2>
                            <p class="text-xs text-[#6B5748] dark:text-zinc-400 mt-0.5">Paket Android Native (Flutter) &middot; Package <span class="font-mono text-amber-500">com.wikrama.kurma.kurma_mobile</span></p>
                        </div>
                    </div>

                    <span class="px-3.5 py-1.5 rounded-full text-xs font-bold self-start sm:self-center {{ $apkAvailable ? 'bg-amber-500/20 text-amber-300 border border-amber-400/40' : 'bg-zinc-700 text-zinc-300' }}">
                        {{ $apkAvailable ? 'Siap Diunduh' : 'Belum Dibangun' }}
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                    <div class="surface-muted p-3.5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Versi</p>
                        <p class="font-display text-lg font-bold text-[#16110D] dark:text-white mt-1">v{{ $appVersion ?? '1.1.0' }}</p>
                    </div>
                    <div class="surface-muted p-3.5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Ukuran</p>
                        <p class="font-display text-lg font-bold text-[#16110D] dark:text-white mt-1">{{ $apkSizeMb }} MB</p>
                    </div>
                    <div class="surface-muted p-3.5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Minimal OS</p>
                        <p class="font-display text-lg font-bold text-[#16110D] dark:text-white mt-1">Android 7+</p>
                    </div>
                    <div class="surface-muted p-3.5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">SHA-256</p>
                        <p class="font-mono text-xs font-bold text-amber-400 mt-2 truncate">{{ $apkSha256 ?? '—' }}</p>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-3.5">
                    <div class="surface-muted p-4 space-y-1.5">
                        <p class="text-xs font-bold text-amber-400 inline-flex items-center gap-1.5"><i data-lucide="bell-ring" class="w-3.5 h-3.5"></i> Jadwal Sholat &amp; Adzan Otomatis</p>
                        <p class="text-xs text-[#4A382B] dark:text-zinc-300">Perhitungan akurat standar Kemenag RI berbasis GPS &amp; pemutar audio Adzan otomatis saat masuk waktu sholat.</p>
                    </div>
                    <div class="surface-muted p-4 space-y-1.5">
                        <p class="text-xs font-bold text-amber-400 inline-flex items-center gap-1.5"><i data-lucide="compass" class="w-3.5 h-3.5"></i> Kompas Kiblat Real-Time</p>
                        <p class="text-xs text-[#4A382B] dark:text-zinc-300">Jarum kiblat interaktif menggunakan sensor magnetik HP, getar halus saat sejajar Ka'bah, dan hitung jarak akurat.</p>
                    </div>
                    <div class="surface-muted p-4 space-y-1.5">
                        <p class="text-xs font-bold text-amber-400 inline-flex items-center gap-1.5"><i data-lucide="book-open-text" class="w-3.5 h-3.5"></i> Setara Website Penuh + Panel Admin</p>
                        <p class="text-xs text-[#4A382B] dark:text-zinc-300">Lengkap dengan Mushaf Al-Quran 30 Juz, Murottal, Denah 2D/3D, Struktur 6 Tingkat, Galeri, serta kelola user, absensi, &amp; pengajian.</p>
                    </div>
                    <div class="surface-muted p-4 space-y-1.5">
                        <p class="text-xs font-bold text-amber-400 inline-flex items-center gap-1.5"><i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Cek &amp; Pasang Pembaruan di App</p>
                        <p class="text-xs text-[#4A382B] dark:text-zinc-300">Pembaruan APK versi baru dapat diunduh &amp; dipasang langsung dari tab Akun dengan progress bar real-time.</p>
                    </div>
                </div>

                @if(!empty($appChangelog))
                    <div class="surface-muted p-4 space-y-2">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-amber-400">Catatan Rilis v{{ $appVersion ?? '1.1.0' }}</p>
                        <ul class="space-y-1 text-xs text-[#4A382B] dark:text-zinc-300 list-disc list-inside">
                            @foreach($appChangelog as $note)
                                <li>{{ $note }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($apkAvailable)
                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        <a href="{{ route('guest.download_apk') }}" class="k-btn-primary !py-3 !px-6">
                            <i data-lucide="download" class="w-4 h-4"></i>
                            Download {{ $apkFileName }}
                        </a>
                        @if($apkUpdatedAt)
                            <span class="text-xs text-[#6B5748] dark:text-zinc-400">Diperbarui: {{ $apkUpdatedAt }}</span>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Installation & Connection Guide --}}
            <div class="surface-card p-6 space-y-4">
                <h3 class="font-display font-bold text-base text-[#1A120C] dark:text-white">Panduan Unduh, Pasang &amp; Pembaruan Aplikasi</h3>
                <ol class="space-y-2.5 text-xs sm:text-sm text-[#4A382B] dark:text-zinc-300 list-decimal list-inside">
                    <li>Klik tombol <strong>Unduh APK Android</strong> di atas dari HP Anda, atau salin tautan server lokal Wi-Fi:
                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                            <code class="px-3 py-1.5 rounded-full bg-black/25 border border-white/10 font-mono text-[11px] text-amber-300 break-all">{{ url('/download/kurma-app.apk') }}</code>
                            <button type="button" @click="copy('{{ url('/download/kurma-app.apk') }}')" class="k-btn-secondary !py-1.5 !px-3 !text-[11px]">
                                <span x-text="copied ? 'Tersalin' : 'Salin Link'"></span>
                            </button>
                        </div>
                    </li>
                    <li>Buka file <code class="font-mono text-amber-300">{{ $apkFileName }}</code> yang terunduh, lalu izinkan <strong>Instal aplikasi yang tidak dikenal</strong> jika diminta Android.</li>
                    <li>Aplikasi kini otomatis terhubung ke server <strong>Cloud Render</strong> (<code class="font-mono text-amber-300">https://kurma-sistem-api.onrender.com</code>), sehingga login Admin/Panitia langsung aktif tanpa perlu atur IP manual (jika memakai Laragon lokal, tinggal pilih preset <strong>Wi-Fi Laptop</strong> di tab Akun).</li>
                    <li>Untuk pembaruan berikutnya, cukup buka tab <strong>Akun &rarr; Pembaruan Aplikasi</strong> di dalam app lalu tekan <strong>Cek Pembaruan</strong> atau <strong>Unduh &amp; Pasang</strong>.</li>
                </ol>
            </div>
        </div>

        {{-- Right Column Phone Preview Mockup --}}
        <div class="lg:col-span-5 flex justify-center">
            <div data-scroll-box data-scroll-depth="1.15" class="w-full max-w-[340px] rounded-[42px] border-[6px] border-white/20 bg-[#0A0705] p-3 shadow-[0_28px_70px_-18px_rgba(0,0,0,0.9)]">
                <div class="relative rounded-[32px] overflow-hidden border border-white/15 bg-[#090706]">
                    <img src="/media/makkah-hero.jpg" alt="Pratinjau App Kurma" class="absolute inset-0 w-full h-full object-cover opacity-35 blur-md scale-110">
                    <div class="relative z-10 p-4 space-y-3.5">
                        <div class="mx-auto w-24 h-5 rounded-full bg-black/75 border border-white/10"></div>

                        <div class="glass-haram rounded-full px-3 py-2 flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-full bg-[#16100B] p-1 border border-amber-400/50">
                                <img src="/media/logo-kurma.png" alt="Icon" class="w-full h-full object-contain">
                            </div>
                            <div>
                                <p class="text-xs font-bold text-white leading-none">{{ $orgName }}</p>
                                <p class="text-[9px] font-bold uppercase tracking-wider text-amber-300 mt-0.5">Android Mobile</p>
                            </div>
                        </div>

                        <div class="relative rounded-[24px] overflow-hidden border border-white/15 p-3.5 bg-[#0B0603]/70">
                            <img src="/media/makkah-night.jpg" alt="" class="absolute inset-0 w-full h-full object-cover opacity-50">
                            <div class="relative z-10 space-y-2">
                                <p class="font-arabic text-base text-amber-300">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
                                <p class="font-display text-sm font-bold text-white leading-snug">Jadwal Pengajian, Denah 2D/3D &amp; Kegiatan</p>
                                <div class="rounded-full bg-black/50 border border-white/20 px-3 py-1.5 text-[10px] text-zinc-300">Cari kelas, ruang, ustadz...</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div class="surface-muted p-2.5 space-y-1">
                                <span class="px-2 py-0.5 rounded-full bg-[#E07A16] text-white font-mono text-[9px] font-bold">R. 221</span>
                                <p class="text-[10px] font-bold text-white">PPLG X-1, HTL X-1</p>
                                <p class="text-[9px] text-amber-300 truncate">Ust. Mahmuddin, S.Pd.I.</p>
                            </div>
                            <div class="surface-muted p-2.5 space-y-1">
                                <span class="px-2 py-0.5 rounded-full bg-[#E07A16] text-white font-mono text-[9px] font-bold">R. 222</span>
                                <p class="text-[10px] font-bold text-white">DKV X-1, DKV X-2</p>
                                <p class="text-[9px] text-amber-300 truncate">Ust. Salim Al-Hafidz</p>
                            </div>
                        </div>

                        <div class="glass-haram rounded-full px-3 py-2 grid grid-cols-4 text-center text-[9px] font-bold">
                            <span class="py-1 rounded-full bg-[#E07A16] text-white">Beranda</span>
                            <span class="py-1 text-zinc-300">Pengajian</span>
                            <span class="py-1 text-zinc-300">Layanan</span>
                            <span class="py-1 text-zinc-300">Akun</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
