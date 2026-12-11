<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiEkskul extends Model
{
    /**
     * @var array<string, string>
     */
    public const PREDIKAT = [
        'A' => 'Sangat Baik',
        'B' => 'Baik',
        'C' => 'Kurang',
        'D' => 'Sangat Kurang',
    ];

    /**
     * @var list<string>
     */
    public const SEMESTER = ['ganjil', 'genap'];

    protected $fillable = [
        'pendaftaran_ekskul_id',
        'semester',
        'predikat',
        'dicatat_oleh',
    ];

    public function pendaftaranEkskul(): BelongsTo
    {
        return $this->belongsTo(PendaftaranEkskul::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
