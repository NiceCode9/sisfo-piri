@extends('layouts.app')

@section('title', 'Dashboard PPDB')
@section('breadcrumb', 'Dashboard PPDB')

@section('content')
<div class="page-header">
    <h1 class="page-title">Dashboard PPDB</h1>
    <p class="page-subtitle mb-0">Statistik pendaftaran dan pembayaran PPDB.</p>
</div>

@include('layouts.partials.alert')

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <div class="card-nexus h-100">
            <div class="card-header-nexus">
                <h5 class="card-title">Pendaftar</h5>
            </div>
            <div class="card-body-nexus">
                <p class="text-muted mb-0">Belum ada data pendaftar.</p>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card-nexus h-100">
            <div class="card-header-nexus">
                <h5 class="card-title">Pembayaran</h5>
            </div>
            <div class="card-body-nexus">
                <p class="text-muted mb-0">Belum ada data pembayaran.</p>
            </div>
        </div>
    </div>
</div>
@endsection
