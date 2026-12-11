<?php

use App\Models\Ekstrakurikuler;
use App\Models\PendaftaranEkskul;
use App\Models\RiwayatKelas;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\AkademikSeeder;
use Database\Seeders\PpdbSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PpdbSeeder::class);
    $this->seed(AkademikSeeder::class);
});

if (! function_exists('buatSiswaPendaftarEkskul')) {
    function buatSiswaPendaftarEkskul(string $username, string $nis, string $nisn, bool $aktif = true): array
    {
        $rombel = Rombel::firstOrFail();
        $user = User::factory()->create(['username' => $username]);
        $user->assignRole('siswa');
        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'nisn' => $nisn,
            'tahun_ajaran_id' => $rombel->tahun_ajaran_id,
            'kelas_id' => $rombel->kelas_id,
            'is_aktif' => $aktif,
        ]);
        RiwayatKelas::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $rombel->kelas_id,
            'tahun_ajaran_id' => $rombel->tahun_ajaran_id,
            'status' => 'aktif',
        ]);

        return [$user, $siswa];
    }
}

test('siswa dapat mendaftar lebih dari satu ekskul dan statusnya menunggu', function () {
    [$user] = buatSiswaPendaftarEkskul('siswa-ekskul-multi', '9301', '009930101');

    foreach (['PRAMUKA', 'FUTSAL'] as $kode) {
        $ekskul = Ekstrakurikuler::where('kode', $kode)->firstOrFail();
        $this->actingAs($user)
            ->post(route('siswa.ekstrakurikuler.daftar', $ekskul))
            ->assertRedirect(route('siswa.ekstrakurikuler.saya'));
    }

    expect(PendaftaranEkskul::where('status', PendaftaranEkskul::STATUS_MENUNGGU)->count())->toBe(2);
});

test('pendaftaran ganda pada ekskul dan tahun yang sama ditolak', function () {
    [$user] = buatSiswaPendaftarEkskul('siswa-ekskul-ganda', '9302', '009930102');
    $ekskul = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();

    $this->actingAs($user)->post(route('siswa.ekstrakurikuler.daftar', $ekskul));
    $this->actingAs($user)->post(route('siswa.ekstrakurikuler.daftar', $ekskul))
        ->assertSessionHas('error');

    expect(PendaftaranEkskul::count())->toBe(1);
});

test('siswa tidak aktif tidak bisa mendaftar lewat POST langsung', function () {
    [$user] = buatSiswaPendaftarEkskul('siswa-ekskul-nonaktif', '9303', '009930103', aktif: false);
    $ekskul = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();

    $this->actingAs($user)->post(route('siswa.ekstrakurikuler.daftar', $ekskul))
        ->assertForbidden();

    expect(PendaftaranEkskul::count())->toBe(0);
});

test('daftar ulang setelah ditolak mengatur baris yang sama kembali menunggu', function () {
    [$user, $siswa] = buatSiswaPendaftarEkskul('siswa-ekskul-ulang', '9304', '009930104');
    $ekskul = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $baris = PendaftaranEkskul::create([
        'ekstrakurikuler_id' => $ekskul->id,
        'siswa_id' => $siswa->id,
        'tahun_ajaran_id' => TahunAjaran::aktif()->firstOrFail()->id,
        'status' => PendaftaranEkskul::STATUS_DITOLAK,
        'disetujui_oleh' => $user->id,
        'disetujui_pada' => now(),
        'catatan_penolakan' => 'Sudah penuh.',
    ]);

    $this->actingAs($user)->post(route('siswa.ekstrakurikuler.daftar', $ekskul))
        ->assertRedirect(route('siswa.ekstrakurikuler.saya'));

    $baris->refresh();
    expect(PendaftaranEkskul::count())->toBe(1)
        ->and($baris->status)->toBe(PendaftaranEkskul::STATUS_MENUNGGU)
        ->and($baris->disetujui_oleh)->toBeNull()
        ->and($baris->disetujui_pada)->toBeNull()
        ->and($baris->catatan_penolakan)->toBeNull();
});

test('membatalkan pendaftaran menunggu menghapus baris', function () {
    [$user, $siswa] = buatSiswaPendaftarEkskul('siswa-ekskul-batal', '9305', '009930105');
    $baris = PendaftaranEkskul::create([
        'ekstrakurikuler_id' => Ekstrakurikuler::where('kode', 'PMR')->firstOrFail()->id,
        'siswa_id' => $siswa->id,
        'tahun_ajaran_id' => TahunAjaran::aktif()->firstOrFail()->id,
        'status' => PendaftaranEkskul::STATUS_MENUNGGU,
    ]);

    $this->actingAs($user)->delete(route('siswa.ekstrakurikuler.batalkan', $baris))
        ->assertRedirect(route('siswa.ekstrakurikuler.saya'));

    expect(PendaftaranEkskul::count())->toBe(0);
});

test('keluar dari pendaftaran diterima mengubah status dan tetap ada', function () {
    [$user, $siswa] = buatSiswaPendaftarEkskul('siswa-ekskul-keluar', '9306', '009930106');
    $baris = PendaftaranEkskul::create([
        'ekstrakurikuler_id' => Ekstrakurikuler::where('kode', 'PMR')->firstOrFail()->id,
        'siswa_id' => $siswa->id,
        'tahun_ajaran_id' => TahunAjaran::aktif()->firstOrFail()->id,
        'status' => PendaftaranEkskul::STATUS_DITERIMA,
    ]);

    $this->actingAs($user)->delete(route('siswa.ekstrakurikuler.batalkan', $baris))
        ->assertRedirect(route('siswa.ekstrakurikuler.saya'));

    expect($baris->fresh()->status)->toBe(PendaftaranEkskul::STATUS_KELUAR);
});

test('siswa lain tidak bisa membatalkan pendaftaran milik temannya', function () {
    [, $siswa] = buatSiswaPendaftarEkskul('siswa-ekskul-pemilik', '9307', '009930107');
    [$userLain] = buatSiswaPendaftarEkskul('siswa-ekskul-lain', '9308', '009930108');
    $baris = PendaftaranEkskul::create([
        'ekstrakurikuler_id' => Ekstrakurikuler::where('kode', 'PMR')->firstOrFail()->id,
        'siswa_id' => $siswa->id,
        'tahun_ajaran_id' => TahunAjaran::aktif()->firstOrFail()->id,
        'status' => PendaftaranEkskul::STATUS_MENUNGGU,
    ]);

    $this->actingAs($userLain)->delete(route('siswa.ekstrakurikuler.batalkan', $baris))
        ->assertForbidden();

    expect(PendaftaranEkskul::whereKey($baris->id)->exists())->toBeTrue();
});

test('katalog hanya menampilkan ekskul aktif', function () {
    [$user] = buatSiswaPendaftarEkskul('siswa-ekskul-katalog', '9309', '009930109');
    Ekstrakurikuler::create([
        'kode' => 'LAMA', 'nama' => 'Klub Sudah Dimatikan', 'is_aktif' => false,
    ]);

    $this->actingAs($user)->get(route('siswa.ekstrakurikuler.index'))
        ->assertOk()
        ->assertSee('Pramuka')
        ->assertDontSee('Klub Sudah Dimatikan');
});

test('tanpa tahun ajaran aktif pendaftaran tidak tersedia', function () {
    [$user] = buatSiswaPendaftarEkskul('siswa-ekskul-natahun', '9310', '009930110');
    TahunAjaran::query()->update(['status_aktif' => false]);
    $ekskul = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();

    $this->actingAs($user)->get(route('siswa.ekstrakurikuler.index'))
        ->assertOk()
        ->assertSee('Pendaftaran ekstrakurikuler belum tersedia');

    $this->actingAs($user)->post(route('siswa.ekstrakurikuler.daftar', $ekskul))
        ->assertSessionHas('error');

    expect(PendaftaranEkskul::count())->toBe(0);
});
