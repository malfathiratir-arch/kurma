@extends('layouts.public')
@section('title', 'Transparansi Sumbangan — ' . ($dashboard['namaOrganisasi'] ?? 'Kurma'))

@section('content')
@php
    $total = array_sum(array_column($sumbanganList, 'nominal'));
    $perTipe = ['Infaq' => 0, 'Takziah' => 0, 'Acara' => 0];
    foreach ($sumbanganList as $s) {
        $t = $s['tipe'] ?? 'Infaq';
        $perTipe[$t] = ($perTipe[$t] ?? 0) + ($s['nominal'] ?? 0);
    }
@endphp
<div class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 py-8" x-data="{ tipe: 'Semua' }">
    <div class="glass-title-band p-5 sm:p-6 mb-8">
        <span class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-600 dark:text-amber-300">Laporan Terbuka</span>
        <h1 class="font-display text-2xl sm:text-5xl font-bold tracking-[-0.03em] text-[#1A120C] dark:text-white mt-1.5">Uang Sumbangan &amp; Infaq</h1>
        <p class="text-xs sm:text-sm text-[#4A382B] dark:text-zinc-300 mt-1.5">Catatan kolektif dana infaq, takziah, dan acara kegiatan organisasi.</p>
    </div>

    {{-- Summary Bento --}}
    <div class="grid md:grid-cols-12 gap-5 mb-8">
        <div class="md:col-span-6 surface-dark rounded-3xl p-6 sm:p-7 flex flex-col justify-between">
            <span class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-amber-300">Total Dana Kolektif</span>
            <p class="font-display font-bold text-4xl sm:text-5xl tabular-nums tracking-[-0.03em] text-white mt-4">{{ \App\Support\KurmaFormat::rupiah($total) }}</p>
            <p class="text-xs text-zinc-400 mt-4">{{ count($sumbanganList) }} transaksi tercatat di ledger Rust &amp; MariaDB</p>
        </div>

        <div class="md:col-span-6 grid grid-cols-3 gap-3">
            @foreach($perTipe as $label => $amt)
                <div class="surface-card p-4 flex flex-col justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C]">{{ $label }}</span>
                    <p class="text-base sm:text-lg font-bold tabular-nums text-[#181A18] dark:text-white mt-4">{{ \App\Support\KurmaFormat::rupiah($amt) }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Filter tabs --}}
    <div class="flex gap-2 mb-5">
        @foreach(['Semua', 'Infaq', 'Takziah', 'Acara'] as $t)
            <button type="button" @click="tipe = '{{ $t }}'"
                    :class="tipe === '{{ $t }}' ? 'bg-[#E07A16] text-white border-[#E07A16]' : 'surface-card text-[#4E544E] dark:text-zinc-300'"
                    class="px-4 py-1.5 rounded-full border text-xs font-semibold transition-colors">
                {{ $t }}
            </button>
        @endforeach
    </div>

    <div class="surface-card overflow-hidden divide-y divide-[#EFECE4] dark:divide-[#262C26]">
        @forelse($sumbanganList as $item)
            <div x-show="tipe === 'Semua' || tipe === '{{ $item['tipe'] }}'"
                 class="p-5 flex items-center justify-between gap-4 hover:bg-[#FBF9F5] dark:hover:bg-[#141714] transition-colors">
                <div class="min-w-0">
                    <p class="font-bold text-sm text-[#181A18] dark:text-white">{{ $item['nama'] }}</p>
                    <p class="text-xs text-[#6C726C] dark:text-zinc-400 mt-0.5">{{ \App\Support\KurmaFormat::tanggal($item['tanggal'] ?? null) }}</p>
                </div>
                <div class="text-right shrink-0">
                    <p class="font-bold text-base tabular-nums text-[#C2600A] dark:text-amber-400">+{{ \App\Support\KurmaFormat::rupiah($item['nominal']) }}</p>
                    <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#F3EFE6] dark:bg-zinc-800 text-[#4E544E] dark:text-zinc-300">
                        {{ $item['tipe'] }}
                    </span>
                </div>
            </div>
        @empty
            <div class="p-14 text-center text-sm text-[#6C726C]">Belum ada riwayat sumbangan.</div>
        @endforelse
    </div>
</div>
@endsection
