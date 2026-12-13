@extends('layouts.panel')
@section('title', 'Ringkasan Panitia — Kurma')
@section('page_title', 'Ringkasan Panitia Kurma')

@section('content')
@php $user = session('kurma_user', []); @endphp
<div class="space-y-6">
    <div class="relative rounded-[24px] overflow-hidden border border-orange-300/30 min-h-[200px] p-5 sm:p-8 flex flex-col sm:flex-row sm:items-end justify-between gap-5 shadow-lg">
        <img src="/media/makkah-hero.jpg" alt="Masjidil Haram Makkah" class="absolute inset-0 w-full h-full object-cover object-center">
        <div class="absolute inset-0 bg-gradient-to-r from-[#0B0603]/92 via-[#150C06]/68 to-[#0B0603]/25"></div>
        <div class="relative z-10 max-w-xl">
            <p class="font-arabic text-xl sm:text-2xl text-amber-300">السَّلَامُ عَلَيْكُمْ وَرَحْمَةُ اللَّهِ</p>
            <p class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-300 mt-2">Panitia Pelaksana</p>
            <h2 class="font-display font-bold text-2xl sm:text-4xl tracking-[-0.02em] text-white mt-1">Assalamualaikum, {{ $user['nama'] ?? 'Panitia' }}</h2>
            <p class="text-xs sm:text-sm text-amber-50/85 mt-1">Kelola agenda pengajian malam, pemateri &amp; pendamping ruang, dokumentasi foto, dan akun ketua kelas.</p>
        </div>
        <a href="/panitia/pengajian" class="relative z-10 k-btn-gold !py-2.5 !px-4 !text-xs shrink-0">Kelola Pengajian</a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="/panitia/pengajian" class="surface-card p-5 hover:border-[#E07A16] transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C]">Pengajian</p>
            <p class="font-display font-bold text-4xl tabular-nums text-[#0D0F0E] dark:text-white mt-2">{{ $stats['pengajian'] }}</p>
        </a>
        <a href="/panitia/gelar-terpal" class="surface-card p-5 hover:border-[#E07A16] transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C]">Gelar Terpal</p>
            <p class="font-display font-bold text-4xl tabular-nums text-[#0D0F0E] dark:text-white mt-2">{{ $stats['terpal'] }}</p>
        </a>
        <a href="/panitia/foto" class="surface-card p-5 hover:border-[#E07A16] transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C]">Total Foto</p>
            <p class="font-display font-bold text-4xl tabular-nums text-[#0D0F0E] dark:text-white mt-2">{{ $stats['foto'] }}</p>
        </a>
        <a href="/panitia/users" class="surface-card p-5 hover:border-[#E07A16] transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C]">Pengguna</p>
            <p class="font-display font-bold text-4xl tabular-nums text-[#0D0F0E] dark:text-white mt-2">{{ $stats['users'] }}</p>
        </a>
    </div>

    <div class="surface-card overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex justify-between items-center">
            <h3 class="font-bold text-sm">Pengajian Terbaru</h3>
            <a href="/panitia/pengajian" class="text-xs font-semibold text-[#C2600A] dark:text-amber-400 hover:underline">Kelola &rarr;</a>
        </div>
        <div class="divide-y divide-[#EFECE4] dark:divide-[#262C26]">
            @forelse($recentPengajian as $p)
                <div class="px-6 py-4 flex items-center justify-between gap-4">
                    <div>
                        <p class="font-semibold text-sm">{{ $p['tema'] }}</p>
                        <p class="text-xs text-[#6C726C]">{{ \App\Support\KurmaFormat::tanggal($p['tanggal'] ?? null) }}</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ \App\Support\KurmaFormat::statusClass($p['status'] ?? '') }}">
                        {{ \App\Support\KurmaFormat::statusLabel($p['status'] ?? '') }}
                    </span>
                </div>
            @empty
                <div class="p-10 text-center text-sm text-[#6C726C]">Belum ada data pengajian.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
