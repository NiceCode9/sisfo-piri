<?php

use App\Models\AbsensiEkskul;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\NilaiEkskul;
use App\Models\PendaftaranEkskul;
use App\Models\RiwayatKelas;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaliMurid;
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

if (! function_exists('buatSiswaPenontonEkskul')) {
    function buatSiswaPenontonEkskul(string $username, string $nama, string $nis): Siswa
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

if (! function_exists('buatPendaftaranPenonton')) {
    function buatPendaftaranPenonton(Ekstrakurikuler $ekskul, Siswa $siswa, string $status = PendaftaranEkskul::STATUS_DITERIMA, ?int $tahunId = null): PendaftaranEkskul
    {
        return PendaftaranEkskul::create([
            'ekstrakurikuler_id' => $ekskul->id,
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $tahunId ?? TahunAjaran::aktif()->firstOrFail()->id,
            'status' => $status,
        ]);
    }
}

test('siswa melihat absensi dan predikatnya sendiri saja', function () {
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $siswaA = buatSiswaPenontonEkskul('siswa-tonton-a', 'Siswa Penonton A', '9701');
    $siswaB = buatSiswaPenontonEkskul('siswa-tonton-b', 'Siswa Penonton B', '9702');
    $pendA = buatPendaftaranPenonton($pramuka, $siswaA);
    $pendB = buatPendaftaranPenonton($pramuka, $siswaB);
    AbsensiEkskul::create([
        'pendaftaran_ekskul_id' => $pendA->id,
        'tanggal' => '2026-12-10',
        'status' => 'hadir',
        'dicatat_oleh' => $siswaA->user_id,
    ]);
    NilaiEkskul::create(['pendaftaran_ekskul_id' => $pendA->id, 'semester' => 'ganjil', 'predikat' => 'A']);
    NilaiEkskul::create(['pendaftaran_ekskul_id' => $pendB->id, 'semester' => 'ganjil', 'predikat' => 'B']);

    $this->actingAs($siswaA->user)->get(route('siswa.ekstrakurikuler.saya'))
        ->assertOk()
        ->assertSee('Sangat Baik')
        ->assertSee('100%')
        ->assertDontSee('B · Baik');
});

test('orang tua hanya melihat anaknya dan predikatnya', function () {
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $anakA = buatSiswaPenontonEkskul('anak-tonton-a', 'Anak Penonton A', '9703');
    $anakB = buatSiswaPenontonEkskul('anak-tonton-b', 'Anak Penonton B', '9704');
    $pendA = buatPendaftaranPenonton($pramuka, $anakA);
    $pendB = buatPendaftaranPenonton($pramuka, $anakB);
    AbsensiEkskul::create([
        'pendaftaran_ekskul_id' => $pendA->id,
        'tanggal' => '2026-12-10',
        'status' => 'hadir',
    ]);
    NilaiEkskul::create(['pendaftaran_ekskul_id' => $pendA->id, 'semester' => 'ganjil', 'predikat' => 'A']);
    NilaiEkskul::create(['pendaftaran_ekskul_id' => $pendB->id, 'semester' => 'ganjil', 'predikat' => 'B']);

    $ortuA = User::factory()->create(['name' => 'Ortu A']);
    $ortuA->assignRole('orang-tua');
    $tautanA = WaliMurid::create(['user_id' => $ortuA->id, 'siswa_id' => $anakA->id, 'hubungan' => 'Ayah']);
    WaliMurid::create(['user_id' => $ortuA->id, 'siswa_id' => $anakB->id, 'hubungan' => 'Ayah']);

    $this->actingAs($ortuA)->get(route('ortu.anak.ekstrakurikuler', $tautanA))
        ->assertOk()
        ->assertSee('Anak Penonton A')
        ->assertSee('Sangat Baik')
        ->assertSee('100%')
        ->assertDontSee('B · Baik');

    $ortuLain = User::factory()->create(['name' => 'Ortu Lain']);
    $ortuLain->assignRole('orang-tua');
    $this->actingAs($ortuLain)->get(route('ortu.anak.ekstrakurikuler', $tautanA))
        ->assertForbidden();
});

test('mantan wali melihat tahun rombel yang pernah diwalinya, bukan tahun sesudahnya', function () {
    $kelas = Kelas::where('nama_kelas', '7A')->firstOrFail();
    $tahunLalu = TahunAjaran::factory()->create(['status_aktif' => false]);
    $userRani = User::factory()->create(['name' => 'Guru Rani']);
    $userRani->assignRole('guru');
    $guruRani = Guru::factory()->create([
        'user_id' => $userRani->id, 'nama' => 'Guru Rani', 'nip' => '9901', 'is_aktif' => true,
    ]);
    $userBaru = User::factory()->create(['name' => 'Guru Baru']);
    $userBaru->assignRole('guru');
    $guruBaru = Guru::factory()->create([
        'user_id' => $userBaru->id, 'nama' => 'Guru Baru', 'nip' => '9902', 'is_aktif' => true,
    ]);

    Rombel::create([
        'kelas_id' => $kelas->id,
        'tahun_ajaran_id' => $tahunLalu->id,
        'wali_guru_id' => $guruRani->id,
    ]);
    $rombelAktif = Rombel::where('kelas_id', $kelas->id)
        ->where('tahun_ajaran_id', TahunAjaran::aktif()->firstOrFail()->id)
        ->firstOrFail();
    $rombelAktif->update(['wali_guru_id' => $guruBaru->id]);

    $siswa = buatSiswaPenontonEkskul('siswa-mantan-wali', 'Siswa Mantan Wali', '9705');
    RiwayatKelas::create([
        'siswa_id' => $siswa->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran_id' => $tahunLalu->id,
        'status' => 'pindah',
    ]);
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $futsal = Ekstrakurikuler::where('kode', 'FUTSAL')->firstOrFail();
    $pendLalu = buatPendaftaranPenonton($pramuka, $siswa, tahunId: $tahunLalu->id);
    buatPendaftaranPenonton($futsal, $siswa);
    NilaiEkskul::create(['pendaftaran_ekskul_id' => $pendLalu->id, 'semester' => 'ganjil', 'predikat' => 'A']);

    $this->actingAs($userRani)->get(route('guru.ekstrakurikuler.wali.siswa', $siswa))
        ->assertOk()
        ->assertSee('Pramuka')
        ->assertSee('Sangat Baik')
        ->assertDontSee('Futsal');
});

test('wali tetangga tidak melihat siswa di luar perwaliannya', function () {
    $siswa = buatSiswaPenontonEkskul('siswa-wali-tetangga', 'Siswa Tetangga', '9706');
    $guruD = Guru::where('nama', 'Guru D')->firstOrFail();

    $this->actingAs($guruD->user)->get(route('guru.ekstrakurikuler.wali.siswa', $siswa))
        ->assertForbidden();
});
