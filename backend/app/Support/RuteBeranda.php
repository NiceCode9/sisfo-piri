<?php

namespace App\Support;

use App\Models\User;

/**
 * Satu-satunya tempat yang memutuskan "user ini mendarat di dashboard mana".
 *
 * Tiga tempat butuh jawaban itu — brand sidebar, dispatcher `/admin`, dan
 * menu — dan ketiganya dulu punya logikanya sendiri. Begitu role guru dapat
 * dashboard sendiri, menyalin keputusan ke tiga tempat berarti ketiganya bisa
 * berbeda diam-diam. Semua pemanggil wajib lewat sini.
 *
 * Pola yang sama sudah dipakai StatusPendaftaran untuk gate PPDB.
 */
final class RuteBeranda
{
    /**
     * Role yang punya dashboard sekolah (laporan lintas rombel), bukan
     * dashboard kelasnya sendiri.
     *
     * @var array<int, string>
     */
    private const ROLE_ADMIN = ['super-admin', 'admin'];

    public static function untuk(?User $user): string
    {
        if ($user === null) {
            return 'admin.dashboard';
        }

        if ($user->hasRole('siswa')) {
            return 'siswa.dashboard';
        }

        if ($user->hasRole('orang-tua')) {
            return 'ortu.dashboard';
        }

        // Guru punya dashboard kelas. Guru-piket bekerja di gerbang sekolah,
        // bukan di rombel ampuan, jadi pintunya langsung ke absensi.
        // super-admin dan admin tetap di laporan sekolah meski juga memegang role guru.
        if (! $user->hasRole(self::ROLE_ADMIN) && $user->hasRole('guru')) {
            return 'guru.dashboard';
        }

        if (! $user->hasRole(self::ROLE_ADMIN) && $user->hasRole('guru-piket')) {
            return 'guru.absensi';
        }

        // Pelatih luar khusus memakai area pembina. Guru yang kebetulan
        // juga memegang role ini tetap diarahkan ke dashboard gurunya.
        if (! $user->hasRole(self::ROLE_ADMIN) && $user->hasRole('pembina') && ! $user->hasRole('guru')) {
            return 'pembina.dashboard';
        }

        if (! $user->hasRole(self::ROLE_ADMIN) && $user->hasRole('jurnalistik')) {
            return 'jurnalistik.dashboard';
        }

        if (! $user->hasRole(self::ROLE_ADMIN) && $user->hasRole('petugas-ppdb')) {
            return 'petugas-ppdb.dashboard';
        }

        return 'admin.dashboard';
    }
}
