@extends('layouts.app')

@section('title', 'Ekstrakurikuler Siswa Perwalian')
@section('breadcrumb', 'Ekstrakurikuler')

@section('content')
<div class="page-header d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="page-title">Ekstrakurikuler Siswa Perwalian</h1>
        <p class="page-subtitle">Siswa pada rombel yang pernah Anda wali</p>
    </div>
</div>

@include('layouts.partials.alert')

@include('guru._nav', ['tabAktif' => 'ekstrakurikuler'])

<div class="card-nexus">
    <div class="card-header-nexus"><h5 class="card-title">Siswa</h5></div>
    <div class="card-body-nexus p-0">
        <table class="table table-hover mb-0" style="font-size:13px;">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Kelas Sekarang</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($siswas as $siswa)
                    <tr>
                        <td class="fw-semibold">{{ $siswa->user->name }}<div style="color:var(--text-muted);font-weight:400;">NIS {{ $siswa->nis ?? '-' }}</div></td>
                        <td>{{ $siswa->kelas?->nama_kelas ?? '-' }}</td>
                        <td class="text-end">
                            <a href="{{ route('guru.ekstrakurikuler.wali.siswa', $siswa) }}" class="btn btn-nexus-outline btn-sm">Lihat Ekstrakurikuler</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center py-4" style="color:var(--text-muted);">Belum ada siswa perwalian yang mengikuti ekstrakurikuler.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
