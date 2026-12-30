@extends('layouts.panel')
@section('title', 'Dashboard Ketua Kelas — Kurma')
@section('page_title', 'Dashboard Ketua Kelas')

@section('content')
<div class="panel-home">
    <x-panel-welcome href="/ketua/uang-makan" action="Catat uang makan" />
    <x-panel-metrics :items="[
        ['/ketua/pengajian', 'Jadwal pengajian', $totalPengajian, 'book-open', '/pengajian'],
        ['/ketua/gelar-terpal', 'Plot gelar terpal', $totalTerpal, 'tent', '/gelar-terpal'],
        ['/ketua/uang-makan', 'Uang makan · '.$uangMakanCount.' catatan', \App\Support\KurmaFormat::rupiah($totalUangMakan), 'wallet', '/uang-makan'],
    ]" />

    <x-panel-schedule :events="$pengajianList" href="/ketua/pengajian" />
</div>
@endsection
