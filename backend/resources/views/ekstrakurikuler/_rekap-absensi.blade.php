{{-- Rekap absensi bersama semua penonton.
     Variabel: $rekaps berisi item ['pendaftaran' => PendaftaranEkskul, 'rekap' => array]. --}}
<div class="table-responsive">
    <table class="table table-hover mb-0" style="font-size:13px;">
        <thead>
            <tr>
                <th>Siswa</th>
                <th>Tahun Ajaran</th>
                <th>Hadir</th>
                <th>Sakit</th>
                <th>Izin</th>
                <th>Alpa</th>
                <th>Tercatat</th>
                <th>Persentase Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekaps as $item)
                @php $pendaftaran = $item['pendaftaran']; $rekap = $item['rekap']; @endphp
                <tr>
                    <td class="fw-semibold">{{ $pendaftaran->siswa->user->name }}<div style="color:var(--text-muted);font-weight:400;">{{ $pendaftaran->siswa->kelas?->nama_kelas ?? '-' }}</div></td>
                    <td>{{ $pendaftaran->tahunAjaran?->nama_tahun_ajaran ?? '-' }}</td>
                    <td>{{ $rekap['hadir'] }}</td>
                    <td>{{ $rekap['sakit'] }}</td>
                    <td>{{ $rekap['izin'] }}</td>
                    <td>{{ $rekap['alpa'] }}</td>
                    <td>{{ $rekap['tercatat'] }}</td>
                    <td>{{ $rekap['persen_hadir'] === null ? '-' : $rekap['persen_hadir'].'%' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center py-4" style="color:var(--text-muted);">Belum ada data absensi.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
