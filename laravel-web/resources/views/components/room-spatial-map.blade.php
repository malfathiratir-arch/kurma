{{-- Interactive 2D Liquid Glass Blueprint & 3D Drag-to-Orbit Spatial Viewer (1 Pemateri + 3+ Pendamping) --}}
<div x-data="roomSpatialWidget()" data-scroll-box data-scroll-strength="0.35" data-scroll-flat="true" class="surface-card overflow-hidden">
    {{-- Top Liquid Glass Header --}}
    <div class="px-4 sm:px-6 py-4 bg-white/40 dark:bg-white/[0.03] border-b border-white/40 dark:border-orange-400/15 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-500 text-white border border-amber-200/40 shadow-[0_8px_20px_-6px_rgba(249,115,22,0.7)] flex items-center justify-center shrink-0">
                <i data-lucide="building-2" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-600 dark:text-amber-300">Informasi Ruangan</span>
                    <span class="text-[11px] text-[#6B5748] dark:text-zinc-400" x-text="'· ' + rooms.length + ' Ruang Aktif'"></span>
                </div>
                <h3 class="font-display text-base sm:text-xl font-bold text-[#1A120C] dark:text-white tracking-tight truncate" x-text="currentPengajian?.tema || 'Pengajian Malam'"></h3>
            </div>
        </div>

        {{-- Mode Switcher with Dock Hover Magnification --}}
        <div class="grid grid-cols-3 sm:inline-flex p-1 rounded-full liquid-track w-full lg:w-auto" data-dock data-dock-scale="1.15" data-dock-radius="120">
            <button type="button" @click="mode = '2d'"
                    :class="mode === '2d' ? 'bg-[#E07A16] text-white' : 'text-[#4A382B] dark:text-zinc-300 hover:bg-white/10'"
                    class="kurma-dock-item px-3.5 sm:px-4 py-1.5 rounded-full text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer">
                <i data-lucide="layout-grid" class="w-3.5 h-3.5 shrink-0"></i>
                <span>2D Denah</span>
            </button>
            <button type="button" @click="mode = '3d'"
                    :class="mode === '3d' ? 'bg-[#E07A16] text-white' : 'text-[#4A382B] dark:text-zinc-300 hover:bg-white/10'"
                    class="kurma-dock-item px-3.5 sm:px-4 py-1.5 rounded-full text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer">
                <i data-lucide="box" class="w-3.5 h-3.5 shrink-0"></i>
                <span>3D Gedung</span>
            </button>
            <button type="button" @click="mode = 'list'"
                    :class="mode === 'list' ? 'bg-[#E07A16] text-white' : 'text-[#4A382B] dark:text-zinc-300 hover:bg-white/10'"
                    class="kurma-dock-item px-3.5 sm:px-4 py-1.5 rounded-full text-[11px] sm:text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer">
                <i data-lucide="list" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Tabel</span>
            </button>
        </div>
    </div>

    {{-- Search & Floor Wing Filters --}}
    <div class="px-4 sm:px-6 py-3.5 bg-white/20 dark:bg-white/[0.02] border-b border-white/40 dark:border-orange-400/15 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="relative flex-1 max-w-md">
            <i data-lucide="search" class="w-4 h-4 text-[#7D6655] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" x-model="query" placeholder="Cari kelas, ruang, pemateri ustadz, atau pendamping..."
                   class="k-input pl-10 !py-2 text-xs">
        </div>

        <div class="flex flex-wrap items-center gap-1.5" data-dock data-dock-scale="1.15" data-dock-radius="125">
            <button type="button" @click="floorFilter = 'Semua'"
                    :class="floorFilter === 'Semua' ? 'bg-[#E07A16] text-white' : 'bg-white/60 dark:bg-white/[0.06] text-[#3F2E22] dark:text-zinc-300 border border-white/10'"
                    class="kurma-dock-item px-3.5 py-1.5 rounded-full text-xs font-semibold cursor-pointer">
                Semua Lantai
            </button>
            <template x-for="fl in availableFloors" :key="fl">
                <button type="button" @click="floorFilter = fl"
                        :class="floorFilter === fl ? 'bg-[#E07A16] text-white' : 'bg-white/60 dark:bg-white/[0.06] text-[#3F2E22] dark:text-zinc-300 border border-white/10'"
                        class="kurma-dock-item px-3.5 py-1.5 rounded-full text-xs font-semibold cursor-pointer"
                        x-text="fl"></button>
            </template>
        </div>
    </div>

    <template x-if="rooms.length === 0">
        <div class="p-12 text-center text-sm text-[#6B5748] dark:text-zinc-400">Pembagian ruangan belum diatur untuk jadwal ini.</div>
    </template>

    {{-- MODE 1: 2D LIQUID GLASS ARCHITECTURAL FLOORPLAN --}}
    <div x-show="mode === '2d' && rooms.length > 0"
         class="p-4 sm:p-8 bg-white/10 dark:bg-transparent space-y-8"
         style="background-image: linear-gradient(to right, rgba(249,115,22,0.055) 1px, transparent 1px), linear-gradient(to bottom, rgba(249,115,22,0.055) 1px, transparent 1px); background-size: 28px 28px;">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-white/40 dark:border-orange-400/15">
            <div>
                <p class="font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-orange-600 dark:text-amber-300">Denah Tata Ruang Pengajian</p>
                <p class="text-xs font-medium text-[#544235] dark:text-zinc-400 mt-0.5" x-text="window.formatTanggalID(currentPengajian?.tanggal)"></p>
            </div>
            <span class="text-[11px] font-mono text-[#6B5748] dark:text-amber-200/80" x-text="filteredRooms.length + ' ruang ditampilkan'"></span>
        </div>

        <template x-for="group in groupedByFloor" :key="group.floor">
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <span class="px-3.5 py-1 rounded-full bg-[#E07A16] text-white text-[11px] font-bold uppercase tracking-wider" x-text="group.floor"></span>
                    <div class="h-px flex-1 bg-white/40 dark:bg-white/10"></div>
                    <span class="text-[11px] font-semibold text-[#6B5748] dark:text-zinc-400" x-text="group.items.length + ' Ruang'"></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3.5 py-3">
                    <template x-for="(rm, idx) in group.items" :key="rm.namaRuang + '-' + idx">
                        <button type="button" @click="activeRoom = rm"
                                :class="[
                                    isMatch(rm)
                                        ? 'ring-2 ring-amber-300 bg-gradient-to-br from-amber-500/25 via-orange-600/18 to-black/35 border-amber-300/65 shadow-[inset_0_1.5px_0_rgba(255,250,240,0.48),0_14px_30px_-14px_rgba(245,158,11,0.5)]'
                                        : 'surface-muted',
                                    query.trim() && !isMatch(rm) ? 'opacity-30' : 'opacity-100'
                                ]"
                                class="kurma-room-card group relative rounded-[24px] border p-4 text-left cursor-pointer flex flex-col justify-between gap-3">
                            {{-- Top Bar with Architectural Room Badge --}}
                            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-black/5 dark:border-white/10">
                                <span :class="isMatch(rm) ? 'bg-[#E07A16] text-white' : 'bg-[#1A120C] dark:bg-white/10 text-white dark:text-amber-300'"
                                      class="px-3 py-0.5 rounded-full font-mono text-xs font-bold tracking-wider"
                                      x-text="'R. ' + rm.namaRuang"></span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#6B5748] dark:text-zinc-400" x-text="group.floor.replace('Lantai ', 'Lt. ')"></span>
                            </div>

                            {{-- Classes inside the room --}}
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="(cls, cIdx) in (rm.kelas || [])" :key="cIdx">
                                    <span :class="query.trim() && cls.toLowerCase().includes(query.trim().toLowerCase())
                                            ? 'bg-orange-500 text-white'
                                            : 'bg-white/80 dark:bg-white/10 border border-white/80 dark:border-white/12 text-[#1A120C] dark:text-white'"
                                          class="px-3 py-1 rounded-full font-display text-xs sm:text-[13px] font-bold tracking-tight"
                                          x-text="cls"></span>
                                </template>
                            </div>

                            {{-- 1 Pemateri (Ustadz) --}}
                            <div class="p-3 rounded-[18px] bg-orange-500/10 dark:bg-orange-500/12 border border-orange-400/25 space-y-0.5" x-show="rm.pemateri">
                                <p class="font-mono text-[9px] font-bold uppercase tracking-wider text-orange-700 dark:text-amber-300">Pemateri Kajian (1 Ustadz)</p>
                                <p class="text-xs font-bold text-[#1A120C] dark:text-white leading-snug" x-text="rm.pemateri"></p>
                            </div>

                            {{-- 3+ Pendamping Chips --}}
                            <div class="pt-2 border-t border-black/5 dark:border-white/10 space-y-1.5">
                                <div class="flex items-center justify-between text-[10px]">
                                    <span class="font-mono font-bold uppercase tracking-wider text-[#6B5748] dark:text-zinc-400">Pendamping (<span x-text="pendampingTags(rm).length"></span>)</span>
                                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 opacity-45 group-hover:opacity-100 text-orange-400"></i>
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    <template x-for="(pd, pIdx) in pendampingTags(rm)" :key="pIdx">
                                        <span :class="query.trim() && pd.toLowerCase().includes(query.trim().toLowerCase())
                                                ? 'bg-orange-500 text-white border-orange-400'
                                                : 'bg-black/5 dark:bg-white/[0.08] border-black/10 dark:border-white/12 text-[#3F2E22] dark:text-zinc-200'"
                                              class="px-2.5 py-0.5 rounded-full border text-[10px] font-medium leading-tight"
                                              x-text="pd"></span>
                                    </template>
                                    <template x-if="pendampingTags(rm).length === 0">
                                        <span class="text-[11px] text-[#6B5748] dark:text-zinc-500">Belum ditentukan</span>
                                    </template>
                                </div>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- MODE 2: 3D INTERACTIVE BUILDING (Drag-to-Orbit + Multi-Floor Stack) --}}
    <div x-show="mode === '3d' && rooms.length > 0" style="display:none"
         class="bg-[#0B0705] text-white p-4 sm:p-7 space-y-5 select-none">
        {{-- Camera Toolbar --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-orange-400/15 text-xs">
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex p-1 rounded-full bg-white/5 border border-orange-400/20">
                    <button type="button" @click="setPreset(-16, 44, true)" class="px-2.5 py-1 rounded-full hover:bg-orange-500/20 font-semibold cursor-pointer">Isometrik</button>
                    <button type="button" @click="setPreset(0, 60, true)" class="px-2.5 py-1 rounded-full hover:bg-orange-500/20 font-semibold cursor-pointer">Tampak Atas</button>
                    <button type="button" @click="setPreset(0, 18, false)" class="px-2.5 py-1 rounded-full hover:bg-orange-500/20 font-semibold cursor-pointer">Depan</button>
                </div>

                <label class="flex items-center gap-2">
                    <span class="text-zinc-400">Putar</span>
                    <input type="range" min="-45" max="45" x-model.number="yaw" class="w-16 sm:w-20 accent-orange-500 cursor-pointer">
                    <span class="font-mono text-[11px] text-amber-300 w-7" x-text="yaw + '°'"></span>
                </label>

                <label class="flex items-center gap-2">
                    <span class="text-zinc-400">Sudut</span>
                    <input type="range" min="15" max="65" x-model.number="pitch" class="w-16 sm:w-20 accent-orange-500 cursor-pointer">
                    <span class="font-mono text-[11px] text-amber-300 w-7" x-text="pitch + '°'"></span>
                </label>

                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" x-model="exploded" class="accent-orange-500 w-3.5 h-3.5">
                    <span class="text-zinc-300 font-medium">Renggangkan</span>
                </label>
            </div>

            <span class="text-[11px] text-amber-300/85 inline-flex items-center gap-1.5">
                <i data-lucide="move" class="w-3.5 h-3.5"></i> Geser area 3D untuk memutar bangunan
            </span>
        </div>

        {{-- Interactive 3D Liquid Glass Viewport --}}
        <div class="relative py-8 sm:py-10 px-2 sm:px-6 overflow-hidden rounded-[28px] border border-orange-400/20 bg-gradient-to-br from-[#0B0704] via-[#150D08] to-[#080503] cursor-grab active:cursor-grabbing"
             style="perspective: 1700px; background-image: radial-gradient(rgba(251,146,60,0.18) 1px, transparent 1px); background-size: 24px 24px;"
             @pointerdown="startDrag($event)"
             @pointermove.window="onDrag($event)"
             @pointerup.window="endDrag()">

            <div class="mx-auto max-w-5xl transition-transform duration-150 ease-out origin-center scale-[0.80] sm:scale-[0.95] lg:scale-100"
                 :style="`transform-style: preserve-3d; transform: rotateX(${pitch}deg) rotateZ(${yaw}deg);`">
                <div class="flex flex-col" :class="exploded ? 'gap-8 sm:gap-10' : 'gap-4'" style="transform-style: preserve-3d;">
                    <template x-for="(group, fIdx) in groupedByFloorDesc" :key="group.floor">
                        <div class="relative rounded-[24px] border border-orange-300/30 bg-white/[0.06] backdrop-blur-xl p-4 sm:p-5 shadow-[inset_0_1.5px_0_rgba(255,224,185,0.28),0_24px_0_-4px_rgba(16,9,5,0.88),0_32px_60px_rgba(0,0,0,0.7)]"
                             :style="`transform-style: preserve-3d; transform: translateZ(${(groupedByFloorDesc.length - 1 - fIdx) * (exploded ? 26 : 8)}px);`">
                            <div class="flex items-center justify-between mb-3.5 pb-2 border-b border-white/15">
                                <div class="flex items-center gap-2.5">
                                    <span class="px-3 py-0.5 rounded-full bg-orange-500/25 border border-orange-400/45 text-amber-200 text-[11px] font-bold uppercase tracking-wider" x-text="group.floor"></span>
                                    <span class="text-xs text-zinc-300" x-text="group.items.length + ' Ruang'"></span>
                                </div>
                                <span class="text-[10px] font-mono text-amber-300/85">ELEVATION +<span x-text="(groupedByFloorDesc.length - 1 - fIdx) * 4"></span>m</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3" style="transform-style: preserve-3d;">
                                <template x-for="(rm, rIdx) in group.items" :key="rm.namaRuang + '-' + rIdx">
                                    <button type="button" @click.stop="activeRoom = rm"
                                            :style="activeRoom?.namaRuang === rm.namaRuang || isMatch(rm) ? 'transform: translateZ(24px);' : 'transform: translateZ(8px);'"
                                            :class="[
                                                isMatch(rm)
                                                    ? 'bg-gradient-to-br from-orange-600/80 to-amber-600/75 border-amber-200/80 shadow-[inset_0_1.5px_0_rgba(255,255,255,0.45),0_14px_0_-3px_#431407,0_22px_34px_rgba(249,115,22,0.45)]'
                                                    : 'bg-white/[0.08] border-orange-200/22 hover:bg-white/[0.14] hover:border-amber-300/70 shadow-[inset_0_1px_0_rgba(255,224,185,0.24),0_10px_0_-3px_rgba(12,7,4,0.85),0_16px_25px_rgba(0,0,0,0.5)]',
                                                query.trim() && !isMatch(rm) ? 'opacity-30' : 'opacity-100'
                                            ]"
                                            class="relative rounded-[20px] border backdrop-blur-md p-3.5 text-left transition-all duration-200 cursor-pointer flex flex-col justify-between gap-2 min-h-[124px]">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full bg-black/55 border border-orange-300/35 font-mono text-xs font-bold text-amber-300" x-text="rm.namaRuang"></span>
                                            <span class="text-[9px] font-mono text-amber-200/80" x-text="pendampingTags(rm).length + ' Pdp'"></span>
                                        </div>
                                        <div class="space-y-0.5">
                                            <template x-for="(cls, cIdx) in (rm.kelas || [])" :key="cIdx">
                                                <p class="font-display text-xs sm:text-sm font-bold text-white leading-tight" x-text="cls"></p>
                                            </template>
                                        </div>
                                        <div class="pt-1.5 border-t border-white/10 space-y-0.5">
                                            <p class="text-[10px] font-semibold text-amber-300 truncate" x-show="rm.pemateri" x-text="rm.pemateri"></p>
                                            <p class="text-[10px] text-zinc-300 line-clamp-2 leading-tight" x-text="pendampingTags(rm).join(', ') || '—'"></p>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- MODE 3: CLEAN TABULAR VIEW --}}
    <div x-show="mode === 'list' && rooms.length > 0" style="display:none" class="overflow-x-auto">
        <table class="w-full text-left text-xs min-w-[680px]">
            <thead class="bg-white/45 dark:bg-white/[0.04] border-b border-white/40 dark:border-orange-400/15 text-[#6B5748] dark:text-amber-300/80 uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3.5">Ruang</th>
                    <th class="px-4 py-3.5">Kelas / Rombel</th>
                    <th class="px-4 py-3.5">Pemateri (Ustadz)</th>
                    <th class="px-4 py-3.5">Pendamping (3+)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-black/5 dark:divide-white/10">
                <template x-for="(rm, idx) in filteredRooms" :key="rm.namaRuang + '-' + idx">
                    <tr @click="activeRoom = rm" class="hover:bg-orange-500/10 cursor-pointer transition-colors"
                        :class="isMatch(rm) ? 'bg-orange-500/15' : ''">
                        <td class="px-5 py-3.5 align-top">
                            <p class="font-mono font-bold text-sm text-[#1A120C] dark:text-white" x-text="'R. ' + rm.namaRuang"></p>
                            <p class="text-[11px] text-[#6B5748] dark:text-zinc-400" x-text="detectFloor(rm)"></p>
                        </td>
                        <td class="px-4 py-3.5 align-top">
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="(cls, cIdx) in (rm.kelas || [])" :key="cIdx">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-white/75 dark:bg-white/10 border border-white/80 dark:border-white/12 font-bold text-[#1A120C] dark:text-white" x-text="cls"></span>
                                </template>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 align-top font-semibold text-orange-700 dark:text-amber-300" x-text="rm.pemateri || '—'"></td>
                        <td class="px-4 py-3.5 align-top">
                            <div class="flex flex-wrap gap-1">
                                <template x-for="(pd, pIdx) in pendampingTags(rm)" :key="pIdx">
                                    <span class="px-2 py-0.5 rounded-md bg-orange-500/12 border border-orange-400/20 text-[11px] font-medium text-[#1A120C] dark:text-zinc-200" x-text="pd"></span>
                                </template>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- Selected Room Inspector Bar --}}
    <div x-show="activeRoom" style="display:none" class="px-4 sm:px-6 py-4 bg-gradient-to-r from-[#2D1408]/95 via-[#1F0E06]/95 to-[#150A04]/95 backdrop-blur-xl border-t border-orange-400/30 text-white space-y-2.5 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-3 py-1 rounded-full bg-gradient-to-r from-orange-500 to-amber-500 text-white font-mono font-bold" x-text="'Ruang ' + (activeRoom?.namaRuang || '')"></span>
                <span class="text-amber-200 font-semibold" x-text="activeRoom ? detectFloor(activeRoom) : ''"></span>
                <span class="font-display font-bold text-sm" x-text="(activeRoom?.kelas || []).join(' · ')"></span>
            </div>
            <button type="button" @click="activeRoom = null" class="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-white/90 font-semibold cursor-pointer">Tutup &times;</button>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-5 pt-1 border-t border-white/10">
            <div x-show="activeRoom?.pemateri" class="inline-flex items-center gap-1.5 text-amber-300 font-semibold shrink-0">
                <span class="px-2 py-0.5 rounded bg-orange-500/25 border border-orange-400/35 text-[10px] font-mono uppercase">Pemateri</span>
                <span x-text="activeRoom?.pemateri"></span>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[10px] font-mono uppercase text-zinc-400 mr-1">Pendamping:</span>
                <template x-for="(pd, idx) in (activeRoom ? pendampingTags(activeRoom) : [])" :key="idx">
                    <span class="px-2.5 py-0.5 rounded-full bg-white/10 border border-white/15 text-[11px] font-medium text-white" x-text="pd"></span>
                </template>
            </div>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
    function roomSpatialWidget() {
        return {
            mode: '2d',
            query: '',
            floorFilter: 'Semua',
            activeRoom: null,
            yaw: -15,
            pitch: 44,
            exploded: true,
            dragging: false,
            lastX: 0,
            lastY: 0,
            setPreset(y, p, ex) {
                this.yaw = y;
                this.pitch = p;
                this.exploded = ex;
            },
            startDrag(e) {
                if (e.target.closest('button')) return;
                this.dragging = true;
                this.lastX = e.clientX;
                this.lastY = e.clientY;
            },
            onDrag(e) {
                if (!this.dragging) return;
                const dx = e.clientX - this.lastX;
                const dy = e.clientY - this.lastY;
                this.lastX = e.clientX;
                this.lastY = e.clientY;
                this.yaw = Math.max(-45, Math.min(45, Math.round(this.yaw + dx * 0.3)));
                this.pitch = Math.max(15, Math.min(65, Math.round(this.pitch - dy * 0.25)));
            },
            endDrag() {
                this.dragging = false;
            },
            get currentPengajian() {
                if (typeof this.spatialSource === 'function') return this.spatialSource();
                return this.selected || null;
            },
            get rooms() {
                return this.currentPengajian?.pembagianRuang || [];
            },
            pendampingTags(rm) {
                if (!rm) return [];
                if (Array.isArray(rm.pendampingList) && rm.pendampingList.length > 0) {
                    return rm.pendampingList.filter(Boolean);
                }
                return String(rm.pendamping || '').split(/[,;\n]/).map(s => s.trim()).filter(Boolean);
            },
            detectFloor(rm) {
                if (rm.lantai && rm.lantai.trim()) return rm.lantai.trim();
                const m = String(rm.namaRuang || '').trim().match(/^(\d)/);
                return m ? `Lantai ${m[1]}` : 'Area Masjid';
            },
            get availableFloors() {
                const set = new Set(this.rooms.map(r => this.detectFloor(r)));
                return Array.from(set).sort();
            },
            get filteredRooms() {
                return this.rooms.filter(rm => this.floorFilter === 'Semua' || this.detectFloor(rm) === this.floorFilter);
            },
            get groupedByFloor() {
                const map = {};
                this.filteredRooms.forEach(rm => {
                    const fl = this.detectFloor(rm);
                    if (!map[fl]) map[fl] = { floor: fl, items: [] };
                    map[fl].items.push(rm);
                });
                return Object.values(map).sort((a, b) => a.floor.localeCompare(b.floor));
            },
            get groupedByFloorDesc() {
                return [...this.groupedByFloor].sort((a, b) => b.floor.localeCompare(a.floor));
            },
            isMatch(rm) {
                const q = this.query.trim().toLowerCase();
                if (!q) return false;
                return String(rm.namaRuang || '').toLowerCase().includes(q)
                    || String(rm.pemateri || '').toLowerCase().includes(q)
                    || this.pendampingTags(rm).some(p => p.toLowerCase().includes(q))
                    || (rm.kelas || []).some(c => String(c).toLowerCase().includes(q));
            }
        };
    }
</script>
@endpush
@endonce
