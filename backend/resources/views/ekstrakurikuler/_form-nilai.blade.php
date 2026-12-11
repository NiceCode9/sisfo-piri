{{-- Form nilai bersama guru, pembina, dan admin.
     Variabel: $ekskul, $pendaftarans (roster), $existingByPend, $semester,
     $formRoute (GET), $storeRoute (POST). --}}
<form method="GET" action="{{ route($formRoute, $ekskul) }}" class="d-flex gap-2 mb-3 flex-wrap">
    <select name="semester" class="form-select form-select-sm" style="width:180px;">
        @foreach (\App\Models\NilaiEkskul::SEMESTER as $item)
            <option value="{{ $item }}" @selected($semester === $item)>Semester {{ ucfirst($item) }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-nexus-outline btn-sm">Lihat Semester</button>
</form>

<form method="POST" action="{{ route($storeRoute, $ekskul) }}">
    @csrf
    <input type="hidden" name="semester" value="{{ $semester }}">
    <div class="table-responsive">
        <table class="table table-hover mb-0" style="font-size:13px;">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Kelas</th>
                    <th style="width:220px;">Predikat</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pendaftarans as $pendaftaran)
                    @php $existing = $existingByPend[$pendaftaran->id] ?? null; @endphp
                    <tr>
                        <td class="fw-semibold">
                            {{ $pendaftaran->siswa->user->name }}
                            <div style="color:var(--text-muted);font-weight:400;">NIS {{ $pendaftaran->siswa->nis ?? '-' }}@if ($pendaftaran->status === 'keluar') · sudah keluar @endif</div>
                        </td>
                        <td>{{ $pendaftaran->siswa->kelas?->nama_kelas ?? '-' }}</td>
                        <td>
                            <select name="rows[{{ $pendaftaran->id }}][predikat]" class="form-select form-select-sm">
                                <option value="" @selected($existing === null)>— Belum dinilai —</option>
                                @foreach (\App\Models\NilaiEkskul::PREDIKAT as $kode => $label)
                                    <option value="{{ $kode }}" @selected($existing?->predikat === $kode)>{{ $kode }} — {{ $label }}</option>
                                @endforeach
                            </select>
                            @if ($existing)
                                <div style="color:var(--text-muted);font-size:12px;">{{ $existing->predikat }} · {{ \App\Models\NilaiEkskul::PREDIKAT[$existing->predikat] ?? '' }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center py-4" style="color:var(--text-muted);">Belum ada anggota diterima atau keluar pada tahun ajaran aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($pendaftarans->isNotEmpty())
        <div class="mt-3">
            <button type="submit" class="btn btn-primary btn-sm">Simpan Nilai</button>
        </div>
    @endif
</form>
