<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PendaftaranEkskul extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_KELUAR = 'keluar';

    protected $fillable = [
        'ekstrakurikuler_id',
        'siswa_id',
        'tahun_ajaran_id',
        'status',
        'disetujui_oleh',
        'disetujui_pada',
        'catatan_penolakan',
    ];

    protected $casts = [
        'disetujui_pada' => 'datetime',
    ];

    public function ekstrakurikuler(): BelongsTo
    {
        return $this->belongsTo(Ekstrakurikuler::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function absensis(): HasMany
    {
        return $this->hasMany(AbsensiEkskul::class);
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(NilaiEkskul::class);
    }

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    /**
     * Satu-satunya tempat transisi status pendaftaran. Di luar peta ini
     * berarti transisi tidak sah dan dilempar, bukan diam-diam diabaikan.
     *
     * @var array<string, list<string>>
     */
    private const TRANSISI = [
        self::STATUS_MENUNGGU => [self::STATUS_DITERIMA, self::STATUS_DITOLAK],
        self::STATUS_DITERIMA => [self::STATUS_KELUAR],
        self::STATUS_KELUAR => [self::STATUS_DITERIMA],
        self::STATUS_DITOLAK => [],
    ];

    public function transisiKe(string $status, User $actor, ?string $catatan = null): void
    {
        if (! in_array($status, self::TRANSISI[$this->status] ?? [], true)) {
            throw new \DomainException("Pendaftaran berstatus {$this->status} tidak dapat diubah menjadi {$status}.");
        }

        $this->status = $status;

        if ($status === self::STATUS_DITERIMA) {
            $this->disetujui_oleh = $actor->id;
            $this->disetujui_pada = now();
            $this->catatan_penolakan = null;
        } elseif ($status === self::STATUS_DITOLAK) {
            $this->disetujui_oleh = $actor->id;
            $this->disetujui_pada = now();
            $this->catatan_penolakan = $catatan;
        }

        $this->save();
    }
}
