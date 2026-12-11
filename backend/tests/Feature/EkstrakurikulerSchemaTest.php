<?php

use App\Models\AbsensiEkskul;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\NilaiEkskul;
use App\Models\PendaftaranEkskul;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\AkademikSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PpdbSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(PpdbSeeder::class);
    $this->seed(AkademikSeeder::class);
});

if (! function_exists('buatSiswaEkskulSchema')) {
    function buatSiswaEkskulSchema(): Siswa
    {
        $rombel = Rombel::firstOrFail();
        $user = User::factory()->create(['username' => 'siswa-skema-ekskul']);
        $user->assignRole('siswa');

        return Siswa::create([
            'user_id' => $user->id,
            'nis' => '9101',
            'nisn' => '009910101',
            'tahun_ajaran_id' => $rombel->tahun_ajaran_id,
            'kelas_id' => $rombel->kelas_id,
            'is_aktif' => true,
        ]);
    }
}

test('label predikat hanya ada di model nilai ekskul', function () {
    expect(NilaiEkskul::PREDIKAT)->toBe([
        'A' => 'Sangat Baik', 'B' => 'Baik', 'C' => 'Kurang', 'D' => 'Sangat Kurang',
    ])->and(NilaiEkskul::SEMESTER)->toBe(['ganjil', 'genap'])
        ->and(AbsensiEkskul::STATUS)->toBe(['hadir', 'sakit', 'izin', 'alpa']);
});

test('satu siswa tidak bisa dua baris pendaftaran pada ekskul dan tahun yang sama', function () {
    $ekskul = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $siswa = buatSiswaEkskulSchema();
    $tahun = TahunAjaran::aktif()->firstOrFail();

    PendaftaranEkskul::create([
        'ekstrakurikuler_id' => $ekskul->id,
        'siswa_id' => $siswa->id,
        'tahun_ajaran_id' => $tahun->id,
        'status' => PendaftaranEkskul::STATUS_MENUNGGU,
    ]);

    expect(fn () => PendaftaranEkskul::create([
        'ekstrakurikuler_id' => $ekskul->id,
        'siswa_id' => $siswa->id,
        'tahun_ajaran_id' => $tahun->id,
        'status' => PendaftaranEkskul::STATUS_MENUNGGU,
    ]))->toThrow(QueryException::class);
});

test('nama index pendaftaran ekskul tidak melebihi batas MySQL', function () {
    $names = collect(Schema::getIndexes('pendaftaran_ekskuls'))->pluck('name');

    expect($names)->toContain('pendaftaran_ekskul_unik')
        ->and($names)->toContain('pendaftaran_ekskul_status_tahun_idx')
        ->and($names->every(fn (string $name) => strlen($name) <= 64))->toBeTrue();
});

test('nama pembina tampil memakai guru terhubung lalu user pembina lalu teks manual', function () {
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $guruA->update(['nama' => 'Guru A Diganti']);

    expect($pramuka->fresh()->pembina_tampil)->toBe('Guru A Diganti');

    $pelatih = User::factory()->create(['name' => 'Coach Luar']);
    $futsal = Ekstrakurikuler::where('kode', 'FUTSAL')->firstOrFail();
    $futsal->update(['pembina' => null, 'pembina_user_id' => $pelatih->id]);

    expect($futsal->fresh()->pembina_tampil)->toBe('Coach Luar');

    $pmr = Ekstrakurikuler::where('kode', 'PMR')->firstOrFail();
    $pmr->update(['pembina' => 'Pembina Manual']);

    expect($pmr->fresh()->pembina_tampil)->toBe('Pembina Manual');
});
