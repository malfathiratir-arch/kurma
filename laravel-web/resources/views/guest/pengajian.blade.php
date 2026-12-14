@extends('layouts.public')
@section('title', 'Pengajian Malam — ' . ($dashboard['namaOrganisasi'] ?? 'Kurma'))

@section('content')
<div class="max-w-[1680px] mx-auto px-3 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6" x-data="guestPengajian(@js($pengajianList))">
    {{-- Header & Search/Status Bar in Floating Liquid Glass Band --}}
    <div class="glass-title-band p-5 sm:p-6 flex flex-col lg:flex-row lg:items-end justify-between gap-4 sm:gap-5">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-amber-500 mb-1">Agenda Kegiatan</p>
            <h1 class="font-display text-2xl sm:text-4xl font-bold tracking-tight text-[#16110D] dark:text-white">Jadwal Pengajian Malam</h1>
            <p class="text-xs sm:text-sm text-[#4A382B] dark:text-zinc-300 mt-1">Pilih agenda untuk melihat denah ruangan 2D/3D, 1 pemateri, 3+ pendamping, dan rundown jam.</p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <div class="inline-flex flex-wrap p-1 rounded-xl liquid-track" data-dock data-dock-scale="1.15" data-dock-radius="120">
                <template x-for="st in [{k:'all',l:'Semua'},{k:'upcoming',l:'Akan Datang'},{k:'ongoing',l:'Berlangsung'},{k:'selesai',l:'Selesai'}]" :key="st.k">
                    <button type="button" @click="statusFilter = st.k"
                            :class="statusFilter === st.k ? 'bg-[#E07A16] font-bold text-white' : 'text-[#4A382B] dark:text-zinc-300'"
                            class="kurma-dock-item px-3 py-1.5 rounded-lg text-xs cursor-pointer" x-text="st.l"></button>
                </template>
            </div>
            <div class="relative sm:w-64">
                <i data-lucide="search" class="w-4 h-4 text-[#7D6655] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" x-model="search" placeholder="Cari tema / kelas / ruang..." class="k-input pl-10">
            </div>
        </div>
    </div>

    <template x-if="filtered.length === 0">
        <div class="surface-card p-16 text-center text-sm text-[#6C726C]">Tidak ada jadwal pengajian yang cocok dengan filter ini.</div>
    </template>

    <div class="grid lg:grid-cols-12 gap-6" x-show="filtered.length > 0">
        {{-- Left Agenda Rail --}}
        <div class="lg:col-span-3 space-y-2.5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Daftar Jadwal (<span x-text="filtered.length"></span>)</p>
            <div class="space-y-2.5 max-h-[82vh] overflow-y-auto pr-1">
                <template x-for="p in filtered" :key="p.id">
                    <button type="button" @click="selected = p"
                            :class="selected?.id === p.id
                                ? 'bg-amber-500/18 text-white border-[#E07A16]'
                                : 'surface-card hover:border-amber-400/40'"
                            class="kurma-hover-card w-full text-left p-4 rounded-xl border cursor-pointer">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded border"
                                  :class="selected?.id === p.id ? 'bg-white/20 border-white/30 text-amber-100' : statusClass(p.status)"
                                  x-text="statusLabel(p.status)"></span>
                            <span class="text-[11px] font-medium opacity-75" x-text="formatDate(p.tanggal)"></span>
                        </div>
                        <h3 class="font-display font-bold text-sm leading-snug" x-text="p.tema"></h3>
                        <div class="mt-2 flex items-center justify-between text-xs opacity-80">
                            <span class="inline-flex items-center gap-1 truncate"><i data-lucide="map-pin" class="w-3 h-3"></i><span x-text="p.lokasi"></span></span>
                            <span class="font-mono font-bold shrink-0" x-text="(p.pembagianRuang || []).length + ' Ruang'"></span>
                        </div>
                    </button>
                </template>
            </div>
        </div>

        {{-- Right Detail Sheet --}}
        <div class="lg:col-span-9 space-y-6" x-show="selected">
            {{-- Dark Header Banner with Subtle Makkah Night Backdrop --}}
            <div class="relative rounded-[22px] overflow-hidden border border-orange-300/25 bg-[#0B0704] text-white p-5 sm:p-8 space-y-5 shadow-lg">
                <img src="/media/makkah-night.jpg" alt="Masjidil Haram" class="absolute inset-0 w-full h-full object-cover opacity-35">
                <div class="absolute inset-0 bg-gradient-to-r from-[#0B0603]/92 via-[#150C06]/80 to-[#0B0603]/65"></div>
                <div class="relative z-10 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div>
                        <span class="px-2.5 py-0.5 rounded bg-orange-500/25 border border-orange-400/40 text-amber-300 text-[10px] font-bold uppercase tracking-wider inline-block mb-3"
                              x-text="statusLabel(selected?.status)"></span>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-white" x-text="selected?.tema"></h2>
                        <div class="flex flex-wrap gap-4 mt-3 text-xs sm:text-sm text-amber-50/90">
                            <span class="inline-flex items-center gap-1.5"><i data-lucide="calendar" class="w-4 h-4 text-amber-300"></i><span x-text="formatDate(selected?.tanggal)"></span></span>
                            <span class="inline-flex items-center gap-1.5 text-amber-300 font-semibold"><i data-lucide="map-pin" class="w-4 h-4"></i><span x-text="selected?.lokasi"></span></span>
                        </div>
                    </div>

                    <div class="flex gap-2 shrink-0 text-center">
                        <div class="px-4 py-2.5 rounded-xl glass-haram">
                            <p class="text-[10px] font-bold uppercase text-amber-200/80">Ruang</p>
                            <p class="font-display text-xl font-bold tabular-nums text-white" x-text="(selected?.pembagianRuang || []).length"></p>
                        </div>
                        <div class="px-4 py-2.5 rounded-xl glass-haram">
                            <p class="text-[10px] font-bold uppercase text-amber-200/80">Kelas</p>
                            <p class="font-display text-xl font-bold tabular-nums text-amber-300" x-text="(selected?.daftarKelas || []).length"></p>
                        </div>
                    </div>
                </div>

                <template x-if="selected?.catatan">
                    <div class="relative z-10 p-3.5 rounded-xl glass-haram text-xs sm:text-sm text-zinc-100">
                        <strong class="text-[#E2C178]">Catatan:</strong> <span x-text="selected.catatan"></span>
                    </div>
                </template>
            </div>

            {{-- 2D & 3D INTERACTIVE ROOM DISTRIBUTION MAP --}}
            @include('components.room-spatial-map')

            {{-- Rundown Acara --}}
            <div class="surface-card p-6 sm:p-7" x-show="(selected?.jadwal || []).length > 0">
                <h3 class="font-display text-lg font-bold text-[#0D0F0E] dark:text-white mb-4">Rundown Acara</h3>
                <div class="divide-y divide-[#EFECE4] dark:divide-[#212624]">
                    <template x-for="(j, i) in (selected?.jadwal || [])" :key="i">
                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-5">
                            <span class="inline-block w-20 shrink-0 text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-gradient-to-r from-orange-500 to-amber-500 text-white text-center" x-text="j.waktu"></span>
                            <div>
                                <p class="font-bold text-sm text-[#0D0F0E] dark:text-white" x-text="j.kegiatan"></p>
                                <p class="text-xs text-[#6C726C] dark:text-zinc-400 mt-0.5" x-show="j.keterangan" x-text="j.keterangan"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Pemateri, Pendamping, Panitia, Kelas --}}
            <div class="grid sm:grid-cols-2 gap-6">
                <div class="surface-card p-6 space-y-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C] mb-2">Pemateri / Pembimbing</p>
                        <template x-for="(pb, i) in (selected?.pembimbing || [])" :key="i">
                            <p class="text-sm font-bold text-[#0D0F0E] dark:text-white"><span x-text="pb.nama"></span> <span class="font-normal text-xs text-[#6C726C]" x-show="pb.jabatan" x-text="'· ' + pb.jabatan"></span></p>
                        </template>
                    </div>
                    <div class="pt-3 border-t border-[#EFECE4] dark:border-[#212624]">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C] mb-2">Pendamping</p>
                        <template x-for="(pd, i) in (selected?.pendamping || [])" :key="i">
                            <p class="text-sm font-bold text-[#0D0F0E] dark:text-white"><span x-text="pd.nama"></span> <span class="font-normal text-xs text-[#6C726C]" x-show="pd.jabatan" x-text="'· ' + pd.jabatan"></span></p>
                        </template>
                    </div>
                </div>

                <div class="surface-card p-6 space-y-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C] mb-2">Panitia &amp; Petugas Teknis</p>
                        <div class="space-y-1.5 text-xs">
                            <template x-for="(p, i) in (selected?.panitia || [])" :key="'pn-' + i">
                                <div class="flex justify-between">
                                    <span class="font-semibold" x-text="p.nama"></span>
                                    <span class="text-[#6C726C]" x-text="p.jabatan"></span>
                                </div>
                            </template>
                            <template x-for="(p, i) in (selected?.petugas || [])" :key="'pt-' + i">
                                <div class="flex justify-between">
                                    <span class="font-semibold" x-text="p.nama"></span>
                                    <span class="text-[#C2600A] dark:text-amber-400 font-semibold" x-text="p.tugas"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-[#EFECE4] dark:border-[#212624]">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#6C726C] mb-2">Daftar Kelas Peserta</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(k, i) in (selected?.daftarKelas || [])" :key="i">
                                <span class="px-2.5 py-0.5 rounded-md bg-[#F2F1EB] dark:bg-zinc-800 text-[11px] font-semibold" x-text="k"></span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function guestPengajian(list) {
        const items = list || [];
        const nearestUpcoming = items
            .filter(p => p.status === 'ongoing' || p.status === 'upcoming')
            .sort((a, b) => String(a.tanggal || '').localeCompare(String(b.tanggal || '')))[0];
        return {
            list: items,
            search: '',
            statusFilter: 'all',
            selected: nearestUpcoming || items[0] || null,
            spatialSource() { return this.selected; },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.list.filter(p => {
                    const matchSt = this.statusFilter === 'all' || p.status === this.statusFilter;
                    if (!matchSt) return false;
                    if (!q) return true;
                    const inMeta = (p.tema || '').toLowerCase().includes(q) || (p.lokasi || '').toLowerCase().includes(q);
                    const inKelas = (p.daftarKelas || []).some(c => c.toLowerCase().includes(q));
                    const inRooms = (p.pembagianRuang || []).some(r =>
                        (r.namaRuang || '').toLowerCase().includes(q) ||
                        (r.kelas || []).some(c => c.toLowerCase().includes(q))
                    );
                    return inMeta || inKelas || inRooms;
                });
            },
            formatDate(d) { return window.formatTanggalID(d); },
            statusLabel(s) {
                return s === 'upcoming' ? 'Akan Datang' : (s === 'ongoing' ? 'Berlangsung' : 'Selesai');
            },
            statusClass(s) {
                if (s === 'upcoming') return 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800';
                if (s === 'ongoing') return 'bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/60 dark:text-amber-300 dark:border-orange-800';
                return 'bg-stone-100 text-stone-600 border-stone-200 dark:bg-zinc-800 dark:text-zinc-300 dark:border-zinc-700';
            }
        };
    }
</script>
@endpush
@endsection
