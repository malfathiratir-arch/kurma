@extends('layouts.public')
@section('title', 'Struktur Organisasi — ' . ($dashboard['namaOrganisasi'] ?? 'Kurma'))

@section('content')
@php
    $byDiv = [
        'ketua' => [],
        'wakil' => [],
        'media' => [],
        'pendakwah' => [],
        'harian' => [],
        'anggota' => [],
    ];
    foreach ($pengurusList as $pg) {
        $d = $pg['divisi'] ?? 'anggota';
        if (!isset($byDiv[$d])) $d = 'anggota';
        $byDiv[$d][] = $pg;
    }
@endphp

<div class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 py-8 space-y-10" x-data="{ searchAnggota: '' }">
    <div class="glass-title-band p-5 sm:p-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-amber-500 mb-1">Kepengurusan Resmi</p>
            <h1 class="font-display text-2xl sm:text-4xl font-bold tracking-tight text-[#16110D] dark:text-white">Struktur Organisasi Kurma</h1>
            <p class="text-xs sm:text-sm text-[#4A382B] dark:text-zinc-300 mt-1">Struktur resmi dari Ketua Kurma, Wakil Kurma, Bagian Media, Pendakwah, Harian, hingga Anggota Kurma.</p>
        </div>
        <div class="px-4 py-2 rounded-lg liquid-track text-xs font-semibold text-[#3F2E22] dark:text-zinc-200 self-start sm:self-auto">
            Total Personil: <strong class="text-[#16110D] dark:text-amber-300">{{ count($pengurusList) }}</strong>
        </div>
    </div>

    {{-- TIER 1 & 2: KETUA KURMA -> WAKIL KURMA --}}
    <div class="flex flex-col items-center">
        <div class="w-full max-w-md">
            @forelse($byDiv['ketua'] as $k)
                <div data-scroll-box data-scroll-depth="-0.75" class="relative rounded-[26px] overflow-hidden border border-orange-300/35 p-5 sm:p-6 text-center space-y-3 shadow-[0_24px_56px_-22px_rgba(0,0,0,0.7)]">
                    <img src="/media/makkah-night.jpg" alt="" aria-hidden="true" class="absolute inset-0 w-full h-full object-cover opacity-35">
                    <div class="absolute inset-0 bg-gradient-to-br from-[#1C0F08]/92 via-[#120A05]/86 to-[#0B0603]/94"></div>
                    <span class="relative z-10 inline-block px-3.5 py-1 rounded-full glass-haram text-[10px] font-mono font-bold uppercase tracking-widest text-amber-300">Ketua Kurma</span>
                    <div class="relative z-10 flex items-center justify-center gap-4 text-left">
                        @if(!empty($k['foto']))
                            <img src="{{ $k['foto'] }}" alt="{{ $k['nama'] }}" class="w-15 h-15 sm:w-16 sm:h-16 rounded-2xl object-cover shrink-0 border border-amber-300/40">
                        @else
                            <div class="w-15 h-15 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-500 border border-amber-200/40 text-white flex items-center justify-center text-2xl font-display font-bold shrink-0 shadow-md">
                                {{ strtoupper(substr($k['nama'] ?? 'K', 0, 1)) }}
                            </div>
                        @endif
                        <div>
                            <h2 class="font-display text-lg sm:text-xl font-bold text-white leading-snug">{{ $k['nama'] }}</h2>
                            <p class="text-xs text-amber-300 mt-0.5">{{ $k['jabatan'] }} @if(!empty($k['kelas'])) &middot; {{ $k['kelas'] }} @endif</p>
                        </div>
                    </div>
                </div>
            @empty
                <div class="surface-card p-4 text-center text-xs text-zinc-400">Ketua Kurma belum diisi</div>
            @endforelse
        </div>

        <div class="w-0.5 h-8 bg-orange-400/50"></div>

        <div class="w-full max-w-md">
            @forelse($byDiv['wakil'] as $w)
                <div class="surface-card p-5 border-2 border-orange-400/45 flex items-center gap-4">
                    @if(!empty($w['foto']))
                        <img src="{{ $w['foto'] }}" alt="{{ $w['nama'] }}" class="w-14 h-14 rounded-xl object-cover shrink-0">
                    @else
                        <div class="w-14 h-14 rounded-xl bg-orange-500/20 border border-orange-400/35 text-orange-600 dark:text-amber-300 flex items-center justify-center text-xl font-display font-bold shrink-0">
                            {{ strtoupper(substr($w['nama'] ?? 'W', 0, 1)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-orange-600 dark:text-amber-300">Wakil Kurma</span>
                        <h3 class="font-display text-lg font-bold text-[#1A120C] dark:text-white truncate">{{ $w['nama'] }}</h3>
                        <p class="text-xs text-[#6B5748] dark:text-zinc-400 truncate">{{ $w['jabatan'] }} @if(!empty($w['kelas'])) &middot; {{ $w['kelas'] }} @endif</p>
                    </div>
                </div>
            @empty
                <div class="surface-card p-4 text-center text-xs text-zinc-400">Wakil Kurma belum diisi</div>
            @endforelse
        </div>

        <div class="w-0.5 h-8 bg-orange-400/50"></div>
        <div class="hidden lg:block w-2/3 h-0.5 bg-orange-400/40"></div>
    </div>

    {{-- TIER 3: 3 DIVISI (MEDIA, PENDAKWAH, HARIAN) --}}
    <div class="grid lg:grid-cols-3 gap-6 -mt-4 lg:-mt-12">
        @foreach([
            ['key' => 'media', 'title' => 'Bagian Media', 'subtitle' => 'Publikasi, Desain & Dokumentasi', 'icon' => 'camera', 'depth' => '-0.9'],
            ['key' => 'pendakwah', 'title' => 'Bagian Pendakwah', 'subtitle' => 'Materi Kajian, MC & Tilawah', 'icon' => 'book-open-text', 'depth' => '0.95'],
            ['key' => 'harian', 'title' => 'Bagian Harian', 'subtitle' => 'Sekretariat, Kas & Operasional', 'icon' => 'clipboard-list', 'depth' => '-0.72'],
        ] as $div)
            <div class="flex flex-col items-center">
                <div class="hidden lg:block w-0.5 h-6 bg-orange-400/45"></div>
                <div data-scroll-box data-scroll-depth="{{ $div['depth'] }}" class="surface-card w-full overflow-hidden flex-1 flex flex-col">
                    <div class="px-5 py-4 bg-gradient-to-r from-[#211209]/92 to-[#120A05]/95 backdrop-blur-xl border-b border-orange-400/20 text-white flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-orange-500/20 border border-orange-400/35 flex items-center justify-center text-amber-300">
                                <i data-lucide="{{ $div['icon'] }}" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="font-display font-bold text-sm">{{ $div['title'] }}</h3>
                                <p class="text-[11px] text-amber-100/75">{{ $div['subtitle'] }}</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-orange-500/20 border border-orange-400/30 text-amber-200 text-xs font-mono font-bold">{{ count($byDiv[$div['key']]) }}</span>
                    </div>

                    <div class="p-4 space-y-2.5 flex-1">
                        @forelse($byDiv[$div['key']] as $m)
                            <div class="p-3 rounded-2xl surface-muted flex items-center gap-3">
                                @if(!empty($m['foto']))
                                    <img src="{{ $m['foto'] }}" alt="{{ $m['nama'] }}" class="w-10 h-10 rounded-lg object-cover shrink-0">
                                @else
                                    <div class="w-10 h-10 rounded-lg bg-orange-500/20 border border-orange-400/30 text-orange-600 dark:text-amber-300 flex items-center justify-center font-bold text-sm shrink-0">
                                        {{ strtoupper(substr($m['nama'] ?? 'P', 0, 1)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <p class="font-bold text-sm text-[#1A120C] dark:text-white truncate">{{ $m['nama'] }}</p>
                                    <p class="text-xs text-[#6B5748] dark:text-zinc-400 truncate">{{ $m['jabatan'] }}@if(!empty($m['kelas'])) &middot; {{ $m['kelas'] }}@endif</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-zinc-400 text-center py-6">Belum ada anggota di bagian ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- TIER 4: ANGGOTA KURMA --}}
    <div class="space-y-5 pt-6 border-t border-white/15">
        <div class="glass-title-band p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-orange-600 dark:text-amber-300">Basis Organisasi</p>
                <h2 class="font-display text-xl sm:text-2xl font-bold tracking-tight text-[#1A120C] dark:text-white">Anggota Kurma ({{ count($byDiv['anggota']) }})</h2>
            </div>
            <div class="relative sm:w-64">
                <i data-lucide="search" class="w-4 h-4 text-[#7D6655] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" x-model="searchAnggota" placeholder="Cari anggota atau kelas..." class="k-input pl-10">
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3.5">
            @forelse($byDiv['anggota'] as $a)
                <div x-show="!searchAnggota.trim() || @js(strtolower(($a['nama'] ?? '') . ' ' . ($a['kelas'] ?? '') . ' ' . ($a['jabatan'] ?? ''))).includes(searchAnggota.trim().toLowerCase())"
                     class="kurma-hover-card surface-card p-4 flex flex-col items-center text-center gap-2.5 hover:border-orange-400">
                    @if(!empty($a['foto']))
                        <img src="{{ $a['foto'] }}" alt="{{ $a['nama'] }}" class="w-14 h-14 rounded-full object-cover">
                    @else
                        <div class="w-12 h-12 rounded-full bg-[#F2F1EB] dark:bg-zinc-800 text-[#0D0F0E] dark:text-white flex items-center justify-center font-display font-bold text-base">
                            {{ strtoupper(substr($a['nama'] ?? 'A', 0, 1)) }}
                        </div>
                    @endif
                    <div class="min-w-0 w-full">
                        <p class="font-bold text-sm text-[#0D0F0E] dark:text-white truncate">{{ $a['nama'] }}</p>
                        <p class="text-[11px] text-[#6C726C] truncate">{{ $a['kelas'] ?: $a['jabatan'] }}</p>
                    </div>
                </div>
            @empty
                <div class="surface-card p-10 text-center text-sm text-[#6C726C] col-span-full">Belum ada anggota terdaftar.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
