<?php

namespace App\Http\Controllers\Ortu;

use App\Http\Controllers\Controller;
use App\Models\PendaftaranEkskul;
use App\Models\WaliMurid;
use App\Services\PencatatanAbsensiEkskul;
use Illuminate\View\View;

class EkstrakurikulerController extends Controller
{
    public function show(WaliMurid $waliMurid): View
    {
        abort_unless($waliMurid->user_id === auth()->id(), 403, 'Bukan anak asuh Anda.');

        $siswa = $waliMurid->siswa;
        abort_if($siswa === null, 404);

        $pendaftarans = PendaftaranEkskul::with([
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

        $rekaps = $pendaftarans->map(fn (PendaftaranEkskul $p) => [
            'pendaftaran' => $p,
            'rekap' => PencatatanAbsensiEkskul::rekap($p),
        ])->values();
        $nilaiByPend = $pendaftarans->mapWithKeys(fn (PendaftaranEkskul $p) => [
            $p->id => $p->nilais->keyBy('semester'),
        ]);

        return view('ortu.ekstrakurikuler', [
            'waliMurid' => $waliMurid->load(['siswa.user', 'siswa.kelas', 'siswa.tahunAjaran']),
            'siswa' => $siswa,
            'pendaftarans' => $pendaftarans,
            'rekaps' => $rekaps,
            'nilaiByPend' => $nilaiByPend,
        ]);
    }
}
