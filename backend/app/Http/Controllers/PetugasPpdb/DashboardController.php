<?php

namespace App\Http\Controllers\PetugasPpdb;

use App\Http\Controllers\Controller;
use App\Models\CalonSiswa;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const STATUS = ['menunggu', 'diterima', 'ditolak', 'daftar_ulang'];

    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['sometimes', 'exists:tahun_ajarans,id'],
        ]);

        $tahunAjaranId = isset($validated['tahun_ajaran_id'])
            ? (int) $validated['tahun_ajaran_id']
            : TahunAjaran::aktif()->first()?->id;

        $cabang = fn () => CalonSiswa::query()
            ->when($tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranId));

        $hitung = $cabang()
            ->select('status_pendaftaran', DB::raw('COUNT(*) as total'))
            ->groupBy('status_pendaftaran')
            ->pluck('total', 'status_pendaftaran');

        $status = [];

        foreach (self::STATUS as $statusPendaftaran) {
            $status[$statusPendaftaran] = (int) ($hitung[$statusPendaftaran] ?? 0);
        }

        $pendaftar = [
            'total' => (int) $cabang()->count(),
            'status' => $status,
            'tren' => $this->tren($tahunAjaranId),
            'terbaru' => $cabang()
                ->with(['jalurPendaftaran', 'gelombang'])
                ->latest('created_at')
                ->limit(5)
                ->get(),
        ];

        return view('petugas-ppdb.dashboard', [
            'tahunAjarans' => TahunAjaran::orderByDesc('tanggal_mulai')->get(),
            'tahunAjaranId' => $tahunAjaranId,
            'pendaftar' => $pendaftar,
            'pembayaran' => [],
        ]);
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    private function tren(?int $tahunAjaranId): array
    {
        $mulai = Carbon::today()->subDays(29);

        $perHari = DB::table('calon_siswas')
            ->when($tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->where('created_at', '>=', $mulai->toDateString())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        $hasil = [];

        for ($i = 0; $i < 30; $i++) {
            $tanggal = $mulai->copy()->addDays($i);

            $hasil[] = [
                'label' => $tanggal->format('j M'),
                'total' => (int) ($perHari[$tanggal->toDateString()] ?? 0),
            ];
        }

        return $hasil;
    }
}
