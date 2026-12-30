@extends('layouts.panel')
@section('title', 'Dashboard Panitia — Kurma')
@section('page_title', 'Dashboard Panitia Kurma')

@section('content')
<div class="panel-home">
    <x-panel-welcome href="/panitia/pengajian" action="Kelola pengajian" />
    <x-panel-metrics :items="[
        ['/panitia/pengajian', 'Pengajian', $stats['pengajian'], 'book-open', '/pengajian'],
        ['/panitia/gelar-terpal', 'Gelar terpal', $stats['terpal'], 'tent', '/gelar-terpal'],
        ['/panitia/foto', 'Total foto', $stats['foto'], 'images', '/dashboard'],
        ['/panitia/users', 'Pengguna', $stats['users'], 'users', '/users'],
    ]" />

    <x-panel-schedule :events="$recentPengajian" href="/panitia/pengajian" />
</div>
@endsection
