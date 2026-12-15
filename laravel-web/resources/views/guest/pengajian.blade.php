@extends('layouts.public')
@section('title', 'Jadwal Pengajian — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

@section('content')
<div x-data="guestPengajian(@js($pengajianList))">
    <section class="page-header">
        <div class="container stack-4">
            <div class="stack-2">
                <h1>Jadwal Pengajian Malam</h1>
                <p class="caption prose">Pilih agenda untuk membaca pembagian ruangan, pemateri, pendamping, dan urutan acara.</p>
            </div>

            <div class="card-subtle grid-2" style="align-items: end;">
                <div class="field">
                    <label class="field-label" for="cari-pengajian">Cari tema, tempat, kelas, atau ruangan</label>
                    <input id="cari-pengajian" type="search" x-model="search" placeholder="Contoh: Kelas X atau Aula Utama" class="field-input">
                </div>

                <div class="field">
                    <span class="field-label" id="label-status-pengajian">Saring menurut status</span>
                    <div class="btn-row" role="group" aria-labelledby="label-status-pengajian">
                        <template x-for="st in [{k:'all',l:'Semua'},{k:'upcoming',l:'Akan datang'},{k:'ongoing',l:'Berlangsung'},{k:'selesai',l:'Selesai'}]" :key="st.k">
                            <button type="button"
                                    class="btn-secondary"
                                    :aria-pressed="(statusFilter === st.k).toString()"
                                    @click="statusFilter = st.k"
                                    x-text="st.l"></button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Daftar Agenda Bergaya Museum / Institusi (Garis horizontal 1px, tanpa kotak kartu) --}}
    <section class="page-section" data-block aria-labelledby="heading-daftar-pengajian">
        <div class="container stack-3">
            <div class="section-head" style="margin-bottom: 0;">
                <h2 id="heading-daftar-pengajian">Daftar agenda (<span class="tabular" x-text="filtered.length"></span>)</h2>
                <p class="caption" x-show="filtered.length > 0">Pilih baris jadwal untuk melihat rincian ruangan dan acara di bawah.</p>
            </div>

            <template x-if="filtered.length === 0">
                <p class="empty-state">Belum ada agenda yang sesuai dengan pencarian.</p>
            </template>

            <ul class="lined-list" x-show="filtered.length > 0">
                <template x-for="p in filtered" :key="p.id">
                    <li class="lined-item" style="padding: 0;">
                        <button type="button"
                                @click="selectAgenda(p)"
                                class="agenda-row-btn"
                                :class="selected?.id === p.id ? 'is-active' : ''"
                                :aria-pressed="(selected?.id === p.id).toString()">
                            <div class="stack-1">
                                <span class="museum-date" x-text="formatShortDate(p.tanggal)"></span>
                                <span class="caption tabular" style="display: block;" x-text="firstTime(p) !== '—' ? 'Pukul ' + firstTime(p) : 'Waktu menyusul'"></span>
                            </div>

                            <div class="stack-1">
                                <span class="museum-title" style="display: block;" x-text="p.tema"></span>
                                <span class="caption tabular" x-text="(p.pembagianRuang || []).length + ' ruang · ' + (p.daftarKelas || []).length + ' kelas'"></span>
                            </div>

                            <div class="stack-1 caption">
                                <span style="display: block; color: var(--ink);" x-show="firstSpeaker(p)" x-text="firstSpeaker(p)"></span>
                                <span style="display: block;" x-text="p.lokasi || '—'"></span>
                            </div>

                            <span class="status-badge" :class="p.status === 'ongoing' ? 'is-accent' : ''">
                                <span :class="p.status === 'ongoing' ? 'geo-dot' : 'geo-square'" aria-hidden="true"></span>
                                <span x-text="statusLabel(p.status)"></span>
                            </span>
                        </button>
                    </li>
                </template>
            </ul>
        </div>
    </section>

    {{-- Rincian Agenda Terpilih --}}
    <section id="rincian-pengajian" class="page-section has-double-rule is-subtle" data-block x-show="selected" x-cloak aria-labelledby="heading-rincian-pengajian">
        <div class="container stack-5">
            <div class="card card-accent stack-2">
                <div style="display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: var(--sp-2);">
                    <h2 id="heading-rincian-pengajian" x-text="selected?.tema"></h2>
                    <span class="status-badge" :class="selected?.status === 'ongoing' ? 'is-accent' : ''">
                        <span :class="selected?.status === 'ongoing' ? 'geo-dot' : 'geo-square'" aria-hidden="true"></span>
                        <span x-text="statusLabel(selected?.status)"></span>
                    </span>
                </div>

                <div class="agenda-meta-row tabular">
                    <span x-text="formatDate(selected?.tanggal)"></span>
                    <span x-show="selected?.lokasi" x-text="'Tempat: ' + selected?.lokasi"></span>
                    <span x-text="(selected?.pembagianRuang || []).length + ' ruang'"></span>
                    <span x-text="(selected?.daftarKelas || []).length + ' kelas'"></span>
                </div>

                <p class="prose caption" x-show="selected?.catatan" x-text="'Catatan: ' + selected?.catatan"></p>
            </div>

            {{-- Peta Pembagian Ruangan --}}
            <div class="stack-3">
                <h3>Peta pembagian ruangan</h3>
                @include('components.room-spatial-map')
            </div>

            {{-- Urutan Acara --}}
            <div class="stack-3" x-show="(selected?.jadwal || []).length > 0">
                <h3>Urutan acara</h3>
                <ul class="lined-list">
                    <template x-for="(j, i) in (selected?.jadwal || [])" :key="i">
                        <li class="lined-item museum-row">
                            <span class="museum-date" x-text="j.waktu || '—'"></span>
                            <div class="stack-1">
                                <p class="fw-600" x-text="j.kegiatan"></p>
                                <p class="caption prose" x-show="j.keterangan" x-text="j.keterangan"></p>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>

            {{-- Pemateri, Pendamping, Panitia, Petugas, Daftar Kelas --}}
            <div class="grid-2">
                <div class="card stack-3">
                    <h3>Pemateri dan pendamping</h3>

                    <div class="stack-1">
                        <p class="caption fw-600">Pemateri / pembimbing</p>
                        <template x-if="(selected?.pembimbing || []).length === 0">
                            <p class="caption">Belum ditentukan.</p>
                        </template>
                        <ul class="lined-list" x-show="(selected?.pembimbing || []).length > 0">
                            <template x-for="(pb, i) in (selected?.pembimbing || [])" :key="i">
                                <li class="lined-item">
                                    <span class="fw-600" x-text="pb.nama"></span>
                                    <span class="caption" x-show="pb.jabatan" x-text="' — ' + pb.jabatan"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div class="stack-1">
                        <p class="caption fw-600">Pendamping</p>
                        <template x-if="(selected?.pendamping || []).length === 0">
                            <p class="caption">Belum ditentukan.</p>
                        </template>
                        <ul class="lined-list" x-show="(selected?.pendamping || []).length > 0">
                            <template x-for="(pd, i) in (selected?.pendamping || [])" :key="i">
                                <li class="lined-item">
                                    <span class="fw-600" x-text="pd.nama"></span>
                                    <span class="caption" x-show="pd.jabatan" x-text="' — ' + pd.jabatan"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>

                <div class="card stack-3">
                    <h3>Panitia dan kelas peserta</h3>

                    <div class="stack-1">
                        <p class="caption fw-600">Panitia dan petugas</p>
                        <template x-if="(selected?.panitia || []).length === 0 && (selected?.petugas || []).length === 0">
                            <p class="caption">Belum ditentukan.</p>
                        </template>
                        <ul class="lined-list" x-show="(selected?.panitia || []).length > 0 || (selected?.petugas || []).length > 0">
                            <template x-for="(p, i) in (selected?.panitia || [])" :key="'pn-' + i">
                                <li class="lined-item" style="display: flex; justify-content: space-between; gap: var(--sp-2);">
                                    <span class="fw-600" x-text="p.nama"></span>
                                    <span class="caption" x-text="p.jabatan || 'Panitia'"></span>
                                </li>
                            </template>
                            <template x-for="(p, i) in (selected?.petugas || [])" :key="'pt-' + i">
                                <li class="lined-item" style="display: flex; justify-content: space-between; gap: var(--sp-2);">
                                    <span class="fw-600" x-text="p.nama"></span>
                                    <span class="caption" x-text="p.tugas || 'Petugas'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div class="stack-1">
                        <p class="caption fw-600">Daftar kelas peserta</p>
                        <p x-text="(selected?.daftarKelas || []).length ? selected.daftarKelas.join(', ') : 'Belum ditentukan.'"></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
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
            selectAgenda(p) {
                this.selected = p;
                const el = document.getElementById('rincian-pengajian');
                if (el) el.scrollIntoView({ behavior: 'auto', block: 'start' });
            },
            firstTime(p) {
                return p?.jadwal?.[0]?.waktu || '—';
            },
            firstSpeaker(p) {
                if (p?.pembimbing?.[0]?.nama) return p.pembimbing[0].nama;
                const rm = (p?.pembagianRuang || []).find(r => r.pemateri);
                return rm ? rm.pemateri : '';
            },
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
                        (r.pemateri || '').toLowerCase().includes(q) ||
                        (r.kelas || []).some(c => c.toLowerCase().includes(q))
                    );
                    return inMeta || inKelas || inRooms;
                });
            },
            formatDate(d) { return window.formatTanggalID(d); },
            formatShortDate(d) { return window.formatTanggalPendekID(d); },
            statusLabel(s) {
                return s === 'upcoming' ? 'Akan datang' : (s === 'ongoing' ? 'Berlangsung' : 'Selesai');
            }
        };
    }
</script>
@endpush
@endsection
