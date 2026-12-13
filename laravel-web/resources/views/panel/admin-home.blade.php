@extends('layouts.panel')
@section('title', 'Ringkasan Super Admin — Kurma')
@section('page_title', 'Ringkasan Super Admin')

@section('content')
@php $user = session('kurma_user', []); @endphp
<div class="space-y-6" x-data="{ registerOpen: {{ !empty($dashboard['registerTerbuka']) ? 'true' : 'false' }}, toggling: false, async toggleReg() { this.toggling = true; try { const res = await window.kurmaApi('PATCH', '/dashboard/toggle-register'); this.registerOpen = res.registerTerbuka; window.kurmaToast(res.message); } catch (e) { window.kurmaToast(e.message, 'error'); } finally { this.toggling = false; } } }">
    {{-- Panoramic Makkah Welcome Hero Banner --}}
    <div class="relative rounded-[24px] sm:rounded-[28px] overflow-hidden border border-orange-300/30 min-h-[200px] sm:min-h-[215px] p-5 sm:p-8 flex flex-col sm:flex-row sm:items-end justify-between gap-5 shadow-[0_24px_60px_-24px_rgba(0,0,0,0.75)]">
        <img src="/media/makkah-night.jpg" alt="Masjidil Haram Makkah" class="absolute inset-0 w-full h-full object-cover object-center">
        <div class="absolute inset-0 bg-gradient-to-r from-[#0B0603]/92 via-[#150C06]/65 to-[#0B0603]/20"></div>
        <div class="relative z-10 max-w-xl">
            <p class="font-arabic text-xl sm:text-2xl text-amber-300">السَّلَامُ عَلَيْكُمْ وَرَحْمَةُ اللَّهِ</p>
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-amber-400 mt-2">Dashboard Administrasi</p>
            <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-white mt-1">{{ $user['nama'] ?? 'Super Admin' }}</h2>
            <p class="text-xs sm:text-sm text-zinc-200 mt-1.5">Kelola pengajian malam, pemateri &amp; 3+ pendamping, denah ruangan 2D/3D, serta transparansi kas dari satu pusat kendali.</p>
        </div>
        <div class="relative z-10 flex flex-wrap gap-2.5 shrink-0">
            <a href="/admin/pengajian" class="k-btn-gold !py-2.5 !px-4 !text-xs">Kelola Pengajian</a>
            <a href="/admin/settings" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full glass-haram text-white hover:bg-orange-500/20 text-xs font-semibold transition-colors">Pengaturan Sistem</a>
        </div>
    </div>

    {{-- Register Toggle Liquid Glass Banner --}}
    <div :class="registerOpen ? 'bg-orange-500/15 border-orange-400/40' : 'bg-amber-500/12 border-amber-400/35'"
         class="rounded-3xl border backdrop-blur-xl shadow-[inset_0_1px_0_rgba(255,224,185,0.2)] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="font-bold text-sm" x-text="registerOpen ? 'Pendaftaran Mandiri Ketua Kelas: DIBUKA' : 'Pendaftaran Mandiri Ketua Kelas: DITUTUP'"></p>
            <p class="text-xs opacity-80 mt-0.5" x-text="registerOpen ? 'Perwakilan kelas dapat membuat akun sendiri melalui halaman /register.' : 'Hanya Admin atau Panitia yang dapat menambah akun dari panel.'"></p>
        </div>
        <button type="button" @click="toggleReg()" :disabled="toggling" class="k-btn-primary shrink-0 !text-xs">
            <span x-text="toggling ? 'Memproses...' : (registerOpen ? 'Tutup Pendaftaran' : 'Buka Pendaftaran')"></span>
        </button>
    </div>

    {{-- Stats Grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
        <a href="/admin/pengajian" class="surface-card p-4 sm:p-5 hover:border-orange-400 transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-300/80">Pengajian Malam</p>
            <p class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-2">{{ $stats['pengajian'] }}</p>
        </a>
        <a href="/admin/gelar-terpal" class="surface-card p-4 sm:p-5 hover:border-orange-400 transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-300/80">Gelar Terpal</p>
            <p class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-2">{{ $stats['terpal'] }}</p>
        </a>
        <a href="/admin/users" class="surface-card p-4 sm:p-5 hover:border-orange-400 transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-300/80">Akun Terdaftar</p>
            <p class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-2">{{ $stats['users'] }}</p>
        </a>
        <a href="/admin/uang-sumbangan" class="surface-card p-4 sm:p-5 hover:border-orange-400 transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-300/80">Total Sumbangan</p>
            <p class="text-xl sm:text-3xl font-extrabold tabular-nums text-orange-600 dark:text-amber-300 mt-2">{{ \App\Support\KurmaFormat::rupiah($stats['sumbangan']) }}</p>
        </a>
        <a href="/admin/absen" class="surface-card p-4 sm:p-5 hover:border-orange-400 transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-300/80">Data Siswa Absensi</p>
            <p class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-2">{{ $stats['siswa'] }}</p>
        </a>
        <a href="/admin/settings" class="surface-card p-4 sm:p-5 hover:border-orange-400 transition-colors">
            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-300/80">Kotak Masukan</p>
            <p class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-2">{{ $stats['masukan'] }}</p>
        </a>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="surface-card overflow-hidden">
            <div class="px-6 py-4 border-b border-black/10 dark:border-orange-400/15 flex items-center justify-between">
                <h3 class="font-bold text-sm">Agenda Pengajian Terkini</h3>
                <a href="/admin/pengajian" class="text-xs font-semibold text-orange-600 dark:text-amber-300">Kelola &rarr;</a>
            </div>
            <div class="divide-y divide-[#EFECE4] dark:divide-[#262C26]">
                @forelse($recentPengajian as $p)
                    <div class="px-6 py-3.5 flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold truncate">{{ $p['tema'] }}</p>
                            <p class="text-xs text-[#6C726C]">{{ \App\Support\KurmaFormat::tanggal($p['tanggal'] ?? null) }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ \App\Support\KurmaFormat::statusClass($p['status'] ?? '') }}">
                            {{ \App\Support\KurmaFormat::statusLabel($p['status'] ?? '') }}
                        </span>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-[#6C726C]">Belum ada data.</div>
                @endforelse
            </div>
        </div>

        <div class="surface-card p-6 space-y-3">
            <h3 class="font-bold text-sm mb-2">Akses Cepat Administrasi</h3>
            <div class="grid sm:grid-cols-2 gap-3 text-xs">
                <a href="/admin/absen" class="p-4 rounded-2xl surface-muted hover:border-[#0D4A35] transition-all">
                    <p class="font-bold text-sm">Absensi &amp; Excel</p>
                    <p class="text-[#5C6661] dark:text-zinc-400 mt-1">Import siswa, ceklis H1–H5, ekspor</p>
                </a>
                <a href="/admin/piket" class="p-4 rounded-2xl surface-muted hover:border-[#0D4A35] transition-all">
                    <p class="font-bold text-sm">Piket Masjid</p>
                    <p class="text-[#5C6661] dark:text-zinc-400 mt-1">Susun regu petugas &amp; ekspor</p>
                </a>
                <a href="/admin/uangmakan" class="p-4 rounded-2xl surface-muted hover:border-[#0D4A35] transition-all">
                    <p class="font-bold text-sm">Rekap Uang Makan</p>
                    <p class="text-[#5C6661] dark:text-zinc-400 mt-1">Pantau setoran tiap kelas</p>
                </a>
                <a href="/admin/organisasi" class="p-4 rounded-2xl surface-muted hover:border-[#0D4A35] transition-all">
                    <p class="font-bold text-sm">Struktur &amp; Dakwah</p>
                    <p class="text-[#5C6661] dark:text-zinc-400 mt-1">Pengurus inti &amp; materi kajian</p>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
