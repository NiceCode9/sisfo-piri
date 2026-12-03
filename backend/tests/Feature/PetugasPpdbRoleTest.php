<?php

use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('role petugas ppdb membawa hanya permission ppdb', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);

    $names = Role::findByName('petugas-ppdb', 'web')
        ->permissions->pluck('name')->sort()->values()->all();

    expect($names)->toBe([
        'berkas-calon-siswas.edit', 'berkas-calon-siswas.view',
        'biaya-pendaftarans.create', 'biaya-pendaftarans.edit', 'biaya-pendaftarans.view',
        'brosurs.create', 'brosurs.edit', 'brosurs.view',
        'calon-siswas.create', 'calon-siswas.edit', 'calon-siswas.view',
        'dashboard.petugas-ppdb',
        'fasilitas.create', 'fasilitas.edit', 'fasilitas.view',
        'galeris.create', 'galeris.edit', 'galeris.view',
        'gelombangs.create', 'gelombangs.edit', 'gelombangs.view',
        'jalur-pendaftarans.create', 'jalur-pendaftarans.edit', 'jalur-pendaftarans.view',
        'kuota-pendaftarans.create', 'kuota-pendaftarans.edit', 'kuota-pendaftarans.view',
        'pembayaran-lainnyas.create', 'pembayaran-lainnyas.edit', 'pembayaran-lainnyas.view',
        'pembayarans.create', 'pembayarans.edit', 'pembayarans.view',
        'pengumumans.create', 'pengumumans.edit', 'pengumumans.view',
        'rencana-angsurans.create', 'rencana-angsurans.delete', 'rencana-angsurans.edit', 'rencana-angsurans.view',
        'tahun-ajarans.create', 'tahun-ajarans.edit', 'tahun-ajarans.view',
    ]);
});
