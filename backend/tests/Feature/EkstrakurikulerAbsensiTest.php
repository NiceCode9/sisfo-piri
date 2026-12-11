<?php

use App\Models\AbsensiEkskul;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\PendaftaranEkskul;
use App\Models\RiwayatKelas;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\PencatatanAbsensiEkskul;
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

if (! function_exists('buatSiswaAbsensiEkskul')) {
    function buatSiswaAbsensiEkskul(string $username, string $nama, string $nis): Siswa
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

if (! function_exists('buatPendaftaranAbsensi')) {
    function buatPendaftaranAbsensi(Ekstrakurikuler $ekskul, Siswa $siswa, string $status): PendaftaranEkskul
    {
        return PendaftaranEkskul::create([
            'ekstrakurikuler_id' => $ekskul->id,
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => TahunAjaran::aktif()->firstOrFail()->id,
            'status' => $status,
        ]);
    }
}

test('pembina mencatat absensi anggota diterima pada satu tanggal', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $pends = [];
    foreach (['hadir', 'sakit', 'izin', 'alpa'] as $i => $status) {
        $pends[$status] = buatPendaftaranAbsensi(
            $pramuka,
            buatSiswaAbsensiEkskul('siswa-absen-'.$status, 'Siswa '.ucfirst($status), '950'.$i),
            PendaftaranEkskul::STATUS_DITERIMA,
        );
    }
    $rows = collect($pends)->mapWithKeys(fn (PendaftaranEkskul $p, string $status) => [
        $p->id => ['status' => $status, 'keterangan' => ''],
    ])->all();

    $this->actingAs($guruA->user)
        ->post(route('guru.ekstrakurikuler.absensi', $pramuka), [
            'tanggal' => '2026-12-10',
            'rows' => $rows,
        ])
        ->assertRedirect(route('guru.ekstrakurikuler.absensi', [$pramuka, 'tanggal' => '2026-12-10']));

    expect(AbsensiEkskul::count())->toBe(4);

    $rekap = PencatatanAbsensiEkskul::rekap($pends['hadir']);
    expect($rekap)->toMatchArray([
        'hadir' => 1, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'tercatat' => 1, 'persen_hadir' => 100,
    ]);
});

test('submit ulang tanggal yang sama memperbarui baris yang sama', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $pend = buatPendaftaranAbsensi($pramuka, buatSiswaAbsensiEkskul('siswa-absen-ulang', 'Siswa Ulang', '9510'), PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.absensi', $pramuka), [
        'tanggal' => '2026-12-10',
        'rows' => [$pend->id => ['status' => 'hadir', 'keterangan' => '']],
    ]);

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->post(route('admin.ekstrakurikulers.absensi', $pramuka), [
        'tanggal' => '2026-12-10',
        'rows' => [$pend->id => ['status' => 'sakit', 'keterangan' => 'Demam']],
    ]);

    expect(AbsensiEkskul::count())->toBe(1)
        ->and($pend->fresh()->absensis->first()->status)->toBe('sakit')
        ->and($pend->fresh()->absensis->first()->dicatat_oleh)->toBe($admin->id);
});

test('roster hanya memuat anggota diterima dan rekap historis tetap memuat yang keluar', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    buatPendaftaranAbsensi($pramuka, buatSiswaAbsensiEkskul('siswa-absen-diterima', 'Anggota Diterima', '9511'), PendaftaranEkskul::STATUS_DITERIMA);
    buatPendaftaranAbsensi($pramuka, buatSiswaAbsensiEkskul('siswa-absen-menunggu', 'Anggota Menunggu', '9512'), PendaftaranEkskul::STATUS_MENUNGGU);
    buatPendaftaranAbsensi($pramuka, buatSiswaAbsensiEkskul('siswa-absen-ditolak', 'Anggota Ditolak', '9513'), PendaftaranEkskul::STATUS_DITOLAK);
    $keluar = buatPendaftaranAbsensi($pramuka, buatSiswaAbsensiEkskul('siswa-absen-keluar', 'Siswa Sudah Keluar', '9514'), PendaftaranEkskul::STATUS_KELUAR);
    AbsensiEkskul::create([
        'pendaftaran_ekskul_id' => $keluar->id,
        'tanggal' => '2026-12-09',
        'status' => 'hadir',
        'dicatat_oleh' => $guruA->user_id,
    ]);

    $this->actingAs($guruA->user)->get(route('guru.ekstrakurikuler.absensi', $pramuka))
        ->assertOk()
        ->assertSee('Anggota Diterima')
        ->assertDontSee('Anggota Menunggu')
        ->assertDontSee('Anggota Ditolak')
        ->assertDontSee('Siswa Sudah Keluar');

    $this->actingAs($guruA->user)->get(route('guru.ekstrakurikuler.absensi.rekap', $pramuka))
        ->assertOk()
        ->assertSee('Siswa Sudah Keluar')
        ->assertSee('100%');
});

test('tanggal masa depan dan status tidak dikenal ditolak', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $pend = buatPendaftaranAbsensi($pramuka, buatSiswaAbsensiEkskul('siswa-absen-invalid', 'Siswa Invalid', '9515'), PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.absensi', $pramuka), [
        'tanggal' => now()->addDay()->toDateString(),
        'rows' => [$pend->id => ['status' => 'hadir', 'keterangan' => '']],
    ])->assertSessionHasErrors('tanggal');

    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.absensi', $pramuka), [
        'tanggal' => '2026-12-10',
        'rows' => [$pend->id => ['status' => 'bolos', 'keterangan' => '']],
    ])->assertSessionHasErrors('rows.'.$pend->id.'.status');

    expect(AbsensiEkskul::count())->toBe(0);
});

test('pelatih luar mencatat absensi ekskulnya sendiri dari area pembina', function () {
    $pelatih = User::factory()->create(['name' => 'Coach Futsal']);
    $pelatih->assignRole('pembina');
    $pelatihLain = User::factory()->create(['name' => 'Coach PMR']);
    $pelatihLain->assignRole('pembina');
    $futsal = Ekstrakurikuler::where('kode', 'FUTSAL')->firstOrFail();
    $pmr = Ekstrakurikuler::where('kode', 'PMR')->firstOrFail();
    $futsal->update(['pembina_user_id' => $pelatih->id]);
    $pmr->update(['pembina_user_id' => $pelatihLain->id]);
    $pend = buatPendaftaranAbsensi($futsal, buatSiswaAbsensiEkskul('siswa-absen-luar', 'Siswa Luar', '9516'), PendaftaranEkskul::STATUS_DITERIMA);
    $pendLain = buatPendaftaranAbsensi($pmr, buatSiswaAbsensiEkskul('siswa-absen-luar2', 'Siswa Luar Dua', '9517'), PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($pelatih)->post(route('pembina.ekstrakurikuler.absensi', $futsal), [
        'tanggal' => '2026-12-10',
        'rows' => [$pend->id => ['status' => 'hadir', 'keterangan' => '']],
    ])->assertRedirect(route('pembina.ekstrakurikuler.absensi', [$futsal, 'tanggal' => '2026-12-10']));

    $this->actingAs($pelatih)->post(route('pembina.ekstrakurikuler.absensi', $pmr), [
        'tanggal' => '2026-12-10',
        'rows' => [$pendLain->id => ['status' => 'hadir', 'keterangan' => '']],
    ])->assertForbidden();

    expect(AbsensiEkskul::count())->toBe(1);
});

test('submit absensi dengan semua baris di luar roster memberi error bukan sukses', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $futsal = Ekstrakurikuler::where('kode', 'FUTSAL')->firstOrFail();
    $pendLain = buatPendaftaranAbsensi($futsal, buatSiswaAbsensiEkskul('siswa-absen-luar-roster', 'Siswa Luar Roster', '9519'), PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.absensi', $pramuka), [
        'tanggal' => '2026-12-10',
        'rows' => [$pendLain->id => ['status' => 'hadir', 'keterangan' => '']],
    ])->assertSessionHas('error');

    expect(AbsensiEkskul::count())->toBe(0);
});

test('admin mencatat untuk ekskul tanpa pembina tertaut dan pembina lain ditolak', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pmr = Ekstrakurikuler::where('kode', 'PMR')->firstOrFail();
    $pend = buatPendaftaranAbsensi($pmr, buatSiswaAbsensiEkskul('siswa-absen-admin', 'Siswa Admin', '9518'), PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($admin)->post(route('admin.ekstrakurikulers.absensi', $pmr), [
        'tanggal' => '2026-12-10',
        'rows' => [$pend->id => ['status' => 'izin', 'keterangan' => 'Lomba']],
    ])->assertRedirect(route('admin.ekstrakurikulers.absensi', [$pmr, 'tanggal' => '2026-12-10']));

    $this->actingAs($guruA->user)->post(route('guru.ekstrakurikuler.absensi', $pmr), [
        'tanggal' => '2026-12-10',
        'rows' => [$pend->id => ['status' => 'hadir', 'keterangan' => '']],
    ])->assertForbidden();

    expect($pend->fresh()->absensis->first()->status)->toBe('izin');
});
