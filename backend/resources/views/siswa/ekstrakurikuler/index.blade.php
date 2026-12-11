@extends('layouts.app')

@section('title', 'Ekstrakurikuler')
@section('breadcrumb', 'Ekstrakurikuler')

@section('content')
<div class="page-header d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="page-title">Ekstrakurikuler</h1>
        <p class="page-subtitle">Daftar dan tunggu persetujuan pembina</p>
    </div>
    <a href="{{ route('siswa.ekstrakurikuler.saya') }}" class="btn btn-nexus-outline btn-sm">Pendaftaran Saya</a>
</div>

@include('layouts.partials.alert')

@include('siswa._nav', ['tabAktif' => 'ekstrakurikuler'])

@if (! $tahunAjaran)
    <div class="card-nexus">
        <div class="card-body-nexus">
            <p class="mb-0">Pendaftaran ekstrakurikuler belum tersedia karena tahun ajaran aktif belum ditetapkan. Tanyakan ke sekolah untuk jadwal berikutnya.</p>
        </div>
    </div>
@else
    <div class="row g-3">
        @forelse ($ekstrakurikulers as $ekskul)
            @php $status = $statusByEkskul[$ekskul->id] ?? null; @endphp
            <div class="col-12 col-lg-6">
                <div class="card-nexus h-100">
                    <div class="card-header-nexus">
                        <div>
                            <h5 class="card-title">{{ $ekskul->nama }}</h5>
                            <p class="card-subtitle">{{ $ekskul->kode }}</p>
                        </div>
                        @if ($status === 'menunggu')
                            <span class="badge-nexus badge-warning">Menunggu persetujuan</span>
                        @elseif ($status === 'diterima')
                            <span class="badge-nexus badge-success">Terdaftar</span>
                        @elseif ($status === 'ditolak')
                            <span class="badge-nexus badge-danger">Ditolak</span>
                        @elseif ($status === 'keluar')
                            <span class="badge-nexus badge-neutral">Keluar</span>
                        @endif
                    </div>
                    <div class="card-body-nexus">
                        @if ($ekskul->deskripsi)
                            <p style="font-size:13px;">{{ $ekskul->deskripsi }}</p>
                        @endif
                        <div class="d-flex gap-3 flex-wrap mb-3" style="font-size:13px;">
                            @if ($ekskul->jadwal)<span><i class="fa-solid fa-clock"></i> {{ $ekskul->jadwal }}</span>@endif
                            @if ($ekskul->pembina_tampil)<span><i class="fa-solid fa-user"></i> Pembina: {{ $ekskul->pembina_tampil }}</span>@endif
                        </div>
                        @if ($status === null || $status === 'ditolak')
                            <form method="POST" action="{{ route('siswa.ekstrakurikuler.daftar', $ekskul) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">{{ $status === 'ditolak' ? 'Daftar Lagi' : 'Daftar' }}</button>
                            </form>
                        @elseif ($status === 'keluar')
                            <p class="mb-0" style="font-size:13px;color:var(--text-muted);">Kamu sudah keluar dari kegiatan ini pada tahun ajaran ini. Hubungi pembina bila ingin kembali.</p>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card-nexus">
                    <div class="card-body-nexus">
                        <p class="mb-0">Belum ada ekstrakurikuler aktif untuk tahun ajaran ini.</p>
                    </div>
                </div>
            </div>
        @endforelse
    </div>
@endif
@endsection
