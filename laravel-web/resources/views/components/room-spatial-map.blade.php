{{-- Peta Pembagian Ruangan: Denah Arsitektural 2D (Shared Hairline), Denah 3D, dan Tabel --}}
<div x-data="roomSpatialWidget()" class="stack-4">
    <div class="card-subtle stack-3">
        <div class="page-header-row">
            <div class="stack-1">
                <h3 x-text="currentPengajian?.tema || 'Pembagian ruangan'"></h3>
                <p class="caption tabular">
                    <span x-text="window.formatTanggalID(currentPengajian?.tanggal)"></span>
                    <span> &middot; </span>
                    <span x-text="rooms.length + ' ruang terjadwal'"></span>
                </p>
            </div>

            <div class="btn-row" role="group" aria-label="Pilih tampilan peta ruangan">
                <button type="button" class="btn-secondary" :aria-pressed="(mode === '2d').toString()" @click="mode = '2d'">Denah 2D</button>
                <button type="button" class="btn-secondary" :aria-pressed="(mode === '3d').toString()" @click="mode = '3d'">Denah 3D</button>
                <button type="button" class="btn-secondary" :aria-pressed="(mode === 'list').toString()" @click="mode = 'list'">Tabel</button>
            </div>
        </div>

        <div class="grid-2" style="align-items: end;">
            <div class="field">
                <label class="field-label" for="cari-ruang-denah">Cari kelas, nomor ruangan, pemateri, atau pendamping</label>
                <input id="cari-ruang-denah" type="search" x-model="query" placeholder="Contoh: 221, PPLG X-1, atau nama pemateri" class="field-input">
            </div>

            <div class="field">
                <span class="field-label" id="label-filter-lantai">Saring menurut lantai</span>
                <div class="btn-row" role="group" aria-labelledby="label-filter-lantai">
                    <button type="button" class="btn-secondary" :aria-pressed="(floorFilter === 'Semua').toString()" @click="floorFilter = 'Semua'">Semua lantai</button>
                    <template x-for="fl in availableFloors" :key="fl">
                        <button type="button" class="btn-secondary" :aria-pressed="(floorFilter === fl).toString()" @click="floorFilter = fl" x-text="fl"></button>
                    </template>
                </div>
            </div>
        </div>

        <div class="blueprint-legend" aria-label="Keterangan status ruangan">
            <span class="status-badge is-accent">
                <span class="geo-dot" aria-hidden="true"></span>
                <span>Tersedia / Cocok</span>
            </span>
            <span class="status-badge">
                <span class="geo-square" aria-hidden="true"></span>
                <span>Terpakai / Terjadwal</span>
            </span>
        </div>
    </div>

    <template x-if="rooms.length === 0">
        <p class="empty-state">Pembagian ruangan belum diatur untuk jadwal ini.</p>
    </template>

    {{-- MODE 1: DENAH ARSITEKTURAL 2D (Shared 1px Hairline Borders) --}}
    <div x-show="mode === '2d' && rooms.length > 0" class="stack-5">
        <template x-for="group in groupedByFloor" :key="group.floor">
            <div class="stack-3">
                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: var(--sp-2);">
                    <h3 x-text="group.floor"></h3>
                    <span class="caption tabular" x-text="group.items.length + ' ruang'"></span>
                </div>

                <div class="blueprint-grid">
                    <template x-for="(rm, idx) in group.items" :key="rm.namaRuang + '-' + idx">
                        <button type="button"
                                @click="activeRoom = rm"
                                class="room-cell"
                                :class="{
                                    'is-match': isMatch(rm),
                                    'is-dimmed': query.trim() && !isMatch(rm)
                                }">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: var(--sp-2);">
                                <span class="room-code" x-text="'R. ' + rm.namaRuang"></span>
                                <span class="status-badge" :class="roomIsAvailable(rm) || isMatch(rm) ? 'is-accent' : ''">
                                    <span :class="roomIsAvailable(rm) || isMatch(rm) ? 'geo-dot' : 'geo-square'" aria-hidden="true"></span>
                                    <span x-text="roomStatusText(rm)"></span>
                                </span>
                            </div>

                            <div class="stack-1">
                                <p class="fw-600" x-text="(rm.kelas || []).length ? rm.kelas.join(', ') : 'Belum ditempati kelas'"></p>
                                <p class="caption" x-show="rm.pemateri" x-text="'Pemateri: ' + rm.pemateri"></p>
                            </div>

                            <p class="caption" style="padding-top: var(--sp-2); border-top: var(--border-w) solid var(--border);">
                                <span x-text="'Pendamping (' + pendampingTags(rm).length + '): '"></span>
                                <span x-text="pendampingTags(rm).length ? pendampingTags(rm).join(', ') : 'Belum ditentukan'"></span>
                            </p>
                        </button>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- MODE 2: DENAH 3D --}}
    <div x-show="mode === '3d' && rooms.length > 0" x-cloak class="stack-3">
        <div class="card stack-3">
            <div class="btn-row">
                <button type="button" class="btn-secondary" @click="setPreset(-16, 44, true)">Sudut isometrik</button>
                <button type="button" class="btn-secondary" @click="setPreset(0, 60, true)">Tampak atas</button>
                <button type="button" class="btn-secondary" @click="setPreset(0, 18, false)">Tampak depan</button>
            </div>

            <div class="grid-3">
                <div class="field">
                    <label class="field-label tabular" for="slider-yaw" x-text="'Putar horizontal (' + yaw + ' derajat)'"></label>
                    <input id="slider-yaw" type="range" min="-45" max="45" x-model.number="yaw">
                </div>
                <div class="field">
                    <label class="field-label tabular" for="slider-pitch" x-text="'Kemiringan (' + pitch + ' derajat)'"></label>
                    <input id="slider-pitch" type="range" min="15" max="65" x-model.number="pitch">
                </div>
                <div class="field" style="justify-content: center;">
                    <label style="display: inline-flex; align-items: center; gap: var(--sp-2); min-height: var(--touch-min); cursor: pointer;">
                        <input type="checkbox" x-model="exploded" style="width: 18px; height: 18px;">
                        <span class="field-label">Renggangkan jarak lantai</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="room-3d-stage"
             @pointerdown="startDrag($event)"
             @pointermove.window="onDrag($event)"
             @pointerup.window="endDrag()">
            <div style="margin: 0 auto; max-width: 960px; transform-origin: center;"
                 :style="`transform-style: preserve-3d; transform: rotateX(${pitch}deg) rotateZ(${yaw}deg);`">
                <div style="display: flex; flex-direction: column;" :style="`gap: ${exploded ? '24px' : '16px'}; transform-style: preserve-3d;`">
                    <template x-for="(group, fIdx) in groupedByFloorDesc" :key="group.floor">
                        <div class="room-3d-floor stack-3"
                             :style="`transform-style: preserve-3d; transform: translateZ(${(groupedByFloorDesc.length - 1 - fIdx) * (exploded ? 24 : 8)}px);`">
                            <div style="display: flex; justify-content: space-between; align-items: baseline;">
                                <span class="serif-title" x-text="group.floor"></span>
                                <span class="caption tabular" x-text="group.items.length + ' ruang'"></span>
                            </div>
                            <div class="blueprint-grid" style="transform-style: preserve-3d;">
                                <template x-for="(rm, rIdx) in group.items" :key="rm.namaRuang + '-' + rIdx">
                                    <button type="button"
                                            @click.stop="activeRoom = rm"
                                            class="room-cell"
                                            :class="{
                                                'is-match': isMatch(rm),
                                                'is-dimmed': query.trim() && !isMatch(rm)
                                            }">
                                        <div style="display: flex; justify-content: space-between; gap: var(--sp-2);">
                                            <span class="room-code" x-text="'R. ' + rm.namaRuang"></span>
                                            <span class="status-badge" :class="roomIsAvailable(rm) || isMatch(rm) ? 'is-accent' : ''">
                                                <span :class="roomIsAvailable(rm) || isMatch(rm) ? 'geo-dot' : 'geo-square'" aria-hidden="true"></span>
                                                <span x-text="roomStatusText(rm)"></span>
                                            </span>
                                        </div>
                                        <p class="fw-600" x-text="(rm.kelas || []).length ? rm.kelas.join(', ') : 'Belum ditempati kelas'"></p>
                                        <p class="caption" x-show="rm.pemateri" x-text="rm.pemateri"></p>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- MODE 3: TABEL --}}
    <div x-show="mode === 'list' && rooms.length > 0" x-cloak class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">Ruang</th>
                    <th scope="col">Lantai</th>
                    <th scope="col">Kelas</th>
                    <th scope="col">Pemateri</th>
                    <th scope="col">Pendamping</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="(rm, idx) in filteredRooms" :key="rm.namaRuang + '-' + idx">
                    <tr @click="activeRoom = rm" style="cursor: pointer;">
                        <td class="serif-title tabular" x-text="'R. ' + rm.namaRuang"></td>
                        <td x-text="detectFloor(rm)"></td>
                        <td x-text="(rm.kelas || []).join(', ') || '—'"></td>
                        <td x-text="rm.pemateri || '—'"></td>
                        <td x-text="pendampingTags(rm).join(', ') || 'Belum ditentukan'"></td>
                        <td>
                            <span class="status-badge" :class="roomIsAvailable(rm) || isMatch(rm) ? 'is-accent' : ''">
                                <span :class="roomIsAvailable(rm) || isMatch(rm) ? 'geo-dot' : 'geo-square'" aria-hidden="true"></span>
                                <span x-text="roomStatusText(rm)"></span>
                            </span>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- Detail Ruang Terpilih --}}
    <div x-show="activeRoom" x-cloak class="card card-accent stack-2" role="region" aria-live="polite" aria-label="Rincian ruangan terpilih">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: var(--sp-2);">
            <h3 class="tabular" x-text="'Rincian Ruang ' + (activeRoom?.namaRuang || '') + ' (' + (activeRoom ? detectFloor(activeRoom) : '') + ')'"></h3>
            <button type="button" class="btn-secondary" @click="activeRoom = null">Tutup rincian</button>
        </div>
        <p><span class="fw-600">Status: </span><span x-text="activeRoom ? roomStatusText(activeRoom) : ''"></span></p>
        <p><span class="fw-600">Kelas: </span><span x-text="(activeRoom?.kelas || []).join(', ') || 'Belum ditentukan'"></span></p>
        <p x-show="activeRoom?.pemateri"><span class="fw-600">Pemateri: </span><span x-text="activeRoom?.pemateri"></span></p>
        <p><span class="fw-600">Pendamping: </span><span x-text="(activeRoom && pendampingTags(activeRoom).length) ? pendampingTags(activeRoom).join(', ') : 'Belum ditentukan'"></span></p>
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
            roomIsAvailable(rm) {
                return !rm?.kelas || rm.kelas.length === 0;
            },
            roomStatusText(rm) {
                if (this.isMatch(rm)) return 'Cocok';
                return this.roomIsAvailable(rm) ? 'Tersedia' : 'Terpakai';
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
