<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEkstrakurikulerRequest;
use App\Http\Requests\Admin\UpdateEkstrakurikulerRequest;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class EkstrakurikulerController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:ekstrakurikulers.view', only: ['index']),
            new Middleware('permission:ekstrakurikulers.create', only: ['create', 'store']),
            new Middleware('permission:ekstrakurikulers.edit', only: ['edit', 'update']),
            new Middleware('permission:ekstrakurikulers.delete', only: ['destroy']),
        ];
    }

    public function index(): View
    {
        $ekstrakurikulers = Ekstrakurikuler::query()
            ->when(request('search'), fn ($q, $s) => $q->where(
                fn ($qq) => $qq->where('kode', 'like', "%{$s}%")
                    ->orWhere('nama', 'like', "%{$s}%")
                    ->orWhere('pembina', 'like', "%{$s}%")
            ))
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        return view('admin.ekstrakurikulers.index', compact('ekstrakurikulers'));
    }

    public function create(): View
    {
        $gurus = Guru::aktif()->orderBy('nama')->get(['id', 'nama', 'is_aktif']);
        $pembinaUsers = $this->pembinaUsers();

        return view('admin.ekstrakurikulers.create', compact('gurus', 'pembinaUsers'));
    }

    public function store(StoreEkstrakurikulerRequest $request): RedirectResponse
    {
        $ekstrakurikuler = Ekstrakurikuler::create($request->safe()->except(['pembina_pilih', 'pembina_manual']));

        return redirect()
            ->route('admin.ekstrakurikulers.index')
            ->with('success', "Ekstrakurikuler {$ekstrakurikuler->nama} berhasil ditambahkan.");
    }

    public function edit(Ekstrakurikuler $ekstrakurikuler): View
    {
        $gurus = Guru::aktif()->orderBy('nama')->get(['id', 'nama', 'is_aktif']);

        if ($ekstrakurikuler->pembinaGuru !== null && ! $gurus->contains('id', $ekstrakurikuler->pembina_guru_id)) {
            $gurus->push($ekstrakurikuler->pembinaGuru);
        }

        $pembinaUsers = $this->pembinaUsers();

        if ($ekstrakurikuler->pembinaUser !== null && ! $pembinaUsers->contains('id', $ekstrakurikuler->pembina_user_id)) {
            $pembinaUsers->push($ekstrakurikuler->pembinaUser);
        }

        return view('admin.ekstrakurikulers.edit', compact('ekstrakurikuler', 'gurus', 'pembinaUsers'));
    }

    public function update(UpdateEkstrakurikulerRequest $request, Ekstrakurikuler $ekstrakurikuler): RedirectResponse
    {
        $ekstrakurikuler->update($request->safe()->except(['pembina_pilih', 'pembina_manual']));

        return redirect()
            ->route('admin.ekstrakurikulers.index')
            ->with('success', "Ekstrakurikuler {$ekstrakurikuler->nama} diperbarui.");
    }

    public function destroy(Ekstrakurikuler $ekstrakurikuler): RedirectResponse
    {
        if ($ekstrakurikuler->pendaftarans()->exists()) {
            return back()->with('error', "Ekstrakurikuler {$ekstrakurikuler->nama} masih memiliki anggota dan tidak dapat dihapus. Nonaktifkan saja.");
        }

        $ekstrakurikuler->delete();

        return redirect()
            ->route('admin.ekstrakurikulers.index')
            ->with('success', "Ekstrakurikuler {$ekstrakurikuler->nama} dihapus.");
    }

    /**
     * Akun pelatih luar yang dapat dipilih sebagai pembina: berrole
     * `pembina` dan tidak punya record guru.
     */
    private function pembinaUsers()
    {
        return User::role('pembina')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->reject(fn (User $user) => Guru::where('user_id', $user->id)->exists())
            ->values();
    }
}
