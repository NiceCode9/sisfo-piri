@extends('layouts.app')

@section('title', 'Nilai '.$ekskul->nama)
@section('breadcrumb', 'Ekstrakurikuler')

@section('content')
<div class="page-header d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="page-title">Nilai {{ $ekskul->nama }}</h1>
        <p class="page-subtitle">Predikat per semester{{ $tahunAjaran ? ' · '.$tahunAjaran->nama_tahun_ajaran : '' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route($area.'.ekstrakurikuler.absensi', $ekskul) }}" class="btn btn-nexus-outline btn-sm">Absensi</a>
        <a href="{{ route($area.'.ekstrakurikuler.anggota', $ekskul) }}" class="btn btn-nexus-outline btn-sm">Anggota</a>
    </div>
</div>

@include('layouts.partials.alert')

@include($area === 'pembina' ? 'pembina._nav' : 'guru._nav', ['tabAktif' => 'ekstrakurikuler'])

<div class="card-nexus">
    <div class="card-header-nexus"><h5 class="card-title">Input Predikat</h5></div>
    <div class="card-body-nexus">
        @include('ekstrakurikuler._form-nilai', [
            'formRoute' => $area.'.ekstrakurikuler.nilai',
            'storeRoute' => $area.'.ekstrakurikuler.nilai.simpan',
        ])
    </div>
</div>
@endsection
