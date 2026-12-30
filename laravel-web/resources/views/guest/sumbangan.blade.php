@extends('layouts.public')
@section('title', 'Kas dan Sumbangan — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

@section('content')
@php
    $totalMasuk = 0;
    $totalKeluar = 0;
    $perTipe = ['Infaq' => 0, 'Takziah' => 0, 'Acara' => 0];
    $latestDate = null;

    foreach ($sumbanganList as $s) {
        $nom = (float) ($s['nominal'] ?? 0);
        if ($nom >= 0) {
            $totalMasuk += $nom;
        } else {
            $totalKeluar += abs($nom);
        }
        $t = $s['tipe'] ?? 'Infaq';
        $perTipe[$t] = ($perTipe[$t] ?? 0) + $nom;
        $d = $s['updatedAt'] ?? $s['createdAt'] ?? $s['tanggal'] ?? null;
        if ($d && (!$latestDate || strcmp((string) $d, (string) $latestDate) > 0)) {
            $latestDate = $d;
        }
    }
    $saldo = $totalMasuk - $totalKeluar;
@endphp

<div x-data="{ tipe: 'Semua' }">
    <section class="page-header">
        <div class="container stack-2">
            <h1>Transparansi Kas dan Sumbangan</h1>
            <p class="caption prose">Laporan terbuka dana infaq, takziah, dan kegiatan organisasi.</p>
        </div>
    </section>

@if(request()->attributes->get('kurmaDisconnected') || request()->attributes->get('kurmaFailed:/sumbangan'))
    <p class="container page-section" role="status">Laporan kas belum dapat dimuat. <a class="underline" href="{{ url()->current() }}">Muat ulang</a></p>
@else
    <section class="page-section" data-block aria-labelledby="heading-saldo-kas">
        <div class="container stack-5">
            <h2 id="heading-saldo-kas" class="sr-only">Ringkasan keuangan</h2>

            {{-- Blok Ringkasan Laporan Keuangan Institusi --}}
            <div class="ledger-summary">
                <div class="ledger-hero-row">
                    <div class="stack-2">
                        <p class="caption">Saldo kas tercatat</p>
                        <p class="ledger-balance">{{ \App\Support\KurmaFormat::rupiah($saldo) }}</p>
                        <div class="agenda-meta-row tabular">
                            <span>{{ count($sumbanganList) }} transaksi tercatat</span>
                            @if($latestDate)
                                <span>Pembaruan data: {{ \App\Support\KurmaFormat::tanggal($latestDate) }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="ledger-io-grid">
                        <div class="stack-1" style="padding-left: var(--sp-3); border-left: 2px solid var(--accent);">
                            <p class="caption">Total pemasukan</p>
                            <p class="summary-value">{{ \App\Support\KurmaFormat::rupiah($totalMasuk) }}</p>
                        </div>
                        <div class="stack-1" style="padding-left: var(--sp-3); border-left: 2px solid var(--brass);">
                            <p class="caption">Total pengeluaran</p>
                            <p class="summary-value">{{ \App\Support\KurmaFormat::rupiah($totalKeluar) }}</p>
                        </div>
                    </div>
                </div>

                <div class="ledger-sub-strip">
                    @foreach($perTipe as $label => $amt)
                        <div class="stack-1">
                            <span class="caption">Kategori {{ $label }}</span>
                            <span class="serif-title tabular" style="font-size: 18px;">{{ \App\Support\KurmaFormat::rupiah($amt) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Kontrol Saring Kategori --}}
            <div class="field">
                <span class="field-label" id="label-saring-kas">Saring rincian mutasi menurut kategori</span>
                <div class="btn-row" role="group" aria-labelledby="label-saring-kas">
                    @foreach(['Semua', 'Infaq', 'Takziah', 'Acara'] as $t)
                        <button type="button"
                                class="btn-secondary"
                                :aria-pressed="(tipe === '{{ $t }}').toString()"
                                @click="tipe = '{{ $t }}'">{{ $t }}</button>
                    @endforeach
                </div>
            </div>

            {{-- Tabel Mutasi (Hanya garis horizontal 1px, tanpa garis vertikal) --}}
            @if(count($sumbanganList) > 0)
                <div class="stack-2">
                    <h3>Rincian mutasi kas</h3>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Tanggal</th>
                                    <th scope="col">Keterangan</th>
                                    <th scope="col" class="num-col">Masuk</th>
                                    <th scope="col" class="num-col">Keluar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sumbanganList as $item)
                                    @php
                                        $nominal = (float) ($item['nominal'] ?? 0);
                                        $tipeItem = $item['tipe'] ?? 'Infaq';
                                    @endphp
                                    <tr x-show="tipe === 'Semua' || tipe === '{{ $tipeItem }}'">
                                        <td class="tabular" style="white-space: nowrap;">{{ \App\Support\KurmaFormat::tanggalPendek($item['tanggal'] ?? null) }}</td>
                                        <td>
                                            <span class="fw-600">{{ $item['nama'] }}</span>
                                            <span class="caption"> &mdash; {{ $tipeItem }}</span>
                                        </td>
                                        <td class="num-col fw-600" style="color: var(--accent);">
                                            @if($nominal >= 0)
                                                {{ \App\Support\KurmaFormat::rupiah($nominal) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="num-col">
                                            @if($nominal < 0)
                                                {{ \App\Support\KurmaFormat::rupiah(abs($nominal)) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <p class="empty-state">Belum ada catatan kas.</p>
            @endif
        </div>
    </section>
@endif
</div>
@endsection
