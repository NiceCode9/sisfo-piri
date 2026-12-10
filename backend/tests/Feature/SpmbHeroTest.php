<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('tombol utama hero mengarah ke formulir, bukan ke bagian alur', function () {
    $this->get(route('spmb.home'))
        ->assertOk()
        ->assertSee(route('spmb.pendaftaran').'#form-pendaftaran', false)
        ->assertSee('Lihat persyaratan');
});
