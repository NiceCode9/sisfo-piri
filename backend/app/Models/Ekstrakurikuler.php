<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ekstrakurikuler extends Model
{
    protected $fillable = [
        'kode',
        'nama',
        'pembina',
        'pembina_guru_id',
        'pembina_user_id',
        'jadwal',
        'deskripsi',
        'is_aktif',
    ];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    public function pembinaGuru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'pembina_guru_id');
    }

    public function pembinaUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembina_user_id');
    }

    public function pendaftarans(): HasMany
    {
        return $this->hasMany(PendaftaranEkskul::class);
    }

    public function getPembinaTampilAttribute(): ?string
    {
        return $this->pembinaGuru?->nama ?? $this->pembinaUser?->name ?? $this->pembina;
    }
}
