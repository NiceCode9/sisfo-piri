<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',
            'menus.view',
            'menus.create',
            'menus.edit',
            'menus.delete',
            'calon-siswas.view',
            'calon-siswas.create',
            'calon-siswas.edit',
            'calon-siswas.delete',
            'berkas-calon-siswas.view',
            'berkas-calon-siswas.edit',
            'biaya-pendaftarans.view',
            'biaya-pendaftarans.create',
            'biaya-pendaftarans.edit',
            'biaya-pendaftarans.delete',
            'pengumumans.view',
            'pengumumans.create',
            'pengumumans.edit',
            'pengumumans.delete',
            'gelombangs.view',
            'gelombangs.create',
            'gelombangs.edit',
            'gelombangs.delete',
            'siswas.view',
            'siswas.create',
            'siswas.edit',
            'siswas.delete',
            'tahun-ajarans.view',
            'tahun-ajarans.create',
            'tahun-ajarans.edit',
            'tahun-ajarans.delete',
            'jalur-pendaftarans.view',
            'jalur-pendaftarans.create',
            'jalur-pendaftarans.edit',
            'jalur-pendaftarans.delete',
            'kuota-pendaftarans.view',
            'kuota-pendaftarans.create',
            'kuota-pendaftarans.edit',
            'kuota-pendaftarans.delete',
            'pembayarans.view',
            'pembayarans.create',
            'pembayarans.edit',
            'pembayarans.delete',
            'rencana-angsurans.view',
            'rencana-angsurans.create',
            'rencana-angsurans.edit',
            'rencana-angsurans.delete',
            'pembayaran-lainnyas.view',
            'pembayaran-lainnyas.create',
            'pembayaran-lainnyas.edit',
            'pembayaran-lainnyas.delete',
            'profil-sekolahs.view',
            'profil-sekolahs.edit',
            'brosurs.view',
            'brosurs.create',
            'brosurs.edit',
            'brosurs.delete',
            'galeris.view',
            'galeris.create',
            'galeris.edit',
            'galeris.delete',
            'fasilitas.view',
            'fasilitas.create',
            'fasilitas.edit',
            'fasilitas.delete',
            'gurus.view',
            'gurus.create',
            'gurus.edit',
            'gurus.delete',
            'mata-pelajarans.view',
            'mata-pelajarans.create',
            'mata-pelajarans.edit',
            'mata-pelajarans.delete',
            'ekstrakurikulers.view',
            'ekstrakurikulers.create',
            'ekstrakurikulers.edit',
            'ekstrakurikulers.delete',
            'ekstrakurikulers.kelola',
            'kelas.view',
            'kelas.create',
            'kelas.edit',
            'kelas.delete',
            'pengampus.view',
            'pengampus.create',
            'pengampus.edit',
            'pengampus.delete',
            'wali-kelas.view',
            'rombels.view',
            'rombels.create',
            'rombels.edit',
            'rombels.delete',
            // `kenaikan-kelas.*` sengaja TETAP ADA meski menu dan route-nya
            // sudah dilebur ke wizard Tahun Ajaran Baru. Permission tidak
            // dihapus supaya role yang sudah dikonfigurasi di produksi tidak
            // ikut berubah, dan grant yang menggantung tidak jadi masalah —
            // middleware sudah tidak memakainya sebagai gerbang.
            'kenaikan-kelas.view',
            'kenaikan-kelas.execute',
            'tahun-ajaran-baru.view',
            'tahun-ajaran-baru.execute',
            'riwayat-kelas.manage',
            'absensis.view',
            'absensis.create',
            'absensis.edit',
            'pengaturans.view',
            'pengaturans.edit',
            'whatsapp.view',
            'whatsapp.manage',
            'materis.view',
            'materis.create',
            'materis.edit',
            'materis.delete',
            'tugas.view',
            'tugas.create',
            'tugas.edit',
            'tugas.delete',
            'tugas.nilai',
            'cbt.view',
            'cbt.manage',
            'dashboard.admin',
            'dashboard.guru',
            'dashboard.petugas-ppdb',
            // Berita & Jurnalistik
            'beritas.view',
            'beritas.create',
            'beritas.edit',
            'beritas.delete',
            'kategoris.view',
            'kategoris.create',
            'kategoris.edit',
            'kategoris.delete',
            'tags.view',
            'tags.create',
            'tags.edit',
            'tags.delete',
            'komentars.view',
            'komentars.approve',
            'komentars.reject',
            'media.view',
            'media.upload',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Permission absensis.delete tidak dipakai lagi; hapus dari instalasi lama.
        Permission::where('name', 'absensis.delete')->delete();

        // super-admin: semua permission; admin: kelola tanpa hapus.
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])
            ->givePermissionTo(Permission::all());

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'])
            ->givePermissionTo([
                'users.view', 'users.create', 'users.edit',
                'roles.view', 'roles.create', 'roles.edit',
                'menus.view', 'menus.create', 'menus.edit',
                'calon-siswas.view', 'calon-siswas.create', 'calon-siswas.edit',
                'berkas-calon-siswas.view', 'berkas-calon-siswas.edit',
                'biaya-pendaftarans.view', 'biaya-pendaftarans.create', 'biaya-pendaftarans.edit',
                'pengumumans.view', 'pengumumans.create', 'pengumumans.edit',
                'gelombangs.view', 'gelombangs.create', 'gelombangs.edit',
                'siswas.view', 'siswas.create', 'siswas.edit',
                'tahun-ajarans.view', 'tahun-ajarans.create', 'tahun-ajarans.edit',
                'jalur-pendaftarans.view', 'jalur-pendaftarans.create', 'jalur-pendaftarans.edit',
                'kuota-pendaftarans.view', 'kuota-pendaftarans.create', 'kuota-pendaftarans.edit',
                'pembayarans.view', 'pembayarans.create', 'pembayarans.edit',
                'rencana-angsurans.view', 'rencana-angsurans.create', 'rencana-angsurans.edit',
                'pembayaran-lainnyas.view', 'pembayaran-lainnyas.create', 'pembayaran-lainnyas.edit',
                'profil-sekolahs.view', 'profil-sekolahs.edit',
                'brosurs.view', 'brosurs.create', 'brosurs.edit',
                'galeris.view', 'galeris.create', 'galeris.edit',
                'fasilitas.view', 'fasilitas.create', 'fasilitas.edit',
                'gurus.view', 'gurus.create', 'gurus.edit',
                'mata-pelajarans.view', 'mata-pelajarans.create', 'mata-pelajarans.edit',
                'ekstrakurikulers.view', 'ekstrakurikulers.create', 'ekstrakurikulers.edit', 'ekstrakurikulers.kelola',
                'kelas.view', 'kelas.create', 'kelas.edit',
                'pengampus.view', 'pengampus.create', 'pengampus.edit',
                'wali-kelas.view',
                'rombels.view', 'rombels.create', 'rombels.edit', 'rombels.delete',
                'cbt.view', 'cbt.manage',
                'dashboard.admin',
                'materis.view', 'materis.create', 'materis.edit', 'materis.delete',
                'tugas.view', 'tugas.create', 'tugas.edit', 'tugas.delete', 'tugas.nilai',
                'kenaikan-kelas.view', 'kenaikan-kelas.execute',
                'tahun-ajaran-baru.view', 'tahun-ajaran-baru.execute',
                'riwayat-kelas.manage',
                'absensis.view', 'absensis.create', 'absensis.edit',
                'pengaturans.view', 'pengaturans.edit',
                'whatsapp.view', 'whatsapp.manage',
                'beritas.view', 'beritas.create', 'beritas.edit', 'beritas.delete',
            ]);

        // Guru piket: input dan pantau absensi harian, plus dashboard sendiri.
        Role::firstOrCreate(['name' => 'guru-piket', 'guard_name' => 'web'])
            ->syncPermissions(['absensis.view', 'absensis.create', 'absensis.edit', 'dashboard.guru']);

        // Guru: kelola bank soal & ujian untuk mapel yang diampu (policy cek pengampu).
        Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web'])
            ->syncPermissions(['absensis.view', 'materis.view', 'materis.create', 'materis.edit', 'materis.delete', 'tugas.view', 'tugas.create', 'tugas.edit', 'tugas.delete', 'tugas.nilai', 'cbt.view', 'cbt.manage', 'dashboard.guru']);

        // Jurnalistik: kelola seluruh siklus berita.
        Role::firstOrCreate(['name' => 'jurnalistik', 'guard_name' => 'web'])
            ->syncPermissions([
                'beritas.view', 'beritas.create', 'beritas.edit', 'beritas.delete',
                'kategoris.view', 'kategoris.create', 'kategoris.edit', 'kategoris.delete',
                'tags.view', 'tags.create', 'tags.edit', 'tags.delete',
                'komentars.view', 'komentars.approve', 'komentars.reject',
                'media.view', 'media.upload',
            ]);

        // Petugas PPDB menjalankan seluruh alur pendaftaran. Permission delete
        // master data tidak diberikan; pengecualiannya adalah batal angsuran.
        Role::firstOrCreate(['name' => 'petugas-ppdb', 'guard_name' => 'web'])
            ->syncPermissions([
                'berkas-calon-siswas.view', 'berkas-calon-siswas.edit',
                'biaya-pendaftarans.view', 'biaya-pendaftarans.create', 'biaya-pendaftarans.edit',
                'brosurs.view', 'brosurs.create', 'brosurs.edit',
                'calon-siswas.view', 'calon-siswas.create', 'calon-siswas.edit',
                'dashboard.petugas-ppdb',
                'fasilitas.view', 'fasilitas.create', 'fasilitas.edit',
                'galeris.view', 'galeris.create', 'galeris.edit',
                'gelombangs.view', 'gelombangs.create', 'gelombangs.edit',
                'jalur-pendaftarans.view', 'jalur-pendaftarans.create', 'jalur-pendaftarans.edit',
                'kuota-pendaftarans.view', 'kuota-pendaftarans.create', 'kuota-pendaftarans.edit',
                'pembayaran-lainnyas.view', 'pembayaran-lainnyas.create', 'pembayaran-lainnyas.edit',
                'pembayarans.view', 'pembayarans.create', 'pembayarans.edit',
                'pengumumans.view', 'pengumumans.create', 'pengumumans.edit',
                'rencana-angsurans.view', 'rencana-angsurans.create', 'rencana-angsurans.edit', 'rencana-angsurans.delete',
                'tahun-ajarans.view', 'tahun-ajarans.create', 'tahun-ajarans.edit',
            ]);

        // Siswa dan orang-tua tidak membuka halaman admin.
        // Akses mereka dilayani area khusus (siswa.* dan — menyusul A3 — ortu.*).
        Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web'])
            ->syncPermissions([]);

        Role::firstOrCreate(['name' => 'orang-tua', 'guard_name' => 'web'])
            ->syncPermissions([]);

        // ensure siswa still can view own payments even after permission cache
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
