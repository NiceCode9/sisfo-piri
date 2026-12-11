@extends('layouts.app')

@section('title', 'Pendaftaran Ekstrakurikuler Saya')
@section('breadcrumb', 'Ekstrakurikuler Saya')

@section('content')
<div class="page-header d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="page-title">Ekstrakurikuler Saya</h1>
        <p class="page-subtitle">Status pendaftaran, kehadiran, dan nilai</p>
    </div>
    <a href="{{ route('siswa.ekstrakurikuler.index') }}" class="btn btn-primary btn-sm">Cari Ekstrakurikuler</a>
</div>

@include('layouts.partials.alert')

@include('siswa._nav', ['tabAktif' => 'ekstrakurikuler'])

<div class="card-nexus">
    <div class="card-header-nexus"><h5 class="card-title">Pendaftaran Saya</h5></div>
    <div class="card-body-nexus p-0">
        <table class="table table-hover mb-0" style="font-size:13px;">
            <thead>
                <tr>
                    <th>Ekstrakurikuler</th>
                    <th>Tahun Ajaran</th>
                    <th>Jadwal</th>
                    <th>Status</th>
                    <th>Kehadiran</th>
                    <th>Predikat</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pendaftarans as $pendaftaran)
                    <tr>
                        <td class="fw-semibold">{{ $pendaftaran->ekstrakurikuler->nama }}</td>
                        <td>{{ $pendaftaran->tahunAjaran?->nama_tahun_ajaran ?? '-' }}</td>
                        <td>{{ $pendaftaran->ekstrakurikuler->jadwal ?? '-' }}</td>
                        <td>
                            @if ($pendaftaran->status === 'menunggu')
                                <span class="badge-nexus badge-warning">Menunggu persetujuan</span>
                            @elseif ($pendaftaran->status === 'diterima')
                                <span class="badge-nexus badge-success">Terdaftar</span>
                            @elseif ($pendaftaran->status === 'ditolak')
                                <span class="badge-nexus badge-danger">Ditolak</span>
                                @if ($pendaftaran->catatan_penolakan)
                                    <div class="mt-1" style="color:var(--text-muted);">{{ $pendaftaran->catatan_penolakan }}</div>
                                @endif
                            @else
                                <span class="badge-nexus badge-neutral">Keluar</span>
                            @endif
                        </td>
                        <td>{{ ($rekaps[$pendaftaran->id]['persen_hadir'] ?? null) === null ? '-' : $rekaps[$pendaftaran->id]['persen_hadir'].'%' }}</td>
                        <td>
                            @php $nilai = $nilaiByPend[$pendaftaran->id] ?? collect(); @endphp
                            <div>Ganjil: {{ isset($nilai['ganjil']) ? $nilai['ganjil']->predikat.' · '.\App\Models\NilaiEkskul::PREDIKAT[$nilai['ganjil']->predikat] : '-' }}</div>
                            <div>Genap: {{ isset($nilai['genap']) ? $nilai['genap']->predikat.' · '.\App\Models\NilaiEkskul::PREDIKAT[$nilai['genap']->predikat] : '-' }}</div>
                        </td>
                        <td class="text-end">
                            @if (in_array($pendaftaran->status, ['menunggu', 'diterima'], true))
                                <form method="POST" action="{{ route('siswa.ekstrakurikuler.batalkan', $pendaftaran) }}" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-nexus-outline btn-sm"
                                        @if ($pendaftaran->status === 'diterima') data-confirm="Keluar dari {{ $pendaftaran->ekstrakurikuler->nama }}? Catatan kehadiran dan nilaimu tetap tersimpan." @endif>
                                        {{ $pendaftaran->status === 'menunggu' ? 'Batalkan' : 'Keluar' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4" style="color:var(--text-muted);">Kamu belum mendaftar ekstrakurikuler apa pun.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
