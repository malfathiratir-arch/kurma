@extends('layouts.public')
@section('title', 'Jadwal Piket Masjid — ' . ($dashboard['namaOrganisasi'] ?? 'Kurma'))

@section('content')
<div class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 py-8 sm:py-10" x-data="{ gender: 'Semua' }">
    <div class="glass-title-band p-5 sm:p-6 mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <span class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-600 dark:text-amber-300">Kebersihan Masjid</span>
            <h1 class="font-display text-2xl sm:text-5xl font-bold tracking-[-0.03em] text-[#1A120C] dark:text-white mt-1.5">Jadwal Piket Masjid Al-Ikram</h1>
            <p class="text-xs sm:text-sm text-[#4A382B] dark:text-zinc-300 mt-1.5">Daftar petugas piket harian sebelum waktu shalat berjamaah.</p>
        </div>
        <div class="inline-flex p-1 rounded-xl bg-[#F3EFE6] dark:bg-[#1B1F1B] border border-[#E5DFD3] dark:border-[#2A2F2A]">
            @foreach(['Semua', 'Ikhwan', 'Akhwat'] as $g)
                <button type="button" @click="gender = '{{ $g }}'"
                        :class="gender === '{{ $g }}' ? 'bg-white dark:bg-[#282E28] text-[#181A18] dark:text-white shadow-xs' : 'text-[#595F59] dark:text-zinc-400'"
                        class="px-4 py-1.5 rounded-lg text-xs font-semibold transition-all">
                    {{ $g }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="space-y-6">
        @forelse($piketList as $piket)
            <div class="surface-card overflow-hidden">
                <div class="px-6 py-4 bg-[#F3EFE6]/75 dark:bg-[#1A1E1A] border-b border-[#E8E3DA] dark:border-[#262C26] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-[#E07A16] text-white flex items-center justify-center">
                            <i data-lucide="calendar" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-base text-[#181A18] dark:text-white">{{ \App\Support\KurmaFormat::tanggal($piket['tanggal'] ?? null) }}</h2>
                            <p class="text-[11px] text-[#6C726C]">{{ count($piket['petugas'] ?? []) }} petugas terjadwal</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#C2600A] dark:text-amber-400">
                        <i data-lucide="clock" class="w-3.5 h-3.5"></i> Sebelum Shalat
                    </span>
                </div>

                <div class="divide-y divide-[#EFECE4] dark:divide-[#262C26]">
                    @foreach($piket['petugas'] ?? [] as $pt)
                        <div x-show="gender === 'Semua' || gender === '{{ $pt['gender'] ?? 'Ikhwan' }}'"
                             class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#FBF9F5] dark:hover:bg-[#141714]">
                            <div class="flex items-center gap-4 min-w-0">
                                <span class="text-xs font-mono tabular-nums px-2.5 py-1 rounded-md bg-[#F3EFE6] dark:bg-zinc-800 text-[#4E544E] dark:text-zinc-300 shrink-0">
                                    {{ $pt['nis'] ?: '—' }}
                                </span>
                                <div class="min-w-0">
                                    <p class="font-bold text-sm text-[#181A18] dark:text-white truncate">{{ $pt['nama'] }}</p>
                                    <p class="text-xs text-[#6C726C] dark:text-zinc-400">{{ $pt['rombel'] }} &middot; {{ $pt['rayon'] }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 shrink-0">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FAF3E4] dark:bg-amber-950/40 text-[#8D682B] dark:text-amber-300 border border-[#ECD9B0] dark:border-amber-900/50">
                                    {{ $pt['tugas'] ?: 'Umum' }}
                                </span>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ ($pt['gender'] ?? 'Ikhwan') === 'Ikhwan'
                                    ? 'bg-sky-50 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300'
                                    : 'bg-rose-50 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300' }}">
                                    {{ $pt['gender'] ?? 'Ikhwan' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="surface-card p-16 text-center text-sm text-[#6C726C]">Belum ada jadwal piket yang diunggah.</div>
        @endforelse
    </div>
</div>
@endsection
