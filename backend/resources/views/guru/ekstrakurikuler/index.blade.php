@extends('layouts.app')

@section('title', 'Ekstrakurikuler Saya')
@section('breadcrumb', 'Ekstrakurikuler')

@section('content')
<div class="page-header d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="page-title">Ekstrakurikuler Saya</h1>
        <p class="page-subtitle">Kegiatan yang Anda bina{{ $tahunAjaran ? ' pada '.$tahunAjaran->nama_tahun_ajaran : '' }}</p>
    </div>
</div>

@include('layouts.partials.alert')

@include($area === 'pembina' ? 'pembina._nav' : 'guru._nav', ['tabAktif' => 'ekstrakurikuler'])

<div class="card-nexus">
    <div class="card-header-nexus"><h5 class="card-title">Kegiatan Binaan</h5></div>
    <div class="card-body-nexus p-0">
        <table class="table table-hover mb-0" style="font-size:13px;">
            <thead>
                <tr>
                    <th>Ekstrakurikuler</th>
                    <th>Jadwal</th>
                    <th>Menunggu Persetujuan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ekstrakurikulers as $ekskul)
                    <tr>
                        <td class="fw-semibold">{{ $ekskul->nama }} <span class="badge-nexus badge-info">{{ $ekskul->kode }}</span></td>
                        <td>{{ $ekskul->jadwal ?? '-' }}</td>
                        <td>
                            @if ($ekskul->menunggu_count > 0)
                                <span class="badge-nexus badge-warning">{{ $ekskul->menunggu_count }} siswa</span>
                            @else
                                <span style="color:var(--text-muted);">0</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route($area.'.ekstrakurikuler.anggota', $ekskul) }}" class="btn btn-nexus-outline btn-sm"><i class="fa-solid fa-users"></i> Anggota</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-4" style="color:var(--text-muted);">Belum ada ekstrakurikuler yang Anda bina.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
