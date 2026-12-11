<?php

namespace App\Services;

use App\Models\AbsensiEkskul;
use App\Models\PendaftaranEkskul;
use App\Models\User;

class PencatatanAbsensiEkskul
{
    public static function catat(PendaftaranEkskul $pendaftaran, string $tanggal, string $status, ?string $keterangan, User $actor): AbsensiEkskul
    {
        return AbsensiEkskul::updateOrCreate(
            [
                'pendaftaran_ekskul_id' => $pendaftaran->id,
                'tanggal' => $tanggal,
            ],
            [
                'status' => $status,
                'keterangan' => $keterangan ?: null,
                'dicatat_oleh' => $actor->id,
            ],
        );
    }

    /**
     * @return array{hadir: int, sakit: int, izin: int, alpa: int, tercatat: int, persen_hadir: int|null}
     */
    public static function rekap(PendaftaranEkskul $pendaftaran): array
    {
        $hitung = $pendaftaran->absensis()
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $tercatat = (int) $hitung->sum();

        return [
            'hadir' => (int) ($hitung['hadir'] ?? 0),
            'sakit' => (int) ($hitung['sakit'] ?? 0),
            'izin' => (int) ($hitung['izin'] ?? 0),
            'alpa' => (int) ($hitung['alpa'] ?? 0),
            'tercatat' => $tercatat,
            'persen_hadir' => $tercatat > 0 ? (int) round(((int) ($hitung['hadir'] ?? 0) / $tercatat) * 100) : null,
        ];
    }
}
