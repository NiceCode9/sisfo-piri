@extends('layouts.app')

@section('title', 'Anggota '.$ekskul->nama)
@section('breadcrumb', 'Ekstrakurikuler')

@section('content')
<div class="page-header d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="page-title">{{ $ekskul->nama }}</h1>
        <p class="page-subtitle">Anggota{{ $tahunAjaran ? ' pada '.$tahunAjaran->nama_tahun_ajaran : '' }} · {{ $ekskul->jadwal ?? '' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route($area.'.ekstrakurikuler.absensi', $ekskul) }}" class="btn btn-nexus-outline btn-sm">Absensi</a>
        <a href="{{ route($area.'.ekstrakurikuler.nilai', $ekskul) }}" class="btn btn-nexus-outline btn-sm">Nilai</a>
        <a href="{{ route($area.'.ekstrakurikuler.index') }}" class="btn btn-nexus-outline btn-sm">Kembali</a>
    </div>
</div>

@include('layouts.partials.alert')

@include($area === 'pembina' ? 'pembina._nav' : 'guru._nav', ['tabAktif' => 'ekstrakurikuler'])

<div class="card-nexus">
    <div class="card-header-nexus"><h5 class="card-title">Daftar Anggota</h5></div>
    <div class="card-body-nexus p-0">
        <table class="table table-hover mb-0" style="font-size:13px;">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Kelas</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pendaftarans as $pendaftaran)
                    <tr>
                        <td class="fw-semibold">
                            {{ $pendaftaran->siswa->user->name }}
                            <div style="color:var(--text-muted);font-weight:400;">NIS {{ $pendaftaran->siswa->nis ?? '-' }}</div>
                        </td>
                        <td>{{ $pendaftaran->siswa->kelas?->nama_kelas ?? '-' }}</td>
                        <td>
                            @if ($pendaftaran->status === 'menunggu')
                                <span class="badge-nexus badge-warning">Menunggu</span>
                            @elseif ($pendaftaran->status === 'diterima')
                                <span class="badge-nexus badge-success">Diterima</span>
                            @elseif ($pendaftaran->status === 'ditolak')
                                <span class="badge-nexus badge-danger">Ditolak</span>
                                @if ($pendaftaran->catatan_penolakan)
                                    <div style="color:var(--text-muted);">{{ $pendaftaran->catatan_penolakan }}</div>
                                @endif
                            @else
                                <span class="badge-nexus badge-neutral">Keluar</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @include('ekstrakurikuler._status-anggota', ['statusRoute' => $area.'.ekstrakurikuler.anggota.status'])
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-4" style="color:var(--text-muted);">Belum ada pendaftaran pada tahun ajaran aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
