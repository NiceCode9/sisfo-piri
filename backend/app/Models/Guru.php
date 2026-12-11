<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guru extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nip',
        'nama',
        'foto_path',
        'tanggal_lahir',
        'jabatan',
        'jenis_kelamin',
        'telp',
        'alamat',
        'is_aktif',
    ];

    public function materis(): HasMany
    {
        return $this->hasMany(Materi::class);
    }

    public function questionBanks(): HasMany
    {
        return $this->hasMany(QuestionBank::class);
    }

    protected $casts = [
        'is_aktif' => 'boolean',
        'tanggal_lahir' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pengampus()
    {
        return $this->hasMany(Pengampu::class);
    }

    public function waliRombels()
    {
        return $this->hasMany(Rombel::class, 'wali_guru_id');
    }

    public function ekstrakurikulers()
    {
        return $this->hasMany(Ekstrakurikuler::class, 'pembina_guru_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }
}
