<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\StorePendaftaranEkskulRequest;
use App\Models\Ekstrakurikuler;
use App\Models\PendaftaranEkskul;
use App\Models\TahunAjaran;
use App\Services\PencatatanAbsensiEkskul;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EkstrakurikulerController extends Controller
{
    public function index(): View
    {
        $siswa = auth()->user()?->siswa;
        $tahunAjaran = TahunAjaran::aktif()->first();

        $ekstrakurikulers = $tahunAjaran
            ? Ekstrakurikuler::aktif()
                ->with(['pembinaGuru', 'pembinaUser'])
                ->orderBy('nama')
                ->get()
            : collect();

        $statusByEkskul = $siswa && $tahunAjaran
            ? PendaftaranEkskul::where('siswa_id', $siswa->id)
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->pluck('status', 'ekstrakurikuler_id')
            : collect();

        return view('siswa.ekstrakurikuler.index', [
            'ekstrakurikulers' => $ekstrakurikulers,
            'statusByEkskul' => $statusByEkskul,
            'tahunAjaran' => $tahunAjaran,
        ]);
    }

    public function daftar(StorePendaftaranEkskulRequest $request, Ekstrakurikuler $ekstrakurikuler): RedirectResponse
    {
        $siswa = auth()->user()?->siswa;
        $tahunAjaran = TahunAjaran::aktif()->first();

        if ($tahunAjaran === null) {
            return back()->with('error', 'Pendaftaran ekstrakurikuler belum tersedia karena tahun ajaran aktif belum ditetapkan.');
        }

        if (! $ekstrakurikuler->is_aktif) {
            return back()->with('error', "Ekstrakurikuler {$ekstrakurikuler->nama} sedang tidak aktif.");
        }

        $existing = PendaftaranEkskul::where('ekstrakurikuler_id', $ekstrakurikuler->id)
            ->where('siswa_id', $siswa->id)
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->first();

        if ($existing !== null && $existing->status !== PendaftaranEkskul::STATUS_DITOLAK) {
            return back()->with('error', "Kamu sudah terdaftar di {$ekstrakurikuler->nama} dengan status {$existing->status}.");
        }

        if ($existing !== null) {
            $existing->update([
                'status' => PendaftaranEkskul::STATUS_MENUNGGU,
                'disetujui_oleh' => null,
                'disetujui_pada' => null,
                'catatan_penolakan' => null,
            ]);
        } else {
            PendaftaranEkskul::create([
                'ekstrakurikuler_id' => $ekstrakurikuler->id,
                'siswa_id' => $siswa->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'status' => PendaftaranEkskul::STATUS_MENUNGGU,
            ]);
        }

        return redirect()
            ->route('siswa.ekstrakurikuler.saya')
            ->with('success', "Pendaftaran {$ekstrakurikuler->nama} diajukan dan menunggu persetujuan pembina.");
    }

    public function saya(): View
    {
        $siswa = auth()->user()?->siswa;

        $pendaftarans = $siswa
            ? PendaftaranEkskul::with([
                'ekstrakurikuler.pembinaGuru',
                'ekstrakurikuler.pembinaUser',
                'tahunAjaran',
                'nilais',
            ])
                ->where('siswa_id', $siswa->id)
                ->orderByDesc('tahun_ajaran_id')
                ->orderBy('id')
                ->get()
            : collect();

        $rekaps = collect();
        $nilaiByPend = collect();
        foreach ($pendaftarans as $pendaftaran) {
            if (in_array($pendaftaran->status, [PendaftaranEkskul::STATUS_DITERIMA, PendaftaranEkskul::STATUS_KELUAR], true)) {
                $rekaps[$pendaftaran->id] = PencatatanAbsensiEkskul::rekap($pendaftaran);
                $nilaiByPend[$pendaftaran->id] = $pendaftaran->nilais->keyBy('semester');
            }
        }

        return view('siswa.ekstrakurikuler.saya', compact('pendaftarans', 'rekaps', 'nilaiByPend'));
    }

    public function batalkan(PendaftaranEkskul $pendaftaranEkskul): RedirectResponse
    {
        $siswa = auth()->user()?->siswa;

        abort_unless(
            $siswa !== null && $pendaftaranEkskul->siswa_id === $siswa->id,
            403,
            'Pendaftaran ini bukan milikmu.'
        );

        if ($pendaftaranEkskul->status === PendaftaranEkskul::STATUS_MENUNGGU) {
            $nama = $pendaftaranEkskul->ekstrakurikuler->nama;
            $pendaftaranEkskul->delete();

            return redirect()
                ->route('siswa.ekstrakurikuler.saya')
                ->with('success', "Pendaftaran {$nama} dibatalkan.");
        }

        if ($pendaftaranEkskul->status === PendaftaranEkskul::STATUS_DITERIMA) {
            $pendaftaranEkskul->update(['status' => PendaftaranEkskul::STATUS_KELUAR]);

            return redirect()
                ->route('siswa.ekstrakurikuler.saya')
                ->with('success', "Kamu keluar dari {$pendaftaranEkskul->ekstrakurikuler->nama}. Catatan kehadiran dan nilaimu tetap tersimpan.");
        }

        return back()->with('error', 'Pendaftaran dengan status ini tidak dapat diubah.');
    }
}
