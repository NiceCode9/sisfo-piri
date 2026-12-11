<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAbsensiEkskulRequest;
use App\Models\Ekstrakurikuler;
use App\Models\PendaftaranEkskul;
use App\Models\TahunAjaran;
use App\Services\PencatatanAbsensiEkskul;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class AbsensiEkskulController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:ekstrakurikulers.kelola'),
        ];
    }

    public function show(Request $request, Ekstrakurikuler $ekstrakurikuler): View
    {
        $tanggal = $this->tanggalDariRequest($request);
        $roster = $this->roster($ekstrakurikuler, $tanggal);

        return view('admin.ekstrakurikulers.absensi', [
            'ekskul' => $ekstrakurikuler,
            'pendaftarans' => $roster,
            'existingByPend' => $roster->mapWithKeys(fn (PendaftaranEkskul $p) => [
                $p->id => $p->absensis->first(),
            ])->all(),
            'tanggal' => $tanggal,
            'tahunAjaran' => TahunAjaran::aktif()->first(),
            'mode' => 'form',
            'rekaps' => collect(),
        ]);
    }

    public function store(StoreAbsensiEkskulRequest $request, Ekstrakurikuler $ekstrakurikuler): RedirectResponse
    {
        $validated = $request->validated();
        $roster = $this->roster($ekstrakurikuler, $validated['tanggal'])->keyBy('id');
        $tersimpan = 0;

        foreach ($validated['rows'] ?? [] as $pendaftaranId => $row) {
            $pendaftaran = $roster->get((int) $pendaftaranId);

            if ($pendaftaran === null) {
                continue;
            }

            PencatatanAbsensiEkskul::catat(
                $pendaftaran,
                $validated['tanggal'],
                $row['status'],
                $row['keterangan'] ?? null,
                auth()->user(),
            );
            $tersimpan++;
        }

        if (count($validated['rows'] ?? []) > 0 && $tersimpan === 0) {
            return back()->with('error', 'Tidak ada absensi yang tersimpan karena pendaftaran yang dikirim bukan anggota diterima ekskul ini.');
        }

        return redirect()
            ->route('admin.ekstrakurikulers.absensi', [$ekstrakurikuler, 'tanggal' => $validated['tanggal']])
            ->with('success', "Absensi {$ekstrakurikuler->nama} untuk {$tersimpan} anggota tersimpan.");
    }

    public function rekap(Ekstrakurikuler $ekstrakurikuler): View
    {
        return view('admin.ekstrakurikulers.absensi', [
            'ekskul' => $ekstrakurikuler,
            'pendaftarans' => collect(),
            'existingByPend' => [],
            'tanggal' => now()->toDateString(),
            'tahunAjaran' => TahunAjaran::aktif()->first(),
            'mode' => 'rekap',
            'rekaps' => $this->rekaps($ekstrakurikuler),
        ]);
    }

    private function roster(Ekstrakurikuler $ekstrakurikuler, string $tanggal)
    {
        $tahunAjaran = TahunAjaran::aktif()->first();

        if ($tahunAjaran === null) {
            return collect();
        }

        return $ekstrakurikuler->pendaftarans()
            ->with([
                'siswa.user',
                'siswa.kelas',
                'absensis' => fn ($query) => $query->where('tanggal', $tanggal),
            ])
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('status', PendaftaranEkskul::STATUS_DITERIMA)
            ->orderBy('id')
            ->get()
            ->sortBy(fn (PendaftaranEkskul $p) => $p->siswa->user?->name ?? '')
            ->values();
    }

    private function rekaps(Ekstrakurikuler $ekstrakurikuler)
    {
        return $ekstrakurikuler->pendaftarans()
            ->with(['siswa.user', 'siswa.kelas', 'tahunAjaran'])
            ->whereIn('status', [PendaftaranEkskul::STATUS_DITERIMA, PendaftaranEkskul::STATUS_KELUAR])
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('id')
            ->get()
            ->map(fn (PendaftaranEkskul $p) => [
                'pendaftaran' => $p,
                'rekap' => PencatatanAbsensiEkskul::rekap($p),
            ])
            ->sortBy(fn (array $item) => $item['pendaftaran']->siswa->user?->name ?? '')
            ->values();
    }

    private function tanggalDariRequest(Request $request): string
    {
        $tanggal = (string) $request->query('tanggal', now()->toDateString());

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) && strtotime($tanggal) !== false
            ? $tanggal
            : now()->toDateString();
    }
}
