@extends('layouts.public')
@section('title', 'Gelar Terpal — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

@section('content')
<div x-data="guestTerpal(@js($pengajianList), @js($gelarList))">
    <section class="page-header">
        <div class="container stack-3">
            <div class="stack-2">
                <h1>Gelar Terpal</h1>
                <p class="caption prose">Pembagian lokasi terpal, pendamping, pembimbing, panitia, dan petugas per kelas.</p>
            </div>

            <div class="card-subtle grid-2" style="align-items: end;">
                <div class="field">
                    <label class="field-label" for="cari-terpal">Cari kelas atau lokasi terpal</label>
                    <input id="cari-terpal" type="search" x-model="search" placeholder="Contoh: XI PPLG 1 atau Serambi Utara" class="field-input">
                </div>

                <div class="field">
                    <span class="field-label" id="label-pilih-jadwal-terpal">Pilih jadwal pengajian</span>
                    <div class="btn-row" role="group" aria-labelledby="label-pilih-jadwal-terpal">
                        <button type="button"
                                class="btn-secondary"
                                :aria-pressed="(selectedPengajianId === 'all').toString()"
                                @click="selectedPengajianId = 'all'">Semua jadwal</button>
                        <template x-for="p in pengajianList" :key="p.id">
                            <button type="button"
                                    class="btn-secondary"
                                    :aria-pressed="(selectedPengajianId === p.id).toString()"
                                    @click="selectedPengajianId = p.id"
                                    x-text="p.tema"></button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="page-section" data-block aria-labelledby="heading-daftar-terpal">
        <div class="container stack-3">
            <h2 id="heading-daftar-terpal">Daftar penempatan (<span class="tabular" x-text="filtered.length"></span>)</h2>

            <template x-if="filtered.length === 0">
                <p class="empty-state">Belum ada data gelar terpal untuk saringan ini.</p>
            </template>

            <ul class="lined-list" x-show="filtered.length > 0">
                <template x-for="gt in filtered" :key="gt.id">
                    <li class="lined-item stack-2">
                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: var(--sp-2); align-items: baseline;">
                            <div>
                                <h3 x-text="gt.kelas"></h3>
                                <p class="caption" x-show="gt.tema" x-text="gt.tema"></p>
                            </div>
                            <div class="caption tabular">
                                <span class="fw-600" style="color: var(--ink);" x-text="gt.lokasi || 'Lokasi belum diatur'"></span>
                                <span> &middot; </span>
                                <span x-text="gt.tanggalHari || formatDate(gt.tanggal)"></span>
                            </div>
                        </div>

                        <div class="grid-2 caption">
                            <div class="stack-1">
                                <p><span class="fw-600" style="color: var(--ink);">Pendamping: </span><span x-text="namesOf(gt.pendamping)"></span></p>
                                <p><span class="fw-600" style="color: var(--ink);">Pembimbing: </span><span x-text="namesOf(gt.pembimbing)"></span></p>
                            </div>
                            <div class="stack-1">
                                <p><span class="fw-600" style="color: var(--ink);">Panitia: </span><span x-text="rolesOf(gt.panitia, 'jabatan')"></span></p>
                                <p><span class="fw-600" style="color: var(--ink);">Petugas: </span><span x-text="rolesOf(gt.petugas, 'tugas')"></span></p>
                            </div>
                        </div>

                        <p class="caption prose" x-show="gt.catatan" x-text="'Catatan: ' + gt.catatan"></p>
                    </li>
                </template>
            </ul>
        </div>
    </section>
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
            namesOf(arr) {
                const list = (arr || []).map(x => x.nama).filter(Boolean);
                return list.length ? list.join(', ') : 'Belum ditentukan';
            },
            rolesOf(arr, key) {
                const list = (arr || []).map(x => x[key] ? `${x.nama} (${x[key]})` : x.nama).filter(Boolean);
                return list.length ? list.join(', ') : 'Belum ditentukan';
            },
            formatDate(d) { return window.formatTanggalID(d); }
        };
    }
</script>
@endpush
@endsection
