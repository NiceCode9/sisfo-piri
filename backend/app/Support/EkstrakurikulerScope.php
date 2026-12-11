<?php

namespace App\Support;

use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\PendaftaranEkskul;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Satu-satunya tempat cakupan kepemilikan dan perwalian ekstrakurikuler.
 *
 * Pembina guru cocok lewat `pembina_guru_id`; pelatih luar cocok lewat
 * `pembina_user_id` hanya bila user saat itu berrole `pembina`.
 * Kegagalan pencocokan menghasilkan query kosong, tidak pernah semua baris.
 */
final class EkstrakurikulerScope
{
    public static function guruPembina(User $user): ?Guru
    {
        return Guru::where('user_id', $user->id)->first();
    }

    /**
     * @return Builder<Ekstrakurikuler>
     */
    public static function untukPembina(User $user): Builder
    {
        $guruId = self::guruPembina($user)?->id;
        $sebagaiPembinaLuar = $user->hasRole('pembina');

        return Ekstrakurikuler::query()->where(function (Builder $query) use ($guruId, $user, $sebagaiPembinaLuar): void {
            if ($guruId !== null) {
                $query->where('pembina_guru_id', $guruId);
            }

            if ($sebagaiPembinaLuar) {
                $query->orWhere('pembina_user_id', $user->id);
            }

            if ($guruId === null && ! $sebagaiPembinaLuar) {
                $query->whereRaw('1 = 0');
            }
        });
    }

    public static function bolehKelolaPembina(User $user, Ekstrakurikuler $ekstrakurikuler): bool
    {
        $guruId = self::guruPembina($user)?->id;

        return ($guruId !== null && $ekstrakurikuler->pembina_guru_id === $guruId)
            || ($user->hasRole('pembina') && $ekstrakurikuler->pembina_user_id === $user->id);
    }

    /**
     * Pendaftaran siswa pada rombel yang pernah diwali guru ini,
     * termasuk tahun ajaran lama, mengikuti cakupan historis per rombel.
     *
     * @return Builder<PendaftaranEkskul>
     */
    public static function untukWali(User $user): Builder
    {
        $guru = self::guruPembina($user);

        if ($guru === null) {
            return PendaftaranEkskul::query()->whereRaw('1 = 0');
        }

        return PendaftaranEkskul::query()->whereHas('siswa.riwayatKelas', function (Builder $query) use ($guru): void {
            $query->whereExists(function ($exists) use ($guru): void {
                $exists->selectRaw('1')
                    ->from('rombels')
                    ->whereColumn('rombels.kelas_id', 'riwayat_kelas.kelas_id')
                    ->whereColumn('rombels.tahun_ajaran_id', 'riwayat_kelas.tahun_ajaran_id')
                    ->where('rombels.wali_guru_id', $guru->id);
            });
        });
    }
}
