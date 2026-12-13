@extends('layouts.panel')
@section('title', 'Ringkasan Ketua Kelas — Kurma')
@section('page_title', 'Ringkasan Ketua Kelas')

@section('content')
@php $user = session('kurma_user', []); @endphp
<div class="space-y-6">
    <div class="relative rounded-[24px] overflow-hidden border border-orange-300/30 min-h-[200px] p-5 sm:p-8 flex flex-col sm:flex-row sm:items-end justify-between gap-5 shadow-lg">
        <img src="/media/madinah-courtyard.jpg" alt="Masjid Nabawi Madinah" class="absolute inset-0 w-full h-full object-cover object-center">
        <div class="absolute inset-0 bg-gradient-to-r from-[#0B0603]/92 via-[#150C06]/68 to-[#0B0603]/25"></div>
        <div class="relative z-10 max-w-xl">
            <p class="font-arabic text-xl sm:text-2xl text-amber-300">السَّلَامُ عَلَيْكُمْ وَرَحْمَةُ اللَّهِ</p>
            <p class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-300 mt-2">Perwakilan Kelas {{ $user['kelas'] ?? '' }}</p>
            <h2 class="font-display font-bold text-2xl sm:text-4xl tracking-[-0.02em] text-white mt-1">Assalamualaikum, {{ $user['nama'] ?? 'Ketua' }}</h2>
            <p class="text-xs sm:text-sm text-amber-50/85 mt-1">Pantau jadwal pengajian malam, lokasi ruang &amp; terpal kelas, serta catat uang makan kelas Anda.</p>
        </div>
        <a href="/ketua/uang-makan" class="relative z-10 k-btn-gold !py-2.5 !px-4 !text-xs shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i> Catat Uang Makan
        </a>
    </div>

    <div class="grid sm:grid-cols-3 gap-4">
        <a href="/ketua/pengajian" class="surface-card p-5 hover:border-[#E07A16] transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C]">Jadwal Pengajian</p>
            <p class="font-display font-bold text-4xl tabular-nums text-[#0D0F0E] dark:text-white mt-2">{{ $totalPengajian }}</p>
            <p class="text-xs text-[#C2600A] dark:text-amber-400 font-semibold mt-2">Lihat jadwal &amp; diskusi &rarr;</p>
        </a>
        <a href="/ketua/gelar-terpal" class="surface-card p-5 hover:border-[#E07A16] transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C]">Plot Gelar Terpal</p>
            <p class="font-display font-bold text-4xl tabular-nums text-[#0D0F0E] dark:text-white mt-2">{{ $totalTerpal }}</p>
            <p class="text-xs text-[#C2600A] dark:text-amber-400 font-semibold mt-2">Cek lokasi kelas &rarr;</p>
        </a>
        <a href="/ketua/uang-makan" class="surface-card p-5 hover:border-[#E07A16] transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C]">Total Uang Makan Saya</p>
            <p class="font-display font-bold text-3xl tabular-nums text-[#C2600A] dark:text-amber-400 mt-3">{{ \App\Support\KurmaFormat::rupiah($totalUangMakan) }}</p>
            <p class="text-xs text-[#6C726C] mt-2">{{ $uangMakanCount }} riwayat tersimpan</p>
        </a>
    </div>

    <div class="surface-card overflow-hidden">
        <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex items-center justify-between">
            <h3 class="font-bold text-sm text-[#181A18] dark:text-white">Pengajian Terbaru</h3>
            <a href="/ketua/pengajian" class="text-xs font-semibold text-[#C2600A] dark:text-amber-400 hover:underline">Lihat semua &rarr;</a>
        </div>
        <div class="divide-y divide-[#EFECE4] dark:divide-[#262C26]">
            @forelse($pengajianList as $p)
                <a href="/ketua/pengajian" class="px-6 py-4 flex items-center justify-between gap-4 hover:bg-[#FBF9F5] dark:hover:bg-[#151915]">
                    <div>
                        <p class="font-semibold text-sm text-[#181A18] dark:text-white">{{ $p['tema'] }}</p>
                        <p class="text-xs text-[#6C726C] mt-0.5">{{ \App\Support\KurmaFormat::tanggal($p['tanggal'] ?? null) }} &middot; {{ $p['lokasi'] ?? 'Aula Utama' }}</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ \App\Support\KurmaFormat::statusClass($p['status'] ?? '') }}">
                        {{ \App\Support\KurmaFormat::statusLabel($p['status'] ?? '') }}
                    </span>
                </a>
            @empty
                <div class="p-10 text-center text-sm text-[#6C726C]">Belum ada jadwal pengajian.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
