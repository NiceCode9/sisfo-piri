{{-- Form absensi bersama guru, pembina, dan admin.
     Variabel: $ekskul, $pendaftarans (roster), $existingByPend, $tanggal,
     $formRoute (GET), $storeRoute (POST). --}}
<form method="GET" action="{{ route($formRoute, $ekskul) }}" class="d-flex gap-2 mb-3 flex-wrap">
    <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm" style="width:180px;">
    <button type="submit" class="btn btn-nexus-outline btn-sm">Lihat Tanggal</button>
</form>

<form method="POST" action="{{ route($storeRoute, $ekskul) }}">
    @csrf
    <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm mb-3" style="width:180px;" required>
    <div class="table-responsive">
        <table class="table table-hover mb-0" style="font-size:13px;">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Kelas</th>
                    <th style="width:170px;">Status</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pendaftarans as $pendaftaran)
                    @php $existing = $existingByPend[$pendaftaran->id] ?? null; @endphp
                    <tr>
                        <td class="fw-semibold">{{ $pendaftaran->siswa->user->name }}<div style="color:var(--text-muted);font-weight:400;">NIS {{ $pendaftaran->siswa->nis ?? '-' }}</div></td>
                        <td>{{ $pendaftaran->siswa->kelas?->nama_kelas ?? '-' }}</td>
                        <td>
                            <select name="rows[{{ $pendaftaran->id }}][status]" class="form-select form-select-sm">
                                @foreach (\App\Models\AbsensiEkskul::STATUS as $status)
                                    <option value="{{ $status }}" @selected(($existing?->status ?? 'hadir') === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="text" name="rows[{{ $pendaftaran->id }}][keterangan]" value="{{ $existing?->keterangan ?? '' }}" class="form-control form-control-sm" placeholder="Opsional">
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-4" style="color:var(--text-muted);">Belum ada anggota diterima pada tahun ajaran aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($pendaftarans->isNotEmpty())
        <div class="mt-3">
            <button type="submit" class="btn btn-primary btn-sm">Simpan Absensi</button>
        </div>
    @endif
</form>
