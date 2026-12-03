<?php

use App\Models\BiayaPendaftaran;
use App\Models\CalonSiswa;
use App\Models\Pembayaran;
use App\Models\RencanaAngsuran;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\TagihanCalon;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(MenuSeeder::class);

    $this->tahunAktif = TahunAjaran::factory()->aktif()->create();
    $this->tahunLama = TahunAjaran::factory()->create();
    $this->biaya = BiayaPendaftaran::create([
        'tahun_ajaran_id' => $this->tahunAktif->id,
        'jenis_biaya' => 'Biaya Pendaftaran',
        'jumlah' => 100000,
        'mata_uang' => 'IDR',
        'wajib_bayar' => true,
        'target' => 'semua',
    ]);
});

function petugasBayar(): User
{
    $user = User::factory()->create();
    $user->assignRole('petugas-ppdb');

    return $user;
}

function calonBayar(TahunAjaran $tahun, string $status = 'menunggu'): CalonSiswa
{
    static $n = 0;
    $n++;

    return CalonSiswa::create([
        'tahun_ajaran_id' => $tahun->id,
        'no_pendaftaran' => 'BAYAR-UJI-'.$n,
        'nik' => (string) (3100000000000000 + $n),
        'nama_lengkap' => 'Calon Bayar Uji '.$n,
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Bandung',
        'tanggal_lahir' => '2012-01-01',
        'agama' => 'Islam',
        'alamat' => 'Jl. Uji',
        'status_pendaftaran' => $status,
    ]);
}

function bayarLunas(CalonSiswa $calon, BiayaPendaftaran $biaya, int $jumlah, string $kode): Pembayaran
{
    return Pembayaran::create([
        'calon_siswa_id' => $calon->id,
        'biaya_pendaftaran_id' => $biaya->id,
        'kode_pembayaran' => $kode,
        'jumlah' => $jumlah,
        'metode_pembayaran' => 'tunai',
        'jenis_pembayaran' => 'penuh',
        'status' => 'berhasil',
        'tanggal_pembayaran' => now()->toDateString(),
    ]);
}

test('belum lunas dan lunas dihitung dari tagihan wajib', function () {
    calonBayar($this->tahunAktif);
    $lunas = calonBayar($this->tahunAktif);
    bayarLunas($lunas, $this->biaya, 100000, 'PAY-UJI-1001');

    $html = $this->actingAs(petugasBayar())->get(route('petugas-ppdb.dashboard'))
        ->assertOk()->getContent();

    expect($html)->toContain('1 belum lunas')->and($html)->toContain('1 lunas');
});

test('calon ditolak tidak masuk angka dan daftar pembayaran', function () {
    calonBayar($this->tahunAktif, 'ditolak');
    calonBayar($this->tahunAktif);

    $html = $this->actingAs(petugasBayar())->get(route('petugas-ppdb.dashboard'))
        ->assertOk()->getContent();

    expect($html)->toContain('1 belum lunas')
        ->and($html)->not->toContain('Calon Bayar Uji 1');
});

test('angsuran tidak dihitung dua kali', function () {
    $calon = calonBayar($this->tahunAktif);
    $induk = bayarLunas($calon, $this->biaya, 100000, 'PAY-UJI-2001');
    bayarLunas($calon, $this->biaya, 50000, 'PAY-UJI-2002');
    bayarLunas($calon, $this->biaya, 50000, 'PAY-UJI-2003');

    RencanaAngsuran::create([
        'calon_siswa_id' => $calon->id,
        'biaya_pendaftaran_id' => $this->biaya->id,
        'pembayaran_id' => $induk->id,
        'kode_angsuran' => 'ANG-UJI-2001',
        'total_biaya' => 100000,
        'dp_dibayar' => 50000,
        'sisa_hutang' => 0,
        'jumlah_cicilan' => 1,
        'nominal_per_cicilan' => 50000,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->toDateString(),
        'status' => 'lunas',
    ]);

    $html = $this->actingAs(petugasBayar())->get(route('petugas-ppdb.dashboard'))
        ->assertOk()->getContent();

    expect($html)->toContain('1 lunas')
        ->and($html)->not->toContain('1 belum lunas')
        ->and($html)->toContain('Rp 100.000')
        ->and($html)->not->toContain('Rp 200.000');
});

test('kalkulator tagihan memakai relasi yang sudah dimuat tanpa query baru', function () {
    $calon = calonBayar($this->tahunAktif);
    bayarLunas($calon, $this->biaya, 100000, 'PAY-UJI-5001');
    $calon->load(['berkasCalonSiswa', 'tahunAjaran.biayaPendaftaran', 'pembayaran', 'rencanaAngsuran']);

    DB::enableQueryLog();
    DB::flushQueryLog();

    $tagihan = TagihanCalon::untuk($calon);

    expect($tagihan->sisaWajib())->toBe(0.0)
        ->and(DB::getQueryLog())->toBe([]);
});

test('nominal masuk bulan berjalan dibatasi tahun ajaran terpilih', function () {
    $biayaLama = BiayaPendaftaran::create([
        'tahun_ajaran_id' => $this->tahunLama->id,
        'jenis_biaya' => 'Biaya Pendaftaran',
        'jumlah' => 200000,
        'mata_uang' => 'IDR',
        'wajib_bayar' => true,
        'target' => 'semua',
    ]);

    bayarLunas(calonBayar($this->tahunAktif), $this->biaya, 100000, 'PAY-UJI-3001');
    bayarLunas(calonBayar($this->tahunLama), $biayaLama, 200000, 'PAY-UJI-3002');

    $html = $this->actingAs(petugasBayar())->get(route('petugas-ppdb.dashboard'))
        ->assertOk()->getContent();

    expect($html)->toContain('Rp 100.000')->and($html)->not->toContain('Rp 300.000');
});
