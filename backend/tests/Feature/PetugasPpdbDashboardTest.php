<?php

use App\Models\User;
use App\Support\RuteBeranda;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(MenuSeeder::class);
});

test('petugas ppdb bisa membuka dashboardnya sendiri', function () {
    $user = User::factory()->create();
    $user->assignRole('petugas-ppdb');

    $this->actingAs($user)->get(route('petugas-ppdb.dashboard'))
        ->assertOk()->assertSee('Dashboard PPDB');
});

test('role lain ditolak membuka dashboard petugas', function () {
    foreach (['siswa', 'orang-tua', 'guru', 'jurnalistik'] as $role) {
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)->get(route('petugas-ppdb.dashboard'))->assertForbidden();
    }

    $this->actingAs(User::factory()->create())
        ->get(route('petugas-ppdb.dashboard'))->assertForbidden();
});

test('rute beranda memilih dashboard petugas kecuali untuk admin', function () {
    $petugas = User::factory()->create();
    $petugas->assignRole('petugas-ppdb');
    expect(RuteBeranda::untuk($petugas))->toBe('petugas-ppdb.dashboard');

    $admin = User::factory()->create();
    $admin->assignRole(['admin', 'petugas-ppdb']);
    expect(RuteBeranda::untuk($admin))->toBe('admin.dashboard');
});

test('petugas di admin root diarahkan ke dashboard sendiri dan user tanpa role tetap ditolak', function () {
    $petugas = User::factory()->create();
    $petugas->assignRole('petugas-ppdb');
    $this->actingAs($petugas)->get('/admin')
        ->assertRedirect(route('petugas-ppdb.dashboard'));

    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

test('sidebar petugas hanya memuat menu ppdb', function () {
    $user = User::factory()->create();
    $user->assignRole('petugas-ppdb');

    $html = $this->actingAs($user)->get(route('petugas-ppdb.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Dashboard PPDB')
        ->toContain('Calon Siswa')
        ->not->toContain('sidebar-label">Absensi')
        ->not->toContain('sidebar-label">E-Learning')
        ->not->toContain('sidebar-label">CBT')
        ->not->toContain('Pengguna &amp; Role')
        ->not->toContain('href="'.route('admin.absensis.index').'"');

    $jurnalistik = User::factory()->create();
    $jurnalistik->assignRole('jurnalistik');
    $htmlJurnalistik = $this->actingAs($jurnalistik)
        ->get(route('jurnalistik.dashboard'))->assertOk()->getContent();
    expect($htmlJurnalistik)->not->toContain('Calon Siswa');
});
