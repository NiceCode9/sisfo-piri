<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\Cbt\ExamSessionController;
use App\Models\ExamSession;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Menyelaraskan skor sesi lama dengan skala 0-100.
 *
 * Sebelum normalisasi, `exam_sessions.score` berisi jumlah poin mentah yang
 * bergantung pada total bobot soal. Jalankan sekali setelah deploy supaya
 * nilai lama dan baru memakai skala yang sama.
 */
#[Signature('cbt:recalculate-scores')]
#[Description('Hitung ulang skor semua sesi CBT final ke skala 0-100')]
class RecalculateCbtScores extends Command
{
    public function handle(ExamSessionController $controller): int
    {
        $diproses = 0;
        $menunggu = 0;

        ExamSession::where('status', '!=', 'ongoing')
            ->chunkById(200, function ($sesi) use ($controller, &$diproses, &$menunggu) {
                foreach ($sesi as $s) {
                    if ($controller->hitungUlangSkor($s) === null) {
                        $menunggu++;
                    }

                    $diproses++;
                }
            });

        $this->info("{$diproses} sesi dihitung ulang; {$menunggu} menunggu koreksi uraian.");

        return self::SUCCESS;
    }
}
