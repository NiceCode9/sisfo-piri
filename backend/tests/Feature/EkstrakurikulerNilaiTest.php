<?php

use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\NilaiEkskul;
use App\Models\PendaftaranEkskul;
use App\Models\RiwayatKelas;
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

if (! function_exists('buatSiswaNilaiEkskul')) {
    function buatSiswaNilaiEkskul(string $username, string $nama, string $nis): Siswa
    {
        $rombel = Rombel::firstOrFail();
        $user = User::factory()->create(['username' => $username, 'name' => $nama]);
        $user->assignRole('siswa');
        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'nisn' => '0099'.$nis,
            'tahun_ajaran_id' => $rombel->tahun_ajaran_id,
            'kelas_id' => $rombel->kelas_id,
            'is_aktif' => true,
        ]);
        RiwayatKelas::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $rombel->kelas_id,
            'tahun_ajaran_id' => $rombel->tahun_ajaran_id,
            'status' => 'aktif',
        ]);

        return $siswa;
    }
}

if (! function_exists('buatPendaftaranNilai')) {
    function buatPendaftaranNilai(Ekstrakurikuler $ekskul, Siswa $siswa, string $status): PendaftaranEkskul
    {
        return PendaftaranEkskul::create([
            'ekstrakurikuler_id' => $ekskul->id,
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => TahunAjaran::aktif()->firstOrFail()->id,
            'status' => $status,
        ]);
    }
}

test('pembina mengisi predikat berbeda untuk ganjil dan genap', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $pend = buatPendaftaranNilai($pramuka, buatSiswaNilaiEkskul('siswa-nilai-a', 'Siswa Nilai A', '9601'), PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.nilai', $pramuka), [
        'semester' => 'ganjil',
        'rows' => [$pend->id => ['predikat' => 'A']],
    ]);
    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.nilai', $pramuka), [
        'semester' => 'genap',
        'rows' => [$pend->id => ['predikat' => 'B']],
    ]);

    expect(NilaiEkskul::count())->toBe(2)
        ->and($pend->fresh()->nilais()->where('semester', 'ganjil')->first()->predikat)->toBe('A')
        ->and($pend->fresh()->nilais()->where('semester', 'genap')->first()->predikat)->toBe('B');
});

test('mengosongkan predikat menghapus nilai semester itu', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $pend = buatPendaftaranNilai($pramuka, buatSiswaNilaiEkskul('siswa-nilai-kosong', 'Siswa Kosong', '9602'), PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.nilai', $pramuka), [
        'semester' => 'ganjil',
        'rows' => [$pend->id => ['predikat' => 'A']],
    ]);
    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.nilai', $pramuka), [
        'semester' => 'ganjil',
        'rows' => [$pend->id => ['predikat' => '']],
    ]);

    expect(NilaiEkskul::count())->toBe(0);
});

test('anggota yang sudah keluar tetap bisa dinilai, yang menunggu tidak', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $keluar = buatPendaftaranNilai($pramuka, buatSiswaNilaiEkskul('siswa-nilai-keluar', 'Siswa Sudah Keluar', '9603'), PendaftaranEkskul::STATUS_KELUAR);
    $menunggu = buatPendaftaranNilai($pramuka, buatSiswaNilaiEkskul('siswa-nilai-tunggu', 'Siswa Masih Menunggu', '9604'), PendaftaranEkskul::STATUS_MENUNGGU);

    $this->actingAs($guruA->user)->get(route('guru.ekstrakurikuler.nilai', $pramuka))
        ->assertOk()
        ->assertSee('Siswa Sudah Keluar')
        ->assertDontSee('Siswa Masih Menunggu');

    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.nilai', $pramuka), [
        'semester' => 'ganjil',
        'rows' => [
            $keluar->id => ['predikat' => 'B'],
            $menunggu->id => ['predikat' => 'A'],
        ],
    ]);

    expect(NilaiEkskul::where('pendaftaran_ekskul_id', $keluar->id)->exists())->toBeTrue()
        ->and(NilaiEkskul::where('pendaftaran_ekskul_id', $menunggu->id)->exists())->toBeFalse();
});

test('pembina ekskul lain ditolak dan label predikat berasal dari model', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $guruD = Guru::where('nama', 'Guru D')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $pend = buatPendaftaranNilai($pramuka, buatSiswaNilaiEkskul('siswa-nilai-label', 'Siswa Label', '9605'), PendaftaranEkskul::STATUS_DITERIMA);
    NilaiEkskul::create([
        'pendaftaran_ekskul_id' => $pend->id,
        'semester' => 'ganjil',
        'predikat' => 'A',
        'dicatat_oleh' => $guruA->user_id,
    ]);

    $this->actingAs($guruA->user)->get(route('guru.ekstrakurikuler.nilai', [$pramuka, 'semester' => 'ganjil']))
        ->assertOk()
        ->assertSee('Sangat Baik');

    $this->actingAs($guruD->user)->get(route('guru.ekstrakurikuler.nilai', $pramuka))
        ->assertForbidden();
});

test('submit nilai dengan semua baris di luar roster memberi error bukan sukses', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $futsal = Ekstrakurikuler::where('kode', 'FUTSAL')->firstOrFail();
    $pendLain = buatPendaftaranNilai($futsal, buatSiswaNilaiEkskul('siswa-nilai-luar-roster', 'Siswa Luar Roster Nilai', '9607'), PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.nilai', $pramuka), [
        'semester' => 'ganjil',
        'rows' => [$pendLain->id => ['predikat' => 'A']],
    ])->assertSessionHas('error');

    expect(NilaiEkskul::count())->toBe(0);
});

test('pelatih luar mengisi nilai ekskulnya sendiri dari area pembina', function () {
    $pelatih = User::factory()->create(['name' => 'Coach Nilai']);
    $pelatih->assignRole('pembina');
    $futsal = Ekstrakurikuler::where('kode', 'FUTSAL')->firstOrFail();
    $futsal->update(['pembina_user_id' => $pelatih->id]);
    $pend = buatPendaftaranNilai($futsal, buatSiswaNilaiEkskul('siswa-nilai-luar', 'Siswa Luar Nilai', '9606'), PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($pelatih)->post(route('pembina.ekstrakurikuler.nilai', $futsal), [
        'semester' => 'genap',
        'rows' => [$pend->id => ['predikat' => 'B']],
    ])->assertRedirect(route('pembina.ekstrakurikuler.nilai', [$futsal, 'semester' => 'genap']));

    expect($pend->fresh()->nilais()->where('semester', 'genap')->first()?->predikat)->toBe('B');
});
