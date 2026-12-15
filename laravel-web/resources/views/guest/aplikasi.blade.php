@extends('layouts.public')
@section('title', 'Aplikasi Android — ' . ($dashboard['namaOrganisasi'] ?? 'Organisasi Kurma'))

@section('content')
@php
    $orgName = $dashboard['namaOrganisasi'] ?? 'Organisasi Kurma';
    $apkFileName = 'KurmaSistem-v' . ($appVersion ?? '2.0.0') . '.apk';
@endphp

<div x-data="{ copied: false, copy(text) { navigator.clipboard?.writeText(text); this.copied = true; setTimeout(() => this.copied = false, 2000); } }">
    <section class="page-header">
        <div class="container page-header-row">
            <div class="stack-2">
                <h1>Aplikasi Android {{ $orgName }}</h1>
                <p class="caption prose">Akses jadwal pengajian, peta ruangan, struktur pengurus, mushaf Al-Quran, jadwal shalat, dan arah kiblat dari ponsel Android.</p>
            </div>

            <div>
                @if($apkAvailable)
                    <a href="{{ route('guest.download_apk') }}" class="btn-primary">Unduh APK (v{{ $appVersion ?? '2.0.0' }})</a>
                @else
                    <button type="button" class="btn-secondary" disabled>Berkas APK belum tersedia</button>
                @endif
            </div>
        </div>
    </section>

    <section class="page-section" data-block aria-labelledby="heading-info-apk">
        <div class="container stack-5">
            <div class="stack-3">
                <h2 id="heading-info-apk">Informasi berkas</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <tbody>
                            <tr>
                                <th scope="row">Nama berkas</th>
                                <td class="fw-600">{{ $apkFileName }}</td>
                            </tr>
                            <tr>
                                <th scope="row">Status</th>
                                <td>
                                    <span class="status-text {{ $apkAvailable ? 'is-accent' : '' }}">
                                        {{ $apkAvailable ? 'Tersedia untuk diunduh' : 'Belum tersedia' }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Versi</th>
                                <td class="tabular">v{{ $appVersion ?? '2.0.0' }}</td>
                            </tr>
                            <tr>
                                <th scope="row">Ukuran berkas</th>
                                <td class="tabular">{{ $apkSizeMb }} MB</td>
                            </tr>
                            <tr>
                                <th scope="row">Sistem minimal</th>
                                <td>Android 7.0 atau lebih baru</td>
                            </tr>
                            <tr>
                                <th scope="row">Kode verifikasi SHA-256</th>
                                <td class="tabular">{{ $apkSha256 ?? '—' }}</td>
                            </tr>
                            @if($apkUpdatedAt)
                                <tr>
                                    <th scope="row">Diperbarui</th>
                                    <td class="tabular">{{ $apkUpdatedAt }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                @if($apkAvailable)
                    <div class="btn-row">
                        <a href="{{ route('guest.download_apk') }}" class="btn-primary">Unduh {{ $apkFileName }}</a>
                        <button type="button" class="btn-secondary" @click="copy('{{ url('/download/kurma-app.apk') }}')"
                                x-text="copied ? 'Tautan tersalin' : 'Salin tautan unduhan'">Salin tautan unduhan</button>
                    </div>
                @endif
            </div>

            @if(!empty($appChangelog))
                <div class="stack-3">
                    <h2>Catatan versi v{{ $appVersion ?? '2.0.0' }}</h2>
                    <ul class="lined-list">
                        @foreach($appChangelog as $note)
                            <li class="lined-item prose">{{ $note }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="stack-3">
                <h2>Cara memasang di ponsel Android</h2>
                <ol style="padding-left: var(--sp-4);" class="stack-2 prose">
                    <li>Tekan tombol <strong>Unduh APK</strong> di atas menggunakan peramban di ponsel Android Anda.</li>
                    <li>Buka berkas <strong>{{ $apkFileName }}</strong> yang telah selesai diunduh.</li>
                    <li>Jika diminta oleh sistem Android, aktifkan izin pemasangan aplikasi dari sumber yang dikenal.</li>
                    <li>Untuk pembaruan berikutnya, buka menu <strong>Akun &rarr; Pembaruan Aplikasi</strong> di dalam aplikasi.</li>
                </ol>
            </div>
        </div>
    </section>
</div>
@endsection
