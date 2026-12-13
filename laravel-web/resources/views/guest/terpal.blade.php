@extends('layouts.public')
@section('title', 'Info Gelar Terpal — ' . ($dashboard['namaOrganisasi'] ?? 'Kurma'))

@section('content')
<div class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 py-8" x-data="guestTerpal(@js($pengajianList), @js($gelarList))">
    <div class="glass-title-band p-5 sm:p-6 mb-8">
        <span class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-600 dark:text-amber-300">Penempatan Kelas</span>
        <h1 class="font-display text-2xl sm:text-5xl font-bold tracking-[-0.03em] text-[#1A120C] dark:text-white mt-1.5">Informasi Gelar Terpal</h1>
        <p class="text-xs sm:text-sm text-[#4A382B] dark:text-zinc-300 mt-1.5">Cek lokasi terpal, pendamping, pembimbing, dan petugas per kelas.</p>
    </div>

    {{-- Pengajian selector --}}
    <div class="flex gap-2.5 overflow-x-auto no-scrollbar pb-3 mb-6">
        <button type="button" @click="selectedPengajianId = 'all'"
                :class="selectedPengajianId === 'all' ? 'bg-[#E07A16] text-white border-[#E07A16]' : 'surface-card text-[#4E544E] dark:text-zinc-300'"
                class="shrink-0 px-4 py-2.5 rounded-xl border text-left transition-colors">
            <p class="text-xs font-bold">Semua Pengajian</p>
        </button>
        <template x-for="p in pengajianList" :key="p.id">
            <button type="button" @click="selectedPengajianId = p.id"
                    :class="selectedPengajianId === p.id ? 'bg-[#E07A16] text-white border-[#E07A16]' : 'surface-card text-[#4E544E] dark:text-zinc-300'"
                    class="shrink-0 px-4 py-2.5 rounded-xl border text-left transition-colors">
                <p class="text-xs font-bold" x-text="p.tema"></p>
                <p class="text-[10px] opacity-75 mt-0.5" x-text="formatDate(p.tanggal)"></p>
            </button>
        </template>
    </div>

    {{-- Search --}}
    <div class="relative mb-8">
        <i data-lucide="search" class="w-4 h-4 text-[#787E78] absolute left-3.5 top-1/2 -translate-y-1/2"></i>
        <input type="text" x-model="search" placeholder="Cari kelas atau lokasi (contoh: XI IPA 1, Serambi Utara)..." class="k-input pl-10 !py-3">
    </div>

    <template x-if="filtered.length === 0">
        <div class="surface-card p-16 text-center text-sm text-[#6C726C]">Data Gelar Terpal belum tersedia untuk filter ini.</div>
    </template>

    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-6">
        <template x-for="gt in filtered" :key="gt.id">
            <div class="surface-card p-6 space-y-5">
                <div class="flex items-start justify-between gap-4 pb-4 border-b border-[#EFECE4] dark:border-[#262C26]">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-widest px-2.5 py-0.5 rounded-full bg-amber-500/15 dark:bg-amber-500/15 text-[#C2600A] dark:text-amber-300">Kelas</span>
                        <h2 class="text-2xl font-bold text-[#181A18] dark:text-white mt-1.5" x-text="gt.kelas"></h2>
                        <p class="text-xs text-[#6C726C] mt-0.5" x-text="gt.tema"></p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-bold text-[#C2600A] dark:text-amber-400 flex items-center justify-end gap-1">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                            <span x-text="gt.lokasi"></span>
                        </p>
                        <p class="text-[11px] text-[#6C726C] mt-1" x-text="gt.tanggalHari || formatDate(gt.tanggal)"></p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-xl bg-[#F3EFE6]/70 dark:bg-[#1E221E] border border-[#E5DFD3] dark:border-[#2C322C]">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#6C726C] mb-1.5">Pendamping</p>
                        <template x-for="(p, i) in (gt.pendamping || [])" :key="i">
                            <p class="text-sm font-semibold text-[#181A18] dark:text-white truncate" x-text="p.nama"></p>
                        </template>
                    </div>
                    <div class="p-3.5 rounded-xl bg-amber-500/10 dark:bg-amber-950/25 border border-amber-500/25 dark:border-amber-900/50">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#C2600A] dark:text-amber-400 mb-1.5">Pembimbing</p>
                        <template x-for="(p, i) in (gt.pembimbing || [])" :key="i">
                            <p class="text-sm font-semibold text-[#181A18] dark:text-white truncate" x-text="p.nama"></p>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 pt-2 border-t border-[#EFECE4] dark:border-[#262C26]">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#6C726C] mb-1.5">Panitia</p>
                        <template x-for="(p, i) in (gt.panitia || [])" :key="i">
                            <p class="text-xs text-[#181A18] dark:text-zinc-200"><span class="font-semibold" x-text="p.nama"></span> <span class="text-[#6C726C]" x-show="p.jabatan" x-text="'· ' + p.jabatan"></span></p>
                        </template>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#6C726C] mb-1.5">Petugas</p>
                        <template x-for="(p, i) in (gt.petugas || [])" :key="i">
                            <p class="text-xs text-[#181A18] dark:text-zinc-200"><span class="font-semibold" x-text="p.nama"></span> <span class="text-[#6C726C]" x-show="p.tugas" x-text="'· ' + p.tugas"></span></p>
                        </template>
                    </div>
                </div>

                <template x-if="gt.catatan">
                    <div class="p-3 rounded-xl bg-[#FAF3E4] dark:bg-amber-950/30 border border-[#ECD9B0] dark:border-amber-900/50 text-xs text-[#70521F] dark:text-amber-200 italic" x-text="'“' + gt.catatan + '”'"></div>
                </template>
            </div>
        </template>
    </div>
</div>

@push('scripts')
<script>
    function guestTerpal(pengajianList, gelarList) {
        return {
            pengajianList: pengajianList || [],
            gelarList: gelarList || [],
            selectedPengajianId: (pengajianList && pengajianList[0]) ? pengajianList[0].id : 'all',
            search: '',
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.gelarList.filter(item => {
                    const matchP = this.selectedPengajianId === 'all' || item.pengajianId === this.selectedPengajianId;
                    const matchQ = !q || (item.kelas || '').toLowerCase().includes(q) || (item.lokasi || '').toLowerCase().includes(q);
                    return matchP && matchQ;
                });
            },
            formatDate(d) { return window.formatTanggalID(d); }
        };
    }
</script>
@endpush
@endsection
