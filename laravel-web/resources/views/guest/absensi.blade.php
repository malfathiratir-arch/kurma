@extends('layouts.public')
@section('title', 'Absensi Siswa — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

@section('content')
<div x-data="guestAbsensi(@js($absensiList), @js($tanggalList))">
    <section class="page-header">
        <div class="container stack-3">
            <div class="stack-2">
                <h1>Rekap Absensi Siswa</h1>
                <p class="caption prose">Daftar kehadiran pengajian per kelas dan rombel untuk pertemuan H1 sampai H5.</p>
            </div>

            <div class="card-subtle stack-3">
                <div class="grid-2">
                    <div class="field">
                        <label class="field-label" for="cari-absen-rombel">Cari rombel</label>
                        <input id="cari-absen-rombel" type="search" x-model="searchRombel" placeholder="Contoh: PPLG 1" class="field-input">
                    </div>
                    <div class="field">
                        <label class="field-label" for="cari-absen-nama">Cari nama siswa</label>
                        <input id="cari-absen-nama" type="search" x-model="searchNama" placeholder="Ketik nama siswa" class="field-input">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <span class="field-label" id="label-saring-kelas">Saring kelas</span>
                        <div class="btn-row" role="group" aria-labelledby="label-saring-kelas">
                            <template x-for="k in ['Semua', 'X', 'XI', 'XII']" :key="k">
                                <button type="button"
                                        class="btn-secondary"
                                        :aria-pressed="(kelas === k).toString()"
                                        @click="kelas = k"
                                        x-text="k === 'Semua' ? 'Semua kelas' : 'Kelas ' + k"></button>
                            </template>
                        </div>
                    </div>

                    <div class="field">
                        <span class="field-label" id="label-saring-lp">Jenis kelamin</span>
                        <div class="btn-row" role="group" aria-labelledby="label-saring-lp">
                            <template x-for="g in [{v:'Semua',l:'Semua'},{v:'L',l:'Laki-laki'},{v:'P',l:'Perempuan'}]" :key="g.v">
                                <button type="button"
                                        class="btn-secondary"
                                        :aria-pressed="(gender === g.v).toString()"
                                        @click="gender = g.v"
                                        x-text="g.l"></button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="page-section" data-block aria-labelledby="heading-daftar-absensi">
        <div class="container stack-5">
            <h2 id="heading-daftar-absensi" class="sr-only">Tabel kehadiran per rombel</h2>

            <template x-if="groups.length === 0">
                <p class="empty-state">Belum ada data siswa untuk saringan ini.</p>
            </template>

            <template x-for="g in groups" :key="g.kelas + '-' + g.rombel">
                <div class="stack-3">
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: var(--sp-2);">
                        <h2 x-text="'Kelas ' + g.kelas + ' — ' + g.rombel"></h2>
                        <span class="caption tabular" x-text="g.students.length + ' siswa'"></span>
                    </div>

                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col" class="center-col">No</th>
                                    <th scope="col">Nama</th>
                                    <th scope="col">Rayon</th>
                                    <th scope="col" class="center-col">L/P</th>
                                    <template x-for="(tgl, idx) in tanggal" :key="idx">
                                        <th scope="col" class="center-col tabular">
                                            <span x-text="'H' + (idx + 1)"></span>
                                            <span class="caption" style="display: block;" x-show="tgl" x-text="shortDate(tgl)"></span>
                                        </th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(s, idx) in g.students" :key="s.id">
                                    <tr>
                                        <td class="center-col tabular caption" x-text="idx + 1"></td>
                                        <td class="fw-600" x-text="s.nama"></td>
                                        <td class="caption" x-text="s.rayon || '—'"></td>
                                        <td class="center-col" x-text="s.gender || '—'"></td>
                                        <template x-for="(checked, h) in s.absensi" :key="h">
                                            <td class="center-col">
                                                <span class="status-text"
                                                      :class="checked ? 'is-accent' : ''"
                                                      x-text="checked ? 'Hadir' : '—'"></span>
                                            </td>
                                        </template>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>
        </div>
    </section>
</div>

@push('scripts')
<script>
    function guestAbsensi(rows, tanggal) {
        const order = { X: 0, XI: 1, XII: 2 };
        return {
            rows: rows || [],
            tanggal: (tanggal && tanggal.length === 5) ? tanggal : ['', '', '', '', ''],
            kelas: 'Semua',
            gender: 'Semua',
            searchRombel: '',
            searchNama: '',
            get groups() {
                const map = {};
                this.rows.forEach(r => {
                    const key = `${r.kelas}||${r.rombel}`;
                    if (!map[key]) map[key] = { kelas: r.kelas, rombel: r.rombel, students: [] };
                    map[key].students.push(r);
                });
                const qr = this.searchRombel.trim().toLowerCase();
                const qn = this.searchNama.trim().toLowerCase();
                return Object.values(map)
                    .sort((a, b) => ((order[a.kelas] ?? 9) - (order[b.kelas] ?? 9)) || a.rombel.localeCompare(b.rombel))
                    .filter(g => (this.kelas === 'Semua' || g.kelas === this.kelas) && (!qr || g.rombel.toLowerCase().includes(qr)))
                    .map(g => ({
                        ...g,
                        students: g.students.filter(s =>
                            (this.gender === 'Semua' || s.gender === this.gender) &&
                            (!qn || s.nama.toLowerCase().includes(qn))
                        )
                    }))
                    .filter(g => g.students.length > 0);
            },
            shortDate(d) {
                if (!d) return '';
                const dt = new Date(d);
                return Number.isNaN(dt.getTime()) ? d : dt.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
            }
        };
    }
</script>
@endpush
@endsection
