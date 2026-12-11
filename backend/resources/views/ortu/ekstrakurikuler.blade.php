@extends('layouts.app')

@section('title', 'Ekstrakurikuler Anak')
@section('breadcrumb', 'Ekstrakurikuler Anak')

@section('content')
<div class="page-header d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="page-title">{{ $siswa->user->name ?? '-' }}</h1>
        <p class="page-subtitle">{{ $siswa->nis ?? $siswa->nisn ?? '-' }} • {{ $siswa->kelas?->nama_kelas ?? '-' }} • Ekstrakurikuler</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('ortu.anak', $waliMurid) }}" class="btn btn-nexus-outline btn-sm"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
        <a href="{{ route('ortu.anak.riwayat', $waliMurid) }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-timeline"></i> Riwayat Lengkap</a>
    </div>
</div>

@include('layouts.partials.alert')

<div class="card-nexus mb-3">
    <div class="card-header-nexus"><h5 class="card-title">Rekap Kehadiran Ekstrakurikuler</h5></div>
    <div class="card-body-nexus">
        @include('ekstrakurikuler._rekap-absensi')
    </div>
</div>

<div class="card-nexus">
    <div class="card-header-nexus"><h5 class="card-title">Predikat per Semester</h5></div>
    <div class="card-body-nexus p-0">
        <table class="table table-hover mb-0" style="font-size:13px;">
            <thead>
                <tr>
                    <th>Ekstrakurikuler</th>
                    <th>Ganjil</th>
                    <th>Genap</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pendaftarans as $pendaftaran)
                    @php $nilai = $nilaiByPend[$pendaftaran->id] ?? collect(); @endphp
                    <tr>
                        <td class="fw-semibold">{{ $pendaftaran->ekstrakurikuler->nama }}<div style="color:var(--text-muted);font-weight:400;">{{ $pendaftaran->tahunAjaran?->nama_tahun_ajaran ?? '' }}</div></td>
                        <td>{{ isset($nilai['ganjil']) ? $nilai['ganjil']->predikat.' · '.\App\Models\NilaiEkskul::PREDIKAT[$nilai['ganjil']->predikat] : '-' }}</td>
                        <td>{{ isset($nilai['genap']) ? $nilai['genap']->predikat.' · '.\App\Models\NilaiEkskul::PREDIKAT[$nilai['genap']->predikat] : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center py-4" style="color:var(--text-muted);">Anak belum mengikuti ekstrakurikuler.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
