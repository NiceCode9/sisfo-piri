@extends('layouts.app')

@section('title', 'Absensi '.$ekskul->nama)
@section('breadcrumb', 'Ekstrakurikuler')

@section('content')
<div class="page-header d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="page-title">Absensi {{ $ekskul->nama }}</h1>
        <p class="page-subtitle">{{ $mode === 'rekap' ? 'Rekap kehadiran anggota' : 'Catat kehadiran per tanggal pertemuan' }}</p>
    </div>
    <div class="d-flex gap-2">
        @if ($mode === 'form')
            <a href="{{ route($area.'.ekstrakurikuler.absensi.rekap', $ekskul) }}" class="btn btn-nexus-outline btn-sm">Rekap</a>
        @else
            <a href="{{ route($area.'.ekstrakurikuler.absensi', $ekskul) }}" class="btn btn-nexus-outline btn-sm">Input Absensi</a>
        @endif
        <a href="{{ route($area.'.ekstrakurikuler.anggota', $ekskul) }}" class="btn btn-nexus-outline btn-sm">Anggota</a>
    </div>
</div>

@include('layouts.partials.alert')

@include($area === 'pembina' ? 'pembina._nav' : 'guru._nav', ['tabAktif' => 'ekstrakurikuler'])

<div class="card-nexus">
    <div class="card-header-nexus"><h5 class="card-title">{{ $mode === 'rekap' ? 'Rekap Kehadiran' : 'Input Kehadiran' }}</h5></div>
    <div class="card-body-nexus">
        @if ($mode === 'rekap')
            @include('ekstrakurikuler._rekap-absensi')
        @else
            @include('ekstrakurikuler._form-absensi', [
                'formRoute' => $area.'.ekstrakurikuler.absensi',
                'storeRoute' => $area.'.ekstrakurikuler.absensi.simpan',
            ])
        @endif
    </div>
</div>
@endsection
