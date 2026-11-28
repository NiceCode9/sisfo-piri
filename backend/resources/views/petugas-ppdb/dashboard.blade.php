@extends('layouts.app')

@section('title', 'Dashboard PPDB')
@section('breadcrumb', 'Dashboard PPDB')

@section('content')
@php
    $labelStatus = [
        'menunggu' => 'Menunggu',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
        'daftar_ulang' => 'Daftar Ulang',
    ];

    $konfigurasiTren = [
        'type' => 'line',
        'data' => [
            'labels' => array_column($pendaftar['tren'], 'label'),
            'datasets' => [[
                'label' => 'Pendaftar',
                'data' => array_column($pendaftar['tren'], 'total'),
            ]],
        ],
    ];
@endphp

<div class="page-header d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="page-title">Dashboard PPDB</h1>
        <p class="page-subtitle mb-0">Statistik pendaftaran dan pembayaran PPDB.</p>
    </div>
    <form method="GET" action="{{ route('petugas-ppdb.dashboard') }}" class="d-flex gap-2 align-items-end">
        <div>
            <label class="form-label" style="font-size:12px" for="tahun_ajaran_id">Tahun Ajaran</label>
            <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach ($tahunAjarans as $tahun)
                    <option value="{{ $tahun->id }}" @selected($tahun->id === $tahunAjaranId)>{{ $tahun->nama_tahun_ajaran }}</option>
                @endforeach
            </select>
        </div>
    </form>
</div>

@include('layouts.partials.alert')

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <div class="card-nexus h-100">
            <div class="card-header-nexus">
                <h5 class="card-title">Pendaftar</h5>
                <p class="card-subtitle">{{ $pendaftar['total'] }} pendaftar pada tahun ajaran terpilih</p>
            </div>
            <div class="card-body-nexus">
                <div class="row g-2 mb-3">
                    @foreach ($pendaftar['status'] as $status => $total)
                        <div class="col-6 col-md-3">
                            <div class="stat-card h-100">
                                <div class="stat-value">{{ $total }}</div>
                                <div class="stat-label">{{ $labelStatus[$status] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="chart-box position-relative" style="height:220px">
                    <canvas id="chartTrenPendaftarPetugas"></canvas>
                </div>
                <script type="application/json" data-chart data-target="chartTrenPendaftarPetugas">@json($konfigurasiTren)</script>

                <div class="mt-3">
                    <h6 class="mb-2">Pendaftar terbaru</h6>
                    @forelse ($pendaftar['terbaru'] as $calon)
                        <div class="py-2 border-bottom">
                            <div class="fw-semibold small">{{ $calon->nama_lengkap }}</div>
                            <div class="text-muted small">{{ $calon->no_pendaftaran }} &middot; {{ $labelStatus[$calon->status_pendaftaran] ?? $calon->status_pendaftaran }}</div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada pendaftar.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card-nexus h-100">
            <div class="card-header-nexus">
                <h5 class="card-title">Pembayaran</h5>
            </div>
            <div class="card-body-nexus">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="stat-card h-100">
                            <div class="stat-value">{{ $pembayaran['belumLunas'] }} belum lunas</div>
                            <div class="stat-label">Sisa tagihan wajib</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stat-card h-100">
                            <div class="stat-value">{{ $pembayaran['lunas'] }} lunas</div>
                            <div class="stat-label">Tagihan wajib terbayar</div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="stat-card h-100">
                            <div class="stat-value">Rp {{ number_format($pembayaran['masukBulanIni'], 0, ',', '.') }}</div>
                            <div class="stat-label">Pembayaran masuk bulan ini</div>
                        </div>
                    </div>
                </div>

                <h6 class="mb-2">Sisa tagihan terbesar</h6>
                @forelse ($pembayaran['daftar'] as $baris)
                    <div class="py-2 border-bottom d-flex justify-content-between gap-2">
                        <span class="fw-semibold small">{{ $baris['calon']->nama_lengkap }}</span>
                        <span class="small text-muted">Rp {{ number_format($baris['sisa'], 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-muted mb-0">Tidak ada tagihan terbuka.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
