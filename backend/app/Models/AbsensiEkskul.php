<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiEkskul extends Model
{
    /**
     * @var list<string>
     */
    public const STATUS = ['hadir', 'sakit', 'izin', 'alpa'];

    protected $fillable = [
        'pendaftaran_ekskul_id',
        'tanggal',
        'status',
        'keterangan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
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
