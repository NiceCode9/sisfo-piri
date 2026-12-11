<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use App\Models\PendaftaranEkskul;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\PencatatanAbsensiEkskul;
use App\Support\EkstrakurikulerScope;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Pengelolaan ekstrakurikuler untuk pembina, dipakai area guru dan
 * area pembina. Perbedaannya hanya gerbang route dan cakupan user.
 */
class EkstrakurikulerController extends Controller
{
    public function index(): View
    {
        $tahunAjaran = TahunAjaran::aktif()->first();
        $ekstrakurikulers = EkstrakurikulerScope::untukPembina(auth()->user())
            ->with(['pembinaGuru', 'pembinaUser'])
            ->withCount([
                'pendaftarans as menunggu_count' => fn ($query) => $query
                    ->where('status', PendaftaranEkskul::STATUS_MENUNGGU)
                    ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaran->id)),
            ])
            ->orderBy('nama')
            ->get();

        return view('guru.ekstrakurikuler.index', [
            'ekstrakurikulers' => $ekstrakurikulers,
            'tahunAjaran' => $tahunAjaran,
            'area' => $this->area(),
        ]);
    }

    public function anggota(Ekstrakurikuler $ekstrakurikuler): View
    {
        abort_unless(EkstrakurikulerScope::bolehKelolaPembina(auth()->user(), $ekstrakurikuler), 403);

        return view('guru.ekstrakurikuler.anggota', [
            'ekskul' => $ekstrakurikuler,
            'pendaftarans' => $this->antrean($ekstrakurikuler),
            'tahunAjaran' => TahunAjaran::aktif()->first(),
            'area' => $this->area(),
        ]);
    }

    public function ubahStatus(Request $request, Ekstrakurikuler $ekstrakurikuler, PendaftaranEkskul $pendaftaranEkskul): RedirectResponse
    {
        abort_unless(EkstrakurikulerScope::bolehKelolaPembina(auth()->user(), $ekstrakurikuler), 403);
        abort_unless($pendaftaranEkskul->ekstrakurikuler_id === $ekstrakurikuler->id, 404);
        abort_unless(
            $pendaftaranEkskul->tahun_ajaran_id === TahunAjaran::aktif()->first()?->id,
            404
        );

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:menunggu,diterima,ditolak,keluar'],
            'catatan_penolakan' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $pendaftaranEkskul->transisiKe(
                $validated['status'],
                auth()->user(),
                $validated['catatan_penolakan'] ?? null,
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route($this->area().'.ekstrakurikuler.anggota', $ekstrakurikuler)
            ->with('success', "Status pendaftaran {$pendaftaranEkskul->siswa->user->name} diubah menjadi {$validated['status']}.");
    }

    public function wali(): View
    {
        $siswas = EkstrakurikulerScope::untukWali(auth()->user())
            ->with(['siswa.user', 'siswa.kelas'])
            ->get()
            ->pluck('siswa')
            ->unique('id')
            ->sortBy(fn (Siswa $siswa) => $siswa->user?->name ?? '')
            ->values();

        return view('guru.ekstrakurikuler.wali', [
            'siswas' => $siswas,
            'area' => $this->area(),
        ]);
    }

    public function waliSiswa(Siswa $siswa): View
    {
        abort_unless(EkstrakurikulerScope::bolehWaliSiswa(auth()->user(), $siswa), 403);

        $pendaftarans = EkstrakurikulerScope::untukWali(auth()->user())
            ->with([
                'ekstrakurikuler.pembinaGuru',
                'ekstrakurikuler.pembinaUser',
                'tahunAjaran',
                'siswa.kelas',
                'nilais',
            ])
            ->where('siswa_id', $siswa->id)
            ->whereIn('status', [PendaftaranEkskul::STATUS_DITERIMA, PendaftaranEkskul::STATUS_KELUAR])
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('id')
            ->get();

        return view('guru.ekstrakurikuler.wali-siswa', [
            'siswa' => $siswa,
            'pendaftarans' => $pendaftarans,
            'rekaps' => $pendaftarans->map(fn (PendaftaranEkskul $p) => [
                'pendaftaran' => $p,
                'rekap' => PencatatanAbsensiEkskul::rekap($p),
            ])->values(),
            'nilaiByPend' => $pendaftarans->mapWithKeys(fn (PendaftaranEkskul $p) => [
                $p->id => $p->nilais->keyBy('semester'),
            ]),
            'area' => $this->area(),
        ]);
    }

    private function antrean(Ekstrakurikuler $ekstrakurikuler)
    {
        $tahunAjaran = TahunAjaran::aktif()->first();

        if ($tahunAjaran === null) {
            return collect();
        }

        $prioritas = [
            PendaftaranEkskul::STATUS_MENUNGGU => 0,
            PendaftaranEkskul::STATUS_DITERIMA => 1,
            PendaftaranEkskul::STATUS_KELUAR => 2,
            PendaftaranEkskul::STATUS_DITOLAK => 3,
        ];

        return $ekstrakurikuler->pendaftarans()
            ->with(['siswa.user', 'siswa.kelas', 'disetujuiOleh'])
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->get()
            ->sortBy(fn (PendaftaranEkskul $p) => [$prioritas[$p->status] ?? 9, $p->siswa->user?->name ?? ''])
            ->values();
    }

    private function area(): string
    {
        $routeName = (string) Route::currentRouteName();

        return str_starts_with($routeName, 'pembina.') ? 'pembina' : 'guru';
    }
}
