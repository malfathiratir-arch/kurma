@extends('layouts.panel')
@section('title', 'Gelar Terpal — Kurma')
@section('page_title', 'Informasi Gelar Terpal')

@section('content')
<div class="space-y-6" x-data="{ pengajianId: {{ !empty($pengajianList[0]['id']) ? (int) $pengajianList[0]['id'] : "'all'" }}, pengajian: @js($pengajianList), gelar: @js($gelarList) }">
    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
        <template x-for="p in pengajian" :key="p.id">
            <button type="button" @click="pengajianId = p.id"
                    :class="pengajianId === p.id ? 'bg-[#E07A16] text-white border-[#E07A16]' : 'surface-card'"
                    class="shrink-0 px-4 py-2.5 rounded-xl border text-left">
                <p class="text-xs font-bold" x-text="p.tema"></p>
                <p class="text-[10px] opacity-75" x-text="window.formatTanggalID(p.tanggal)"></p>
            </button>
        </template>
    </div>

    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
        <template x-for="gt in gelar.filter(x => pengajianId === 'all' || x.pengajianId === pengajianId)" :key="gt.id">
            <div class="surface-card p-6 space-y-4">
                <div class="flex justify-between items-start border-b border-[#EFECE4] dark:border-[#262C26] pb-3">
                    <div>
                        <h3 class="text-lg font-bold text-[#181A18] dark:text-white" x-text="'Kelas ' + gt.kelas"></h3>
                        <p class="text-xs text-[#C2600A] dark:text-amber-400 font-semibold" x-text="gt.lokasi"></p>
                    </div>
                    <span class="text-[11px] text-[#6C726C]" x-text="gt.tanggalHari || ''"></span>
                </div>
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div>
                        <p class="font-bold uppercase tracking-wider text-[#6C726C] mb-1">Pendamping</p>
                        <template x-for="(p, i) in (gt.pendamping || [])" :key="i"><p class="font-semibold" x-text="p.nama"></p></template>
                    </div>
                    <div>
                        <p class="font-bold uppercase tracking-wider text-[#6C726C] mb-1">Pembimbing</p>
                        <template x-for="(p, i) in (gt.pembimbing || [])" :key="i"><p class="font-semibold" x-text="p.nama"></p></template>
                    </div>
                </div>
                <template x-if="gt.catatan">
                    <p class="text-xs italic p-3 rounded-xl bg-[#FAF3E4] dark:bg-amber-950/30 text-[#70521F] dark:text-amber-200" x-text="gt.catatan"></p>
                </template>
            </div>
        </template>
    </div>
</div>
@endsection
