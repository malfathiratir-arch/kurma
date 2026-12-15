@extends('layouts.public')
@section('title', 'Struktur Organisasi — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

@section('content')
@php
    $byDiv = [
        'ketua' => [],
        'wakil' => [],
        'media' => [],
        'pendakwah' => [],
        'harian' => [],
        'anggota' => [],
    ];
    foreach ($pengurusList as $pg) {
        $d = $pg['divisi'] ?? 'anggota';
        if (!isset($byDiv[$d])) $d = 'anggota';
        $byDiv[$d][] = $pg;
    }
@endphp

<div x-data="{ searchAnggota: '' }">
    <section class="page-header">
        <div class="container page-header-row">
            <div class="stack-2">
                <h1>Struktur Organisasi</h1>
                <p class="caption prose">Susunan pengurus mulai dari ketua, wakil ketua, bagian media, pendakwah, harian, hingga anggota.</p>
            </div>
            <p class="caption tabular">Total tercatat: <strong style="color: var(--ink);">{{ count($pengurusList) }} orang</strong></p>
        </div>
    </section>

    {{-- Pimpinan: Ketua & Wakil --}}
    <section class="page-section" data-block aria-labelledby="heading-pimpinan">
        <div class="container stack-4">
            <h2 id="heading-pimpinan">Pimpinan organisasi</h2>

            <div class="grid-2">
                <div class="card card-brass stack-3">
                    <h3>Ketua Kurma</h3>
                    @forelse($byDiv['ketua'] as $k)
                        <div style="display: flex; align-items: center; gap: var(--sp-3);">
                            @if(!empty($k['foto']))
                                <img src="{{ $k['foto'] }}" alt="{{ $k['nama'] }}" width="56" height="56"
                                     style="width: 56px; height: 56px; object-fit: cover; border-radius: var(--radius-control); border: var(--border-w) solid var(--border); flex-shrink: 0;">
                            @endif
                            <div class="stack-1">
                                <p class="fw-600">{{ $k['nama'] }}</p>
                                <p class="caption">{{ $k['jabatan'] }}@if(!empty($k['kelas'])) &middot; {{ $k['kelas'] }}@endif</p>
                            </div>
                        </div>
                    @empty
                        <p class="caption">Belum diisi.</p>
                    @endforelse
                </div>

                <div class="card card-brass stack-3">
                    <h3>Wakil Kurma</h3>
                    @forelse($byDiv['wakil'] as $w)
                        <div style="display: flex; align-items: center; gap: var(--sp-3);">
                            @if(!empty($w['foto']))
                                <img src="{{ $w['foto'] }}" alt="{{ $w['nama'] }}" width="56" height="56"
                                     style="width: 56px; height: 56px; object-fit: cover; border-radius: var(--radius-control); border: var(--border-w) solid var(--border); flex-shrink: 0;">
                            @endif
                            <div class="stack-1">
                                <p class="fw-600">{{ $w['nama'] }}</p>
                                <p class="caption">{{ $w['jabatan'] }}@if(!empty($w['kelas'])) &middot; {{ $w['kelas'] }}@endif</p>
                            </div>
                        </div>
                    @empty
                        <p class="caption">Belum diisi.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    {{-- Bagian / Divisi --}}
    <section class="page-section is-subtle has-double-rule" data-block aria-labelledby="heading-bagian">
        <div class="container stack-4">
            <h2 id="heading-bagian">Bagian kepengurusan</h2>

            <div class="grid-3">
                @foreach([
                    ['key' => 'media', 'title' => 'Bagian Media', 'subtitle' => 'Publikasi, desain, dan dokumentasi'],
                    ['key' => 'pendakwah', 'title' => 'Bagian Pendakwah', 'subtitle' => 'Materi kajian, pembawa acara, dan tilawah'],
                    ['key' => 'harian', 'title' => 'Bagian Harian', 'subtitle' => 'Sekretariat, kas, dan operasional'],
                ] as $div)
                    <div class="card stack-3">
                        <div class="stack-1">
                            <div style="display: flex; justify-content: space-between; align-items: baseline; gap: var(--sp-2);">
                                <h3>{{ $div['title'] }}</h3>
                                <span class="caption tabular">{{ count($byDiv[$div['key']]) }} orang</span>
                            </div>
                            <p class="caption">{{ $div['subtitle'] }}</p>
                        </div>

                        @if(count($byDiv[$div['key']]) > 0)
                            <ul class="lined-list">
                                @foreach($byDiv[$div['key']] as $m)
                                    <li class="lined-item" style="display: flex; align-items: center; gap: var(--sp-3);">
                                        @if(!empty($m['foto']))
                                            <img src="{{ $m['foto'] }}" alt="{{ $m['nama'] }}" width="40" height="40" loading="lazy"
                                                 style="width: 40px; height: 40px; object-fit: cover; border-radius: var(--radius-control); border: var(--border-w) solid var(--border); flex-shrink: 0;">
                                        @endif
                                        <div class="stack-1">
                                            <p class="fw-600">{{ $m['nama'] }}</p>
                                            <p class="caption">{{ $m['jabatan'] }}@if(!empty($m['kelas'])) &middot; {{ $m['kelas'] }}@endif</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="caption">Belum ada anggota pada bagian ini.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Daftar Anggota --}}
    <section class="page-section has-double-rule" data-block aria-labelledby="heading-anggota">
        <div class="container stack-4">
            <div class="page-header-row">
                <h2 id="heading-anggota">Anggota (<span class="tabular">{{ count($byDiv['anggota']) }}</span>)</h2>
                <div class="field" style="min-width: 260px;">
                    <label class="field-label" for="cari-anggota">Cari nama anggota atau kelas</label>
                    <input id="cari-anggota" type="search" x-model="searchAnggota" placeholder="Ketik nama atau kelas" class="field-input">
                </div>
            </div>

            @if(count($byDiv['anggota']) > 0)
                <ul class="lined-list">
                    @foreach($byDiv['anggota'] as $a)
                        @php
                            $searchKey = strtolower(($a['nama'] ?? '') . ' ' . ($a['kelas'] ?? '') . ' ' . ($a['jabatan'] ?? ''));
                        @endphp
                        <li class="lined-item"
                            x-show="!searchAnggota.trim() || @js($searchKey).includes(searchAnggota.trim().toLowerCase())"
                            style="display: flex; justify-content: space-between; align-items: baseline; gap: var(--sp-3); flex-wrap: wrap;">
                            <span class="fw-600">{{ $a['nama'] }}</span>
                            <span class="caption">{{ trim(($a['kelas'] ?? '') . ' · ' . ($a['jabatan'] ?? ''), ' ·') ?: 'Anggota' }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="empty-state">Belum ada anggota terdaftar.</p>
            @endif
        </div>
    </section>
</div>
@endsection
