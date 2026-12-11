{{-- Pilihan pembina: guru tertaut atau akun pelatih luar yang sudah ada. --}}
@php
    $guruIdSaatIni = $ekstrakurikuler->pembina_guru_id ?? null;
    $userIdSaatIni = $ekstrakurikuler->pembina_user_id ?? null;
    $pilihAwal = old('pembina_pilih', $guruIdSaatIni ? 'guru:'.$guruIdSaatIni : ($userIdSaatIni ? 'user:'.$userIdSaatIni : ''));
@endphp

<div class="row g-3 mb-3">
    <div class="col-12 col-sm-3">
        <div class="form-floating">
            <input type="text" name="kode" value="{{ old('kode', $ekstrakurikuler->kode ?? '') }}" class="form-control @error('kode') is-invalid @enderror" id="kode" placeholder="PRAMUKA" required />
            <label for="kode">Kode <span class="text-danger">*</span></label>
            @error('kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="col-12 col-sm-9">
        <div class="form-floating">
            <input type="text" name="nama" value="{{ old('nama', $ekstrakurikuler->nama ?? '') }}" class="form-control @error('nama') is-invalid @enderror" id="nama" placeholder="Pramuka" required />
            <label for="nama">Nama Ekstrakurikuler <span class="text-danger">*</span></label>
            @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6">
        <div class="form-floating">
            <select name="pembina_pilih" id="pembina_pilih" class="form-select @error('pembina_guru_id') is-invalid @enderror @error('pembina_user_id') is-invalid @enderror">
                <option value="">— Tanpa Pembina —</option>
                @foreach ($gurus as $g)
                    <option value="guru:{{ $g->id }}" @selected($pilihAwal === 'guru:'.$g->id)>{{ $g->nama }}{{ ($g->is_aktif ?? true) ? '' : ' (nonaktif)' }}</option>
                @endforeach
                @foreach ($pembinaUsers ?? [] as $u)
                    <option value="user:{{ $u->id }}" @selected($pilihAwal === 'user:'.$u->id)>{{ $u->name }} (Pelatih Luar){{ $u->hasRole('pembina') ? '' : ' (role dicabut)' }}</option>
                @endforeach
            </select>
            <label for="pembina_pilih">Pembina</label>
            @error('pembina_guru_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @error('pembina_user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-sm-8">
        <div class="form-floating">
            <input type="text" name="jadwal" value="{{ old('jadwal', $ekstrakurikuler->jadwal ?? '') }}" class="form-control @error('jadwal') is-invalid @enderror" id="jadwal" placeholder="Sabtu 08:00-10:00" />
            <label for="jadwal">Jadwal</label>
            @error('jadwal')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="form-check mt-4">
            <input type="hidden" name="is_aktif" value="0" />
            <input type="checkbox" name="is_aktif" value="1" id="is_aktif" class="form-check-input" @checked(old('is_aktif', ($ekstrakurikuler->is_aktif ?? true) ? '1' : '0')==='1') />
            <label class="form-check-label" for="is_aktif">Aktif</label>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12">
        <div class="form-floating">
            <textarea name="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" id="deskripsi" placeholder="Deskripsi" style="height:90px;">{{ old('deskripsi', $ekstrakurikuler->deskripsi ?? '') }}</textarea>
            <label for="deskripsi">Deskripsi</label>
            @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

