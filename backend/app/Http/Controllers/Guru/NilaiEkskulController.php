<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNilaiEkskulRequest;
use App\Models\Ekstrakurikuler;
use App\Models\NilaiEkskul;
use App\Models\PendaftaranEkskul;
use App\Models\TahunAjaran;
use App\Services\PencatatanNilaiEkskul;
use App\Support\EkstrakurikulerScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Nilai ekstrakurikuler untuk pembina, dipakai area guru dan pembina.
 */
class NilaiEkskulController extends Controller
{
    public function show(Request $request, Ekstrakurikuler $ekstrakurikuler): View
    {
        abort_unless(EkstrakurikulerScope::bolehKelolaPembina(auth()->user(), $ekstrakurikuler), 403);

        $semester = $this->semesterDariRequest($request);
        $roster = $this->roster($ekstrakurikuler, $semester);

        return view('guru.ekstrakurikuler.nilai', [
            'ekskul' => $ekstrakurikuler,
            'pendaftarans' => $roster,
            'existingByPend' => $roster->mapWithKeys(fn (PendaftaranEkskul $p) => [
                $p->id => $p->nilais->first(),
            ])->all(),
            'semester' => $semester,
            'tahunAjaran' => TahunAjaran::aktif()->first(),
            'area' => $this->area(),
        ]);
    }

    public function store(StoreNilaiEkskulRequest $request, Ekstrakurikuler $ekstrakurikuler): RedirectResponse
    {
        abort_unless(EkstrakurikulerScope::bolehKelolaPembina(auth()->user(), $ekstrakurikuler), 403);

        $validated = $request->validated();
        $roster = $this->roster($ekstrakurikuler, $validated['semester'])->keyBy('id');
        $terproses = 0;

        foreach ($validated['rows'] ?? [] as $pendaftaranId => $row) {
            $pendaftaran = $roster->get((int) $pendaftaranId);

            if ($pendaftaran === null) {
                continue;
            }

            $terproses++;
            PencatatanNilaiEkskul::catat(
                $pendaftaran,
                $validated['semester'],
                $row['predikat'] ?? null,
                auth()->user(),
            );
        }

        if (count($validated['rows'] ?? []) > 0 && $terproses === 0) {
            return back()->with('error', 'Tidak ada nilai yang tersimpan karena pendaftaran yang dikirim bukan anggota ekskul ini.');
        }

        return redirect()
            ->route($this->area().'.ekstrakurikuler.nilai', [$ekstrakurikuler, 'semester' => $validated['semester']])
            ->with('success', "Nilai {$ekstrakurikuler->nama} semester {$validated['semester']} tersimpan.");
    }

    private function roster(Ekstrakurikuler $ekstrakurikuler, string $semester)
    {
        $tahunAjaran = TahunAjaran::aktif()->first();

        if ($tahunAjaran === null) {
            return collect();
        }

        return $ekstrakurikuler->pendaftarans()
            ->with([
                'siswa.user',
                'siswa.kelas',
                'nilais' => fn ($query) => $query->where('semester', $semester),
            ])
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->whereIn('status', [PendaftaranEkskul::STATUS_DITERIMA, PendaftaranEkskul::STATUS_KELUAR])
            ->orderBy('id')
            ->get()
            ->sortBy(fn (PendaftaranEkskul $p) => $p->siswa->user?->name ?? '')
            ->values();
    }

    private function semesterDariRequest(Request $request): string
    {
        $semester = (string) $request->query('semester', '');

        if (in_array($semester, NilaiEkskul::SEMESTER, true)) {
            return $semester;
        }

        $bulan = (int) now()->format('n');

        return $bulan >= 7 ? 'ganjil' : 'genap';
    }

    private function area(): string
    {
        $routeName = (string) Route::currentRouteName();

        return str_starts_with($routeName, 'pembina.') ? 'pembina' : 'guru';
    }
}
