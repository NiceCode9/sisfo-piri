<?php

namespace App\Http\Controllers\PetugasPpdb;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('petugas-ppdb.dashboard', [
            'tahunAjarans' => TahunAjaran::orderByDesc('tanggal_mulai')->get(),
            'tahunAjaranId' => TahunAjaran::aktif()->first()?->id,
            'pendaftar' => [],
            'pembayaran' => [],
        ]);
    }
}
