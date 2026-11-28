<?php

namespace App\Http\Controllers\PetugasPpdb;

use App\Http\Controllers\Controller;
use App\Models\CalonSiswa;
use App\Models\Pembayaran;
use App\Models\RencanaAngsuran;
use App\Models\TahunAjaran;
use App\Support\TagihanCalon;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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
            : (TahunAjaran::aktif()->first()?->id ?? -1);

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
            'pembayaran' => $this->pembayaran($tahunAjaranId),
        ]);
    }

    /**
     * @return array{belumLunas: int, lunas: int, masukBulanIni: float, daftar: Collection}
     */
    private function pembayaran(?int $tahunAjaranId): array
    {
        $calons = CalonSiswa::with([
            'berkasCalonSiswa',
            'tahunAjaran.biayaPendaftaran',
            'pembayaran',
            'rencanaAngsuran',
        ])
            ->where('status_pendaftaran', '!=', 'ditolak')
            ->when($tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->get();

        $sisa = [];

        foreach ($calons as $calon) {
            $sisa[(int) $calon->id] = TagihanCalon::untuk($calon)->sisaWajib();
        }

        $belumLunas = collect($sisa)->filter(fn (float $nilai) => $nilai > 0)->count();
        $lunas = collect($sisa)->filter(fn (float $nilai) => $nilai <= 0)->count();

        $daftar = $calons
            ->filter(fn (CalonSiswa $calon) => $sisa[(int) $calon->id] > 0)
            ->sortByDesc(fn (CalonSiswa $calon) => $sisa[(int) $calon->id])
            ->take(5)
            ->map(fn (CalonSiswa $calon) => [
                'calon' => $calon,
                'sisa' => $sisa[(int) $calon->id],
            ]);

        // Tagihan induk angsuran yang sudah lunas memakai uang yang sama dengan
        // DP dan cicilannya, jadi tidak boleh dihitung sebagai pemasukan kedua.
        $indukLunas = RencanaAngsuran::where('status', 'lunas')
            ->whereNotNull('pembayaran_id')
            ->pluck('pembayaran_id');

        $masukBulanIni = (float) Pembayaran::where('status', 'berhasil')
            ->when($indukLunas->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $indukLunas))
            ->where('tanggal_pembayaran', '>=', Carbon::now()->startOfMonth()->toDateString())
            ->where('tanggal_pembayaran', '<=', Carbon::now()->endOfMonth()->toDateString())
            ->whereHas('calonSiswa', fn ($q) => $q->when(
                $tahunAjaranId,
                fn ($qq) => $qq->where('tahun_ajaran_id', $tahunAjaranId)
            ))
            ->sum('jumlah');

        return [
            'belumLunas' => $belumLunas,
            'lunas' => $lunas,
            'masukBulanIni' => $masukBulanIni,
            'daftar' => $daftar,
        ];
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
