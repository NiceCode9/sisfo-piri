<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use App\Models\PendaftaranEkskul;
use App\Models\TahunAjaran;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class PendaftaranEkskulController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:ekstrakurikulers.kelola'),
        ];
    }

    public function index(Ekstrakurikuler $ekstrakurikuler): View
    {
        $tahunAjaran = TahunAjaran::aktif()->first();
        $prioritas = [
            PendaftaranEkskul::STATUS_MENUNGGU => 0,
            PendaftaranEkskul::STATUS_DITERIMA => 1,
            PendaftaranEkskul::STATUS_KELUAR => 2,
            PendaftaranEkskul::STATUS_DITOLAK => 3,
        ];

        $pendaftarans = $tahunAjaran === null
            ? collect()
            : $ekstrakurikuler->pendaftarans()
                ->with(['siswa.user', 'siswa.kelas', 'disetujuiOleh'])
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->get()
                ->sortBy(fn (PendaftaranEkskul $p) => [$prioritas[$p->status] ?? 9, $p->siswa->user?->name ?? ''])
                ->values();

        return view('admin.ekstrakurikulers.anggota', [
            'ekskul' => $ekstrakurikuler,
            'pendaftarans' => $pendaftarans,
            'tahunAjaran' => $tahunAjaran,
        ]);
    }

    public function ubahStatus(Request $request, Ekstrakurikuler $ekstrakurikuler, PendaftaranEkskul $pendaftaranEkskul): RedirectResponse
    {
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
            ->route('admin.ekstrakurikulers.anggota.index', $ekstrakurikuler)
            ->with('success', "Status pendaftaran {$pendaftaranEkskul->siswa->user->name} diubah menjadi {$validated['status']}.");
    }
}
