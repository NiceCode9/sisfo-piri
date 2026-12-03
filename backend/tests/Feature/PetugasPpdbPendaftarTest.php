<?php

use App\Models\CalonSiswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(MenuSeeder::class);

    $this->tahunAktif = TahunAjaran::factory()->aktif()->create();
    $this->tahunLama = TahunAjaran::factory()->create();
});

function petugas(): User
{
    static $n = 0;
    $n++;

    $user = User::factory()->create(['username' => 'petugas-'.$n]);
    $user->assignRole('petugas-ppdb');

    return $user;
}

function calonUji(TahunAjaran $tahun, string $status, ?string $createdAt = null): CalonSiswa
{
    static $n = 0;
    $n++;

    $user = User::factory()->create();

    $calon = CalonSiswa::create([
        'user_id' => $user->id,
        'no_pendaftaran' => 'PPDB-UJI-'.$n,
        'nik' => (string) (3200000000000000 + $n),
        'nama_lengkap' => 'Pendaftar Uji '.$n,
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Bandung',
        'tanggal_lahir' => '2012-01-01',
        'agama' => 'Islam',
        'alamat' => 'Jl. Uji',
        'tahun_ajaran_id' => $tahun->id,
        'status_pendaftaran' => $status,
    ]);

    if ($createdAt !== null) {
        $calon->forceFill(['created_at' => $createdAt])->save();
    }

    return $calon;
}

test('tanpa filter dashboard memakai tahun ajaran aktif', function () {
    calonUji($this->tahunAktif, 'menunggu');
    calonUji($this->tahunLama, 'diterima');

    $html = $this->actingAs(petugas())->get(route('petugas-ppdb.dashboard'))
        ->assertOk()->getContent();

    expect($html)->toContain('Menunggu')
        ->toContain('1 pendaftar')
        ->not->toContain('2 pendaftar');
});

test('filter tahun ajaran mengganti angka dan ditolak bila tidak ada', function () {
    calonUji($this->tahunAktif, 'menunggu');
    calonUji($this->tahunLama, 'diterima');

    $this->actingAs(petugas())->get(route('petugas-ppdb.dashboard', ['tahun_ajaran_id' => 999999]))
        ->assertSessionHasErrors('tahun_ajaran_id');

    $this->actingAs(petugas())->get(route('petugas-ppdb.dashboard', ['tahun_ajaran_id' => $this->tahunLama->id]))
        ->assertOk()->assertSee('Diterima');
});

test('tanpa tahun ajaran aktif dashboard tidak menampilkan data tahun lain', function () {
    $this->tahunAktif->update(['status_aktif' => false]);
    calonUji($this->tahunAktif, 'menunggu');
    calonUji($this->tahunLama, 'diterima');

    $html = $this->actingAs(petugas())->get(route('petugas-ppdb.dashboard'))
        ->assertOk()->getContent();

    expect($html)->toContain('0 pendaftar')
        ->toContain('0 belum lunas')
        ->toContain('0 lunas')
        ->not->toContain('2 pendaftar');
});

test('tren pendaftar dihitung per hari untuk tahun terpilih', function () {
    calonUji($this->tahunAktif, 'menunggu', now()->toDateTimeString());
    calonUji($this->tahunLama, 'menunggu', now()->toDateTimeString());

    $html = $this->actingAs(petugas())->get(route('petugas-ppdb.dashboard'))->assertOk()->getContent();

    preg_match('/data-chart data-target="chartTrenPendaftarPetugas">(.*?)<\/script>/s', $html, $cocok);
    $data = json_decode($cocok[1] ?? '{}', true)['data']['datasets'][0]['data'];

    expect($data)->toHaveCount(30)->and((int) end($data))->toBe(1);
});
