@switch ($pendaftaran->status)
    @case('menunggu')
        <div class="d-flex gap-1 flex-wrap justify-content-end">
            <form method="POST" action="{{ route($statusRoute, [$ekskul, $pendaftaran]) }}" class="d-inline">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="diterima">
                <button type="submit" class="btn btn-primary btn-sm">Setujui</button>
            </form>
            <form method="POST" action="{{ route($statusRoute, [$ekskul, $pendaftaran]) }}" class="d-inline-flex gap-1">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="ditolak">
                <input type="text" name="catatan_penolakan" class="form-control form-control-sm" placeholder="Alasan (opsional)" style="width:150px;">
                <button type="submit" class="btn btn-nexus-outline btn-sm text-danger">Tolak</button>
            </form>
        </div>
        @break
    @case('diterima')
        <form method="POST" action="{{ route($statusRoute, [$ekskul, $pendaftaran]) }}" class="d-inline">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="keluar">
            <button type="submit" class="btn btn-nexus-outline btn-sm" data-confirm="Keluarkan {{ $pendaftaran->siswa->user->name }} dari {{ $ekskul->nama }}?">Keluar</button>
        </form>
        @break
    @case('keluar')
        <form method="POST" action="{{ route($statusRoute, [$ekskul, $pendaftaran]) }}" class="d-inline">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="diterima">
            <button type="submit" class="btn btn-nexus-outline btn-sm">Aktifkan Kembali</button>
        </form>
        @break
    @default
        <span style="font-size:12px;color:var(--text-muted);">Tidak ada aksi</span>
@endswitch
