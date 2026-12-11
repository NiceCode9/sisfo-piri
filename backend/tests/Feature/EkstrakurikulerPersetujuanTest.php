<?php

use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\PendaftaranEkskul;
use App\Models\RiwayatKelas;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\EkstrakurikulerScope;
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

if (! function_exists('buatSiswaPersetujuanEkskul')) {
    function buatSiswaPersetujuanEkskul(string $username, string $nama, string $nis): Siswa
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

if (! function_exists('buatPendaftaranPersetujuan')) {
    function buatPendaftaranPersetujuan(Ekstrakurikuler $ekskul, Siswa $siswa, string $status = PendaftaranEkskul::STATUS_MENUNGGU, ?int $tahunId = null): PendaftaranEkskul
    {
        return PendaftaranEkskul::create([
            'ekstrakurikuler_id' => $ekskul->id,
            'siswa_id' => $siswa->id,
            'tahun_ajaran_id' => $tahunId ?? TahunAjaran::aktif()->firstOrFail()->id,
            'status' => $status,
        ]);
    }
}

test('pembina hanya menyetujui anggota ekskulnya sendiri', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $guruD = Guru::where('nama', 'Guru D')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $paskibra = Ekstrakurikuler::where('kode', 'PASKIBRA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $paskibra->update(['pembina_guru_id' => $guruD->id]);
    $pendOwn = buatPendaftaranPersetujuan($pramuka, buatSiswaPersetujuanEkskul('siswa-setuju-a', 'Siswa A', '9401'));
    $pendOther = buatPendaftaranPersetujuan($paskibra, buatSiswaPersetujuanEkskul('siswa-setuju-b', 'Siswa B', '9402'));

    $this->actingAs($guruA->user)
        ->patch(route('guru.ekstrakurikuler.anggota.status', [$pramuka, $pendOwn]), ['status' => 'diterima'])
        ->assertRedirect(route('guru.ekstrakurikuler.anggota', $pramuka));
    expect($pendOwn->fresh()->status)->toBe(PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($guruA->user)
        ->patch(route('guru.ekstrakurikuler.anggota.status', [$paskibra, $pendOther]), ['status' => 'diterima'])
        ->assertForbidden();
    expect($pendOther->fresh()->status)->toBe(PendaftaranEkskul::STATUS_MENUNGGU);
});

test('guru tanpa tautan pembina mendapat daftar kosong dan 403 pada detail', function () {
    $guruD = Guru::where('nama', 'Guru D')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => Guru::where('nama', 'Guru A')->firstOrFail()->id]);

    $this->actingAs($guruD->user)->get(route('guru.ekstrakurikuler.index'))
        ->assertOk()
        ->assertDontSee('Pramuka');

    $this->actingAs($guruD->user)->get(route('guru.ekstrakurikuler.anggota', $pramuka))
        ->assertForbidden();
});

test('pelatih luar menyetujui anggota dari area pembina dan ditolak di luar ekskulnya', function () {
    $pelatih = User::factory()->create(['name' => 'Coach Futsal']);
    $pelatih->assignRole('pembina');
    $pelatihLain = User::factory()->create(['name' => 'Coach PMR']);
    $pelatihLain->assignRole('pembina');
    $futsal = Ekstrakurikuler::where('kode', 'FUTSAL')->firstOrFail();
    $pmr = Ekstrakurikuler::where('kode', 'PMR')->firstOrFail();
    $futsal->update(['pembina_user_id' => $pelatih->id]);
    $pmr->update(['pembina_user_id' => $pelatihLain->id]);
    $pendOwn = buatPendaftaranPersetujuan($futsal, buatSiswaPersetujuanEkskul('siswa-luar-a', 'Siswa Luar A', '9403'));
    $pendOther = buatPendaftaranPersetujuan($pmr, buatSiswaPersetujuanEkskul('siswa-luar-b', 'Siswa Luar B', '9404'));

    $this->actingAs($pelatih)
        ->patch(route('pembina.ekstrakurikuler.anggota.status', [$futsal, $pendOwn]), ['status' => 'diterima'])
        ->assertRedirect(route('pembina.ekstrakurikuler.anggota', $futsal));
    expect($pendOwn->fresh()->status)->toBe(PendaftaranEkskul::STATUS_DITERIMA);

    $this->actingAs($pelatih)
        ->patch(route('pembina.ekstrakurikuler.anggota.status', [$pmr, $pendOther]), ['status' => 'diterima'])
        ->assertForbidden();
    expect($pendOther->fresh()->status)->toBe(PendaftaranEkskul::STATUS_MENUNGGU);
});

test('pelatih luar yang rolenya dicabut kehilangan akses walau tautan masih ada', function () {
    $pelatih = User::factory()->create(['name' => 'Coach Dicabut']);
    $pelatih->assignRole('pembina');
    $futsal = Ekstrakurikuler::where('kode', 'FUTSAL')->firstOrFail();
    $futsal->update(['pembina_user_id' => $pelatih->id]);

    expect(EkstrakurikulerScope::untukPembina($pelatih)->count())->toBe(1);

    $pelatih->removeRole('pembina');

    expect(EkstrakurikulerScope::untukPembina($pelatih)->count())->toBe(0);
    $this->actingAs($pelatih)->get(route('pembina.ekstrakurikuler.index'))->assertForbidden();
});

test('login pelatih luar diarahkan ke dashboard pembina', function () {
    $pelatih = User::factory()->create(['name' => 'Coach Login']);
    $pelatih->assignRole('pembina');

    $this->actingAs($pelatih)->get('/admin')
        ->assertRedirect(route('pembina.dashboard'));
});

test('admin berpermission kelola menyetujui ekskul tanpa pembina tertaut', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $pmr = Ekstrakurikuler::where('kode', 'PMR')->firstOrFail();
    $pend = buatPendaftaranPersetujuan($pmr, buatSiswaPersetujuanEkskul('siswa-admin-setuju', 'Siswa Admin', '9405'));

    $this->actingAs($admin)
        ->patch(route('admin.ekstrakurikulers.anggota.status', [$pmr, $pend]), ['status' => 'diterima'])
        ->assertRedirect(route('admin.ekstrakurikulers.anggota.index', $pmr));

    expect($pend->fresh()->status)->toBe(PendaftaranEkskul::STATUS_DITERIMA);
});

test('antrean hanya memuat tahun ajaran aktif', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $tahunLalu = TahunAjaran::factory()->create(['status_aktif' => false]);
    $pendLalu = buatPendaftaranPersetujuan(
        $pramuka,
        buatSiswaPersetujuanEkskul('siswa-tahun-lalu', 'Siswa Tahun Lalu', '9406'),
        tahunId: $tahunLalu->id,
    );
    buatPendaftaranPersetujuan($pramuka, buatSiswaPersetujuanEkskul('siswa-tahun-aktif', 'Siswa Tahun Aktif', '9407'));

    $this->actingAs($guruA->user)->get(route('guru.ekstrakurikuler.anggota', $pramuka))
        ->assertOk()
        ->assertSee('Siswa Tahun Aktif')
        ->assertDontSee('Siswa Tahun Lalu');

    $this->actingAs($guruA->user)
        ->patch(route('guru.ekstrakurikuler.anggota.status', [$pramuka, $pendLalu]), ['status' => 'diterima'])
        ->assertNotFound();
    expect($pendLalu->fresh()->status)->toBe(PendaftaranEkskul::STATUS_MENUNGGU);
});

test('area pembina tidak menampilkan sidebar', function () {
    $pelatih = User::factory()->create(['name' => 'Coach Tanpa Sidebar']);
    $pelatih->assignRole('pembina');
    $futsal = Ekstrakurikuler::where('kode', 'FUTSAL')->firstOrFail();
    $futsal->update(['pembina_user_id' => $pelatih->id]);

    $this->actingAs($pelatih)->get(route('pembina.ekstrakurikuler.index'))
        ->assertOk()
        ->assertSee('Futsal')
        ->assertDontSee('id="sidebar"', false)
        ->assertDontSee('id="mobileSidebar"', false)
        ->assertSee('main-content-tanpa-sidebar', false)
        ->assertSee('style="margin-left: 0;"', false)
        ->assertSee('assets/style.css?v=', false);

    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $this->actingAs($guruA->user)->get(route('guru.ekstrakurikuler.index'))
        ->assertOk()
        ->assertSee('id="sidebar"', false);
});

test('tombol aksi di header halaman anggota berwarna', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);

    $this->actingAs($guruA->user)->get(route('guru.ekstrakurikuler.anggota', $pramuka))
        ->assertOk()
        ->assertSee('btn-primary btn-sm">Absensi', false)
        ->assertSee('btn-primary btn-sm">Nilai', false)
        ->assertSee('btn-primary btn-sm">Kembali', false);
});

test('transisi status tidak valid ditolak', function () {
    $guruA = Guru::where('nama', 'Guru A')->firstOrFail();
    $pramuka = Ekstrakurikuler::where('kode', 'PRAMUKA')->firstOrFail();
    $pramuka->update(['pembina_guru_id' => $guruA->id]);
    $pend = buatPendaftaranPersetujuan(
        $pramuka,
        buatSiswaPersetujuanEkskul('siswa-transisi', 'Siswa Transisi', '9408'),
        status: PendaftaranEkskul::STATUS_DITERIMA,
    );

    $this->actingAs($guruA->user)
        ->from(route('guru.ekstrakurikuler.anggota', $pramuka))
        ->patch(route('guru.ekstrakurikuler.anggota.status', [$pramuka, $pend]), ['status' => 'menunggu'])
        ->assertRedirect(route('guru.ekstrakurikuler.anggota', $pramuka))
        ->assertSessionHas('error');

    expect($pend->fresh()->status)->toBe(PendaftaranEkskul::STATUS_DITERIMA);
});
