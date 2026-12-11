<?php

namespace App\Services;

use App\Models\NilaiEkskul;
use App\Models\PendaftaranEkskul;
use App\Models\User;

class PencatatanNilaiEkskul
{
    public static function catat(PendaftaranEkskul $pendaftaran, string $semester, ?string $predikat, User $actor): ?NilaiEkskul
    {
        if ($predikat === null || $predikat === '') {
            NilaiEkskul::where('pendaftaran_ekskul_id', $pendaftaran->id)
                ->where('semester', $semester)
                ->delete();

            return null;
        }

        return NilaiEkskul::updateOrCreate(
            [
                'pendaftaran_ekskul_id' => $pendaftaran->id,
                'semester' => $semester,
            ],
            [
                'predikat' => $predikat,
                'dicatat_oleh' => $actor->id,
            ],
        );
    }
}
