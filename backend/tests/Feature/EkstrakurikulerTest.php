<?php

use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\PendaftaranEkskul;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\AkademikSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PpdbSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(PpdbSeeder::class);
    $this->seed(AkademikSeeder::class);
});

if (! function_exists('superAdminEkskul')) {
    function superAdminEkskul(): User
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        return $user;
    }
}

test('tamu tidak dapat membuka daftar ekstrakurikuler', function () {
    $this->get(route('admin.ekstrakurikulers.index'))->assertRedirect(route('login'));
});

test('user tanpa permission ditolak membuka daftar ekstrakurikuler', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.ekstrakurikulers.index'))->assertForbidden();
});

test('super-admin dapat membuka daftar ekstrakurikuler', function () {
    $this->actingAs(superAdminEkskul())->get(route('admin.ekstrakurikulers.index'))
        ->assertOk()
        ->assertSee('Daftar Ekstrakurikuler');
});

test('super-admin dapat menambah ekstrakurikuler dengan pembina guru', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $response = $this->actingAs(superAdminEkskul())->post(route('admin.ekstrakurikulers.store'), [
        'kode' => 'BADMINTON',
        'nama' => 'Badminton',
        'pembina_pilih' => 'guru:'.$guruA->id,
        'jadwal' => 'Selasa 15:00-17:00',
        'is_aktif' => '1',
    ]);

    $response->assertRedirect(route('admin.ekstrakurikulers.index'));
    $row = Ekstrakurikuler::where('kode', 'BADMINTON')->first();
    expect($row?->pembina)->toBe('Guru A')
        ->and($row?->pembina_guru_id)->toBe($guruA->id)
        ->and($row?->pembina_user_id)->toBeNull();
});

test('id guru tidak valid atau nonaktif ditolak', function () {
    $guruNonaktif = Guru::factory()->create(['nama' => 'Guru Nonaktif', 'is_aktif' => false]);

    $this->actingAs(superAdminEkskul())->post(route('admin.ekstrakurikulers.store'), [
        'kode' => 'TINJU',
        'nama' => 'Tinju',
        'pembina_pilih' => 'guru:'.$guruNonaktif->id,
        'is_aktif' => '1',
    ])->assertSessionHasErrors('pembina_guru_id');

    expect(Ekstrakurikuler::where('kode', 'TINJU')->exists())->toBeFalse();
});

test('akun pelatih luar berrole pembina tersimpan sebagai tautan user', function () {
    $pelatih = User::factory()->create(['name' => 'Coach Luar']);
    $pelatih->assignRole('pembina');

    $response = $this->actingAs(superAdminEkskul())->post(route('admin.ekstrakurikulers.store'), [
        'kode' => 'KARATE',
        'nama' => 'Karate',
        'pembina_pilih' => 'user:'.$pelatih->id,
        'is_aktif' => '1',
    ]);

    $response->assertRedirect(route('admin.ekstrakurikulers.index'));
    $row = Ekstrakurikuler::where('kode', 'KARATE')->first();
    expect($row?->pembina_user_id)->toBe($pelatih->id)
        ->and($row?->pembina_guru_id)->toBeNull()
        ->and($row?->pembina)->toBe('Coach Luar');
});

test('user tanpa role pembina tidak bisa dipilih sebagai pembina luar', function () {
    $biasa = User::factory()->create(['name' => 'User Biasa']);

    $this->actingAs(superAdminEkskul())->post(route('admin.ekstrakurikulers.store'), [
        'kode' => 'SILAT',
        'nama' => 'Silat',
        'pembina_pilih' => 'user:'.$biasa->id,
        'is_aktif' => '1',
    ])->assertSessionHasErrors('pembina_user_id');

    expect(Ekstrakurikuler::where('kode', 'SILAT')->exists())->toBeFalse();
});

test('pembina luar sekolah disimpan dari input manual', function () {
    $response = $this->actingAs(superAdminEkskul())->post(route('admin.ekstrakurikulers.store'), [
        'kode' => 'KARATE',
        'nama' => 'Karate',
        'pembina_pilih' => '__luar__',
        'pembina_manual' => 'Sensei Takeshi',
        'is_aktif' => '1',
    ]);

    $response->assertRedirect(route('admin.ekstrakurikulers.index'));
    expect(Ekstrakurikuler::where('kode', 'KARATE')->first()?->pembina)->toBe('Sensei Takeshi');
});

test('pembina luar tanpa nama manual ditolak', function () {
    $this->actingAs(superAdminEkskul())->post(route('admin.ekstrakurikulers.store'), [
        'kode' => 'SILAT',
        'nama' => 'Silat',
        'pembina_pilih' => '__luar__',
        'is_aktif' => '1',
    ])->assertSessionHasErrors('pembina_manual');
});

test('kode duplikat ditolak', function () {
    $this->actingAs(superAdminEkskul())->post(route('admin.ekstrakurikulers.store'), [
        'kode' => 'PRAMUKA',
        'nama' => 'Pramuka Duplikat',
        'is_aktif' => '1',
    ])->assertSessionHasErrors('kode');
});

test('super-admin dapat memperbarui ekstrakurikuler', function () {
    $ekskul = Ekstrakurikuler::where('kode', 'FUTSAL')->firstOrFail();

    $this->actingAs(superAdminEkskul())->put(route('admin.ekstrakurikulers.update', $ekskul), [
        'kode' => 'FUTSAL',
        'nama' => 'Futsal Putra',
        'pembina_pilih' => '__luar__',
        'pembina_manual' => 'Coach Budi',
        'jadwal' => 'Rabu 16:00-18:00',
        'is_aktif' => '1',
    ])->assertRedirect(route('admin.ekstrakurikulers.index'));

    expect($ekskul->fresh()->nama)->toBe('Futsal Putra')
        ->and($ekskul->fresh()->pembina)->toBe('Coach Budi');
});

test('admin tanpa permission delete tidak dapat menghapus', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $ekskul = Ekstrakurikuler::where('kode', 'PMR')->firstOrFail();

    $this->actingAs($admin)->delete(route('admin.ekstrakurikulers.destroy', $ekskul))->assertForbidden();
    expect(Ekstrakurikuler::where('kode', 'PMR')->exists())->toBeTrue();
});

test('ekskul yang masih memiliki anggota tidak dapat dihapus', function () {
    $pmr = Ekstrakurikuler::where('kode', 'PMR')->firstOrFail();
    $rombel = Rombel::firstOrFail();
    $user = User::factory()->create(['username' => 'siswa-guard-ekskul']);
    $siswa = Siswa::create([
        'user_id' => $user->id,
        'nis' => '9201',
        'nisn' => '009920101',
        'tahun_ajaran_id' => $rombel->tahun_ajaran_id,
        'kelas_id' => $rombel->kelas_id,
        'is_aktif' => true,
    ]);
    PendaftaranEkskul::create([
        'ekstrakurikuler_id' => $pmr->id,
        'siswa_id' => $siswa->id,
        'tahun_ajaran_id' => TahunAjaran::aktif()->firstOrFail()->id,
        'status' => PendaftaranEkskul::STATUS_MENUNGGU,
    ]);

    $this->actingAs(superAdminEkskul())
        ->delete(route('admin.ekstrakurikulers.destroy', $pmr))
        ->assertSessionHas('error');

    expect(Ekstrakurikuler::where('kode', 'PMR')->exists())->toBeTrue();
});

test('role admin mendapat permission kelola tetapi bukan permission delete katalog', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    expect($admin->can('ekstrakurikulers.kelola'))->toBeTrue()
        ->and($admin->can('ekstrakurikulers.delete'))->toBeFalse();
});

test('mengedit ekskul tetap mempertahankan pembina guru yang sudah nonaktif', function () {
    $guru = Guru::factory()->create(['nama' => 'Guru Kelak Nonaktif', 'is_aktif' => true]);
    $ekskul = Ekstrakurikuler::create([
        'kode' => 'PANAHAN', 'nama' => 'Panahan', 'pembina' => $guru->nama,
        'pembina_guru_id' => $guru->id, 'is_aktif' => true,
    ]);
    $guru->update(['is_aktif' => false]);

    $this->actingAs(superAdminEkskul())
        ->get(route('admin.ekstrakurikulers.edit', $ekskul))
        ->assertOk()
        ->assertSee('Guru Kelak Nonaktif (nonaktif)');

    $this->actingAs(superAdminEkskul())
        ->put(route('admin.ekstrakurikulers.update', $ekskul), [
            'kode' => 'PANAHAN', 'nama' => 'Panahan',
            'pembina_pilih' => 'guru:'.$guru->id,
            'jadwal' => 'Kamis 15:00-17:00', 'is_aktif' => '1',
        ])
        ->assertRedirect(route('admin.ekstrakurikulers.index'));

    expect($ekskul->fresh()->pembina_guru_id)->toBe($guru->id)
        ->and($ekskul->fresh()->jadwal)->toBe('Kamis 15:00-17:00');
});

test('mengedit ekskul tetap mempertahankan pelatih luar yang rolenya dicabut', function () {
    $pelatih = User::factory()->create(['name' => 'Coach Dicabut Role']);
    $pelatih->assignRole('pembina');
    $ekskul = Ekstrakurikuler::create([
        'kode' => 'DAYUNG', 'nama' => 'Dayung', 'pembina' => 'Coach Dicabut Role',
        'pembina_user_id' => $pelatih->id, 'is_aktif' => true,
    ]);
    $pelatih->removeRole('pembina');

    $this->actingAs(superAdminEkskul())
        ->get(route('admin.ekstrakurikulers.edit', $ekskul))
        ->assertOk()
        ->assertSee('Coach Dicabut Role (Pelatih Luar) (role dicabut)');

    $this->actingAs(superAdminEkskul())
        ->put(route('admin.ekstrakurikulers.update', $ekskul), [
            'kode' => 'DAYUNG', 'nama' => 'Dayung',
            'pembina_pilih' => 'user:'.$pelatih->id,
            'jadwal' => 'Jumat 15:00-17:00', 'is_aktif' => '1',
        ])
        ->assertRedirect(route('admin.ekstrakurikulers.index'));

    expect($ekskul->fresh()->pembina_user_id)->toBe($pelatih->id)
        ->and($ekskul->fresh()->jadwal)->toBe('Jumat 15:00-17:00');
});

test('update tidak bisa berpindah ke guru nonaktif lain', function () {
    $guruAktif = Guru::where('nama', 'Guru A')->firstOrFail();
    $guruNonaktif = Guru::factory()->create(['nama' => 'Guru Sangat Nonaktif', 'is_aktif' => false]);
    $ekskul = Ekstrakurikuler::create([
        'kode' => 'CIPTA', 'nama' => 'Cipta', 'pembina' => $guruAktif->nama,
        'pembina_guru_id' => $guruAktif->id, 'is_aktif' => true,
    ]);

    $this->actingAs(superAdminEkskul())
        ->put(route('admin.ekstrakurikulers.update', $ekskul), [
            'kode' => 'CIPTA', 'nama' => 'Cipta',
            'pembina_pilih' => 'guru:'.$guruNonaktif->id, 'is_aktif' => '1',
        ])
        ->assertSessionHasErrors('pembina_guru_id');

    expect($ekskul->fresh()->pembina_guru_id)->toBe($guruAktif->id);
});

test('super-admin dapat menghapus ekstrakurikuler', function () {
    $ekskul = Ekstrakurikuler::where('kode', 'ROHIS')->firstOrFail();

    $this->actingAs(superAdminEkskul())->delete(route('admin.ekstrakurikulers.destroy', $ekskul))
        ->assertRedirect(route('admin.ekstrakurikulers.index'));
    expect(Ekstrakurikuler::where('kode', 'ROHIS')->exists())->toBeFalse();
});
