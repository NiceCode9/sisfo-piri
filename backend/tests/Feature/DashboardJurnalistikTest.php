<?php

/**
 * Dashboard jurnalistik.
 *
 * Angka analitik harus berasal dari baris nyata, bukan placeholder. Durasi
 * baca sengaja diuji di atas satu jam karena `gmdate('i:s')` membungkus menit.
 */

use App\Models\Berita;
use App\Models\BeritaView;
use App\Models\Komentar;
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
});

/**
 * Ambil angka dari kartu analitik, bukan dari seluruh halaman yang penuh angka.
 */
function angkaAnalitik(string $html, string $label): string
{
    preg_match('/'.preg_quote($label, '/').'<\/div>\s*<div class="h4 mb-0">(.*?)<\/div>/s', $html, $cocok);

    return trim($cocok[1] ?? '');
}

test('analitik pengunjung dihitung dari baris nyata', function () {
    $berita = Berita::factory()->published()->create();

    foreach (['a', 'a', 'b'] as $ip) {
        BeritaView::create([
            'berita_id' => $berita->id,
            'ip_hash' => $ip,
            'duration_seconds' => 3700,
            'created_at' => now(),
        ]);
    }

    $user = User::factory()->create();
    $user->assignRole('jurnalistik');

    $html = $this->actingAs($user)
        ->get(route('jurnalistik.dashboard'))
        ->assertOk()
        ->getContent();

    expect(angkaAnalitik($html, 'Total Views'))->toBe('3')
        ->and(angkaAnalitik($html, 'Unique Visitor'))->toBe('2')
        ->and(angkaAnalitik($html, 'Rata-rata Durasi Baca'))->toBe('61:40')
        ->and(angkaAnalitik($html, 'Views 7 Hari'))->toBe('3');
});

test('jumlah berita per status dan komentar pending cocok dengan database', function () {
    Berita::factory()->draft()->create();
    $beritaTerbit = Berita::factory()->published()->create();
    Berita::factory()->scheduled()->create();

    // Berita dibuat eksplisit: factory Komentar akan membuat berita draft
    // sendiri kalau berita_id tidak disebut, dan itu mengubah hitungan draft.
    Komentar::factory()->create(['berita_id' => $beritaTerbit->id, 'status' => 'pending']);
    Komentar::factory()->create(['berita_id' => $beritaTerbit->id, 'status' => 'approved']);

    $user = User::factory()->create();
    $user->assignRole('jurnalistik');

    $html = $this->actingAs($user)
        ->get(route('jurnalistik.dashboard'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('1 draft')
        ->and($html)->toContain('1 terbit')
        ->and($html)->toContain('Perlu moderasi');
});
