@extends('layouts.public')
@section('title', 'Jadwal Piket Masjid — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

@section('content')
<div x-data="{ gender: 'Semua' }">
    <section class="page-header">
        <div class="container page-header-row">
            <div class="stack-2">
                <h1>Jadwal Piket Masjid</h1>
                <p class="caption prose">Daftar petugas kebersihan Masjid Al-Ikram sebelum waktu shalat berjamaah.</p>
            </div>

            <div class="field">
                <span class="field-label" id="label-saring-piket">Kelompok petugas</span>
                <div class="btn-row" role="group" aria-labelledby="label-saring-piket">
                    @foreach(['Semua', 'Ikhwan', 'Akhwat'] as $g)
                        <button type="button"
                                class="btn-secondary"
                                :aria-pressed="(gender === '{{ $g }}').toString()"
                                @click="gender = '{{ $g }}'">{{ $g }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="page-section" data-block aria-labelledby="heading-daftar-piket">
        <div class="container stack-5">
            <h2 id="heading-daftar-piket" class="sr-only">Daftar jadwal piket</h2>

            @forelse($piketList as $piket)
                <div class="stack-3">
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: var(--sp-2);">
                        <h2 class="tabular">{{ \App\Support\KurmaFormat::tanggal($piket['tanggal'] ?? null) }}</h2>
                        <span class="caption tabular">{{ count($piket['petugas'] ?? []) }} petugas terjadwal &middot; Sebelum shalat</span>
                    </div>

                    @if(!empty($piket['petugas']))
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th scope="col">NIS</th>
                                        <th scope="col">Nama</th>
                                        <th scope="col">Rombel &amp; Rayon</th>
                                        <th scope="col">Tugas</th>
                                        <th scope="col">Kelompok</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($piket['petugas'] as $pt)
                                        @php $grp = $pt['gender'] ?? 'Ikhwan'; @endphp
                                        <tr x-show="gender === 'Semua' || gender === '{{ $grp }}'">
                                            <td class="tabular">{{ $pt['nis'] ?: '—' }}</td>
                                            <td class="fw-600">{{ $pt['nama'] }}</td>
                                            <td class="caption">{{ trim(($pt['rombel'] ?? '') . ' · ' . ($pt['rayon'] ?? ''), ' ·') ?: '—' }}</td>
                                            <td>{{ $pt['tugas'] ?: 'Umum' }}</td>
                                            <td><span class="status-text">{{ $grp }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="empty-state">Belum ada petugas pada tanggal ini.</p>
                    @endif
                </div>
            @empty
                <p class="empty-state">Belum ada jadwal piket.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
