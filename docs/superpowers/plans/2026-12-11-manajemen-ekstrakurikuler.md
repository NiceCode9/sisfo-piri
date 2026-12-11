# Manajemen Ekstrakurikuler Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Siswa dapat mendaftar ekstrakurikuler dari akunnya dengan persetujuan pembina/admin, pembina mencatat absensi per tanggal dan predikat A-D per semester, dan catatan itu dapat dilihat siswa, orang tua, dan wali kelas sesuai cakupannya.

**Architecture:** Model dan tabel baru khusus ekstrakurikuler (`pendaftaran_ekskuls`, `absensi_ekskuls`, `nilai_ekskuls`) yang terpisah dari absensi kelas, dengan pendaftaran sebagai konteks unik. Guru pembina tertaut lewat `pembina_guru_id` di area guru, pelatih luar tertaut lewat `pembina_user_id` dengan role baru `pembina` di area `/pembina`; kedua area memakai controller, service, request, dan partial yang sama. Satu helper cakupan `EkstrakurikulerScope` dan satu service pencatatan per domain dipakai bersama semua area agar aturannya tidak terduplikasi.

**Tech Stack:** Laravel 13/PHP 8.3, Blade, Spatie Permission, Pest 4, SQLite in-memory untuk test.

**Spec:** `docs/superpowers/specs/2026-12-11-manajemen-ekstrakurikuler-design.md`

## Global Constraints

- Role baru `pembina` hanya untuk pelatih luar. Pembina guru tetap memakai area `guru` tanpa role baru, dibatasi tautan `pembina_guru_id`; pelatih luar login di area `/pembina`, dibatasi role `pembina` dan tautan `pembina_user_id`. Admin berpermission kelola boleh mengelola semua ekskul termasuk yang berpembina untuk pengawasan dan koreksi, dan menjadi pengganti terutama bila kedua tautan kosong.
- Jangan mengubah tabel absensi kelas (`absensis`), `PencatatanAbsensi`, scan kartu, atau `RiwayatSiswa`. Jangan memakai `App\Support\StatusPendaftaran` untuk fitur ini; itu khusus pendaftaran SPMB.
- Predikat tersimpan sebagai kode, label satu sumber di `NilaiEkskul::PREDIKAT`: A Sangat Baik, B Baik, C Kurang, D Sangat Kurang. Semester hanya `ganjil` dan `genap`.
- Status pendaftaran hanya `menunggu`, `diterima`, `ditolak`, `keluar`. Status absensi ekskul hanya `hadir`, `sakit`, `izin`, `alpa`, tanpa terlambat dan tanpa jam datang.
- Satu aturan satu implementasi: cakupan pembina dan wali hanya lewat `App\Support\EkstrakurikulerScope`, transisi status hanya lewat `PendaftaranEkskul::transisiKe()`, pencatatan hanya lewat service di Task 5 dan 6. Cakupan kosong berarti nol hasil, tidak pernah semua data.
- Resolusi rombel siswa memakai helper yang ada (`Rombel::untukSiswa()` untuk daftar, `Rombel::aktifUntukSiswa()` untuk satu rombel operasional). `is_aktif` siswa dicek ulang pada aksi tulis siswa, bukan hanya di halaman daftar.
- Form dengan field yang sama di admin dan guru memakai satu partial yang sama. Input yang disembunyikan dari tugas pengguna harus `disabled`, bukan hanya disembunyikan dengan CSS.
- Teks UI berbahasa Indonesia. Setelah edit PHP jalankan `vendor/bin/pint --dirty --format agent` dari `backend/`.
- Test dijalankan langsung dengan `php artisan test --compact <file>` dari `backend/`. Jangan jalankan test penuh berulang kali; suite penuh dikenal OOM 128M pada proses anak Pest.

## Review Focus

- Pembina luar: user berrole `pembina` hanya mengelola ekskul dengan `pembina_user_id` miliknya di area `/pembina`, tidak muncul di area guru, dan aksesnya tertutup begitu rolenya dicabut walau tautan masih ada. Diuji di Task 4 dan 5.
- Wali kelas historis: mantan wali masih melihat catatan tahun ajaran rombel yang pernah diwalinya, tetapi tidak tahun sesudahnya; wali tetangga tidak melihat apa pun. Diuji di Task 7.
- Anggota yang sudah keluar di tengah semester: absensi dan predikatnya tetap tampil di rekap historis, tetapi tidak lagi muncul di form input absensi; predikatnya masih boleh diisi. Diuji di Task 5 dan 6.
- Rollover tahun ajaran: pendaftaran `menunggu` tahun lalu tidak muncul di antrean tahun aktif, dan siswa yang sama boleh mendaftar ulang pada tahun berikutnya karena uniknya per tahun ajaran. Diuji di Task 4.
- Duplikat dan submit ulang: pendaftaran ganda pada ekskul/tahun yang sama ditolak, dan submit absensi tanggal yang sama memperbarui baris yang sama bukan menambah baris. Diuji di Task 3 dan 5.

## File Structure

Model dan data: `app/Models/PendaftaranEkskul.php`, `app/Models/AbsensiEkskul.php`, `app/Models/NilaiEkskul.php` (masing-masing satu tanggung jawab: keanggotaan dan transisi, kehadiran, predikat), perubahan relasi di `Ekstrakurikuler.php`, `Siswa.php`, `Guru.php`, `TahunAjaran.php`, empat migration di `database/migrations/`, dan permission di `PermissionSeeder.php`.

Cakupan dan pencatatan: `app/Support/EkstrakurikulerScope.php` (siapa boleh mengelola dan melihat apa), `app/Services/PencatatanAbsensiEkskul.php`, `app/Services/PencatatanNilaiEkskul.php`.

Controller: `Siswa/EkstrakurikulerController.php` (katalog, daftar, milikku), `Guru/EkstrakurikulerController.php` (pembinaan sendiri dan wali, juga melayani grup route `pembina`), `Guru/AbsensiEkskulController.php`, `Guru/NilaiEkskulController.php` (keduanya juga melayani grup route `pembina`), `Admin/PendaftaranEkskulController.php`, `Admin/AbsensiEkskulController.php`, `Admin/NilaiEkskulController.php`, dan perubahan katalog di `Admin/EkstrakurikulerController.php`. Peran login ditambah di `app/Support/RuteBeranda.php` dan role `pembina` di `database/seeders/RoleSeeder.php`.

Request bersama: `app/Http/Requests/StoreAbsensiEkskulRequest.php` dan `app/Http/Requests/StoreNilaiEkskulRequest.php` dipakai controller admin dan guru, mengikuti pola request per aksi yang ada.

View: area siswa `siswa/ekstrakurikuler/index.blade.php` dan `siswa/ekstrakurikuler/saya.blade.php`; area guru `guru/ekstrakurikuler/index.blade.php`, `anggota.blade.php`, `absensi.blade.php`, `nilai.blade.php`, `wali.blade.php`, `wali-siswa.blade.php` (dipakai juga area pembina lewat variabel `area`, dengan `pembina/_nav.blade.php` tersendiri); admin `admin/ekstrakurikulers/anggota.blade.php`, `absensi.blade.php`, `nilai.blade.php`; shared `resources/views/ekstrakurikuler/_form-absensi.blade.php`, `_form-nilai.blade.php`, `_rekap-absensi.blade.php`, `_status-anggota.blade.php`; orang tua `ortu/ekstrakurikuler.blade.php`. Semua view mengikuti layout dan pola `_nav` dari halaman saudaranya di area yang sama.

---

### Task 1: Skema dan Model Inti

**Files:**
- Create: `backend/database/migrations/2026_12_11_000001_add_pembina_links_to_ekstrakurikulers_table.php`
- Create: `backend/database/migrations/2026_12_11_000002_create_pendaftaran_ekskuls_table.php`
- Create: `backend/database/migrations/2026_12_11_000003_create_absensi_ekskuls_table.php`
- Create: `backend/database/migrations/2026_12_11_000004_create_nilai_ekskuls_table.php`
- Create: `backend/app/Models/PendaftaranEkskul.php`
- Create: `backend/app/Models/AbsensiEkskul.php`
- Create: `backend/app/Models/NilaiEkskul.php`
- Modify: `backend/app/Models/Ekstrakurikuler.php`
- Modify: `backend/app/Models/Siswa.php`
- Modify: `backend/app/Models/Guru.php`
- Modify: `backend/app/Models/TahunAjaran.php`
- Test: `backend/tests/Feature/EkstrakurikulerSchemaTest.php`

**Interfaces:**
- Consumes: tabel `ekstrakurikulers`, `gurus`, `siswas`, `tahun_ajarans`, `users` yang sudah ada.
- Produces: `PendaftaranEkskul` dengan konstanta `STATUS_MENUNGGU='menunggu'`, `STATUS_DITERIMA='diterima'`, `STATUS_DITOLAK='ditolak'`, `STATUS_KELUAR='keluar'` dan relasi `ekstrakurikuler()`, `siswa()`, `tahunAjaran()`, `absensis()`, `nilais()`, `disetujuiOleh(): BelongsTo`; `AbsensiEkskul::STATUS=['hadir','sakit','izin','alpa']`; `NilaiEkskul::PREDIKAT=['A'=>'Sangat Baik','B'=>'Baik','C'=>'Kurang','D'=>'Sangat Kurang']` dan `SEMESTER=['ganjil','genap']`; `Ekstrakurikuler::pembinaGuru(): BelongsTo`, `pembinaUser(): BelongsTo`, `pendaftarans(): HasMany`, properti akses `pembina_tampil` yang mengembalikan nama guru terhubung bila ada, jika tidak nama user pembina, jika tidak teks `pembina`; `Siswa::pendaftaranEkskuls()`, `Guru::ekstrakurikulers()`, `TahunAjaran::pendaftaranEkskuls()`.

- [ ] **Step 1: Write the failing test**

```php
test('label predikat hanya ada di model nilai ekskul', function () {
    expect(NilaiEkskul::PREDIKAT)->toBe([
        'A' => 'Sangat Baik', 'B' => 'Baik', 'C' => 'Kurang', 'D' => 'Sangat Kurang',
    ])->and(NilaiEkskul::SEMESTER)->toBe(['ganjil', 'genap'])
        ->and(AbsensiEkskul::STATUS)->toBe(['hadir', 'sakit', 'izin', 'alpa']);
});

test('satu siswa tidak bisa dua baris pendaftaran pada ekskul dan tahun yang sama', function () {
    // buat ekskul, siswa, tahun ajaran aktif; buat baris, lalu buat baris duplikat
    // dan harapkan QueryException
});

test('nama pembina tampil memakai guru terhubung lalu user pembina lalu teks manual', function () {
    // guru diganti namanya setelah tertaut: pembina_tampil mengikuti nama baru;
    // tanpa tautan guru memakai nama user pembina; tanpa keduanya teks pembina
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerSchemaTest.php`
Expected: FAIL, model dan tabel belum ada.

- [ ] **Step 3: Implement migrations and models**

Migration pertama menambah `pembina_guru_id` dan `pembina_user_id`, keduanya nullable FK `nullOnDelete`, lalu backfill guru di `up()`: untuk tiap ekskul berteks pembina, isi `pembina_guru_id` hanya bila ada tepat satu guru aktif dengan nama persis sama. `pembina_user_id` dibiarkan null pada backfill. Tiga migration berikutnya membuat tabel sesuai spec: unique (`ekstrakurikuler_id`, `siswa_id`, `tahun_ajaran_id`), unique (`pendaftaran_ekskul_id`, `tanggal`) dan (`pendaftaran_ekskul_id`, `semester`), FK cascade dari pemilik baris, FK aktor `nullOnDelete`. Model diisi sesuai Interfaces dengan casts tanggal yang sesuai.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerSchemaTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/database/migrations/2026_12_11_*.php backend/app/Models backend/tests/Feature/EkstrakurikulerSchemaTest.php
git commit -m "feat(ekskul): add enrollment attendance and grade schema"
```

### Task 2: Katalog Admin dengan Tautan Pembina dan Permission Kelola

**Files:**
- Modify: `backend/app/Http/Requests/Admin/StoreEkstrakurikulerRequest.php`
- Modify: `backend/app/Http/Requests/Admin/UpdateEkstrakurikulerRequest.php`
- Modify: `backend/app/Http/Controllers/Admin/EkstrakurikulerController.php` (guard `destroy()` dan daftar akun pembina di create/edit)
- Modify: `backend/resources/views/admin/ekstrakurikulers/_form.blade.php`
- Modify: `backend/resources/views/admin/ekstrakurikulers/index.blade.php` (tampilkan `pembina_tampil`)
- Modify: `backend/resources/views/spmb/partials/ekstrakurikuler.blade.php:96` (tampilkan `pembina_tampil`)
- Modify: `backend/database/seeders/PermissionSeeder.php`
- Modify: `backend/database/seeders/RoleSeeder.php` (tambah role `pembina`)
- Test: `backend/tests/Feature/EkstrakurikulerTest.php`

**Interfaces:**
- Consumes: `Ekstrakurikuler.pembina_guru_id` dan `pembina_tampil` dari Task 1.
- Produces: form admin mengirim `pembina_pilih` berisi `guru:{id}`, `user:{id}`, string kosong, atau `__luar__`; request menyelesaikan menjadi tripel tervalidasi `pembina_guru_id`, `pembina_user_id`, dan `pembina`, dengan paling banyak satu tautan terisi. Permission baru `ekstrakurikulers.kelola` yang dimiliki super-admin dan role admin, dan role baru `pembina` untuk pelatih luar.

- [ ] **Step 1: Write the failing test**

Ubah test store yang ada agar mengirim id guru, dan tambahkan:

```php
test('pembina guru tersimpan sebagai tautan dan nama', function () {
    $guru = Guru::aktif()->firstOrFail();
    $this->actingAs(superAdminEkskul())->post(route('admin.ekstrakurikulers.store'), [
        'kode' => 'BADMINTON', 'nama' => 'Badminton',
        'pembina_pilih' => 'guru:'.$guru->id, 'is_aktif' => '1',
    ])->assertRedirect(route('admin.ekstrakurikulers.index'));

    $row = Ekstrakurikuler::where('kode', 'BADMINTON')->first();
    expect($row->pembina_guru_id)->toBe($guru->id)->and($row->pembina)->toBe($guru->nama);
});

test('id guru tidak valid atau nonaktif ditolak', function () {
    // kirim guru:{id guru nonaktif}; harapkan session errors pada pembina_guru_id
});

test('akun pelatih luar berrole pembina tersimpan sebagai tautan user', function () {
    $pelatih = User::factory()->create(['name' => 'Coach Luar']);
    $pelatih->assignRole('pembina');
    $this->actingAs(superAdminEkskul())->post(route('admin.ekstrakurikulers.store'), [
        'kode' => 'KARATE', 'nama' => 'Karate',
        'pembina_pilih' => 'user:'.$pelatih->id, 'is_aktif' => '1',
    ])->assertRedirect(route('admin.ekstrakurikulers.index'));

    $row = Ekstrakurikuler::where('kode', 'KARATE')->first();
    expect($row->pembina_user_id)->toBe($pelatih->id)
        ->and($row->pembina_guru_id)->toBeNull()
        ->and($row->pembina)->toBe('Coach Luar');
});

test('user tanpa role pembina tidak bisa dipilih sebagai pembina luar', function () {
    // kirim user:{id user biasa}; harapkan session errors pada pembina_user_id
});

test('ekskul yang masih memiliki anggota tidak dapat dihapus', function () {
    // ekskul dengan satu pendaftaran; DELETE; harapkan redirect back dengan
    // error dan baris ekskul tetap ada. Penghapusan tanpa anggota tetap
    // berhasil seperti test lama.
});

test('role admin mendapat permission kelola tetapi bukan permission delete katalog', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    expect($admin->can('ekstrakurikulers.kelola'))->toBeTrue()
        ->and($admin->can('ekstrakurikulers.delete'))->toBeFalse();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerTest.php`
Expected: FAIL pada test tautan dan permission kelola.

- [ ] **Step 3: Implement resolusi pembina di kedua request**

`prepareForValidation()` menyelesaikan pilihan berawalan menjadi `pembina_guru_id`, `pembina_user_id`, dan `pembina` sebelum validasi: `guru:{id}` memakai pasangan guru aktif, `user:{id}` memakai pasangan user yang berrole `pembina` dan tidak punya record guru, `__luar__` memakai teks manual dengan kedua id null, kosong menjadi ketiganya null. Pilihan yang tidak valid menulis nilai yang sengaja gagal pada aturan tautan terkait (`pembina_guru_id` atau `pembina_user_id`: nullable, integer, exists pada tabel induk, plus syarat guru aktif atau role `pembina` tanpa record guru). Aturan `pembina_manual` tetap `required_if:pembina_pilih,__luar__`. Perbarui `_form.blade.php`: option guru bernilai `guru:{id}`, option pelatih luar bernilai `user:{id}`, pilihan awal mengikuti tautan yang terisi lalu teks manual sebagai `__luar__`, dan tampilkan error kedua tautan pada select. Controller create/edit meneruskan `$pembinaUsers` (user berrole `pembina` tanpa record guru, urut nama) di samping `$gurus` yang sudah ada. Store dan update tidak berubah karena sudah mengecualikan `pembina_pilih` dan `pembina_manual` dari `safe()`, tetapi `destroy()` ditambah guard mengikuti pola `MataPelajaranController` dan `JalurPendaftaranController`: bila `pendaftarans()->exists()`, kembali dengan error bahwa ekskul masih memiliki anggota dan tidak dapat dihapus, sarankan menonaktifkannya, karena cascade akan menghapus histori absensi dan nilainya. Tambahkan `pembina` ke daftar role di `RoleSeeder`, dan `ekstrakurikulers.kelola` ke daftar permission dan grant role admin di `PermissionSeeder`. Instalasi yang sudah berjalan harus menjalankan kedua seeder itu sekali setelah deploy; catat kebutuhan ini di handoff implementasi.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerTest.php`
Expected: PASS, termasuk test pembina luar dan kode duplikat yang lama.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Http/Requests/Admin backend/app/Http/Controllers/Admin/EkstrakurikulerController.php backend/resources/views/admin/ekstrakurikulers backend/resources/views/spmb/partials/ekstrakurikuler.blade.php backend/database/seeders/PermissionSeeder.php backend/database/seeders/RoleSeeder.php backend/tests/Feature/EkstrakurikulerTest.php
git commit -m "feat(ekskul): link pembina to guru accounts in admin"
```

### Task 3: Pendaftaran oleh Siswa

**Files:**
- Create: `backend/app/Http/Controllers/Siswa/EkstrakurikulerController.php`
- Create: `backend/resources/views/siswa/ekstrakurikuler/index.blade.php`
- Create: `backend/resources/views/siswa/ekstrakurikuler/saya.blade.php`
- Modify: `backend/resources/views/siswa/_nav.blade.php`
- Modify: `backend/routes/web.php` (grup siswa)
- Test: `backend/tests/Feature/EkstrakurikulerPendaftaranSiswaTest.php`

**Interfaces:**
- Consumes: model Task 1 dan helper `TahunAjaran::aktif()`.
- Produces: route `siswa.ekstrakurikuler.index` (katalog), `siswa.ekstrakurikuler.daftar` (POST daftar), `siswa.ekstrakurikuler.saya` (pendaftaran milikku), dan `siswa.ekstrakurikuler.batalkan`; method controller `index(): View`, `daftar(StorePendaftaranEkskulRequest $request, Ekstrakurikuler $ekstrakurikuler): RedirectResponse`, `saya(): View`, `batalkan(PendaftaranEkskul $pendaftaranEkskul): RedirectResponse`. Kelas request dibuat di task ini di `app/Http/Requests/Siswa/StorePendaftaranEkskulRequest.php` dengan aturan `ekstrakurikuler_id` dari route dan authorize hanya siswa aktif.

- [ ] **Step 1: Write the failing test**

```php
test('siswa dapat mendaftar lebih dari satu ekskul dan statusnya menunggu', function () {
    // login siswa aktif tahun ajaran aktif; POST daftar ke PRAMUKA dan FUTSAL;
    // harapkan dua baris berstatus menunggu dan redirect ke halaman milikku
});

test('pendaftaran ganda pada ekskul dan tahun yang sama ditolak', function () {
    // daftar sekali, daftar lagi; harapkan pesan error dan tetap satu baris
});

test('siswa tidak aktif tidak bisa mendaftar lewat POST langsung', function () {
    // Review Focus: cek is_aktif pada aksi tulis, bukan hanya halaman daftar
});

test('daftar ulang setelah ditolak mengatur baris yang sama kembali menunggu', function () {
    // siapkan baris ditolak; daftar lagi; harapkan satu baris berstatus menunggu
    // dengan keputusan sebelumnya dibersihkan
});

test('membatalkan pendaftaran menunggu menghapus baris, keluar dari diterima mengubah status', function () {
    // dua skenario terpisah dalam satu test file
});
```

Siapkan helper lokal di file test untuk membuat user role siswa plus record `Siswa` aktif, mengikuti pola pembuatan siswa di test absensi yang ada.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerPendaftaranSiswaTest.php`
Expected: FAIL, route dan controller belum ada.

- [ ] **Step 3: Implement controller, request, route, dan view**

`index()` memuat ekskul aktif tahun ajaran aktif urut nama beserta status pendaftaran siswa pada tahun itu, plus pesan jelas bila tidak ada tahun ajaran aktif. `daftar()` menolak ekskul nonaktif dan tahun aktif yang kosong, menangani baris `ditolak` dengan reset ke `menunggu`, dan menolak kombinasi yang sudah ada selain itu. `saya()` memuat pendaftaran siswa dengan ekskulnya. `batalkan()` hanya milik siswa login: `menunggu` dihapus, `diterima` menjadi `keluar`, status lain ditolak dengan pesan. Tambahkan tab `ekstrakurikuler` ke `_nav` siswa yang menunjuk route katalog.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerPendaftaranSiswaTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Http/Controllers/Siswa/EkstrakurikulerController.php backend/app/Http/Requests/Siswa/StorePendaftaranEkskulRequest.php backend/resources/views/siswa backend/routes/web.php backend/tests/Feature/EkstrakurikulerPendaftaranSiswaTest.php
git commit -m "feat(ekskul): let students register for extracurriculars"
```

### Task 4: Cakupan Pembina dan Persetujuan Admin/Guru

**Files:**
- Create: `backend/app/Support/EkstrakurikulerScope.php`
- Modify: `backend/app/Models/PendaftaranEkskul.php` (method transisi)
- Create: `backend/app/Http/Controllers/Guru/EkstrakurikulerController.php`
- Create: `backend/app/Http/Controllers/Admin/PendaftaranEkskulController.php`
- Create: `backend/resources/views/ekstrakurikuler/_status-anggota.blade.php`
- Create: `backend/resources/views/guru/ekstrakurikuler/index.blade.php`
- Create: `backend/resources/views/guru/ekstrakurikuler/anggota.blade.php`
- Create: `backend/resources/views/admin/ekstrakurikulers/anggota.blade.php`
- Modify: `backend/resources/views/admin/ekstrakurikulers/index.blade.php` (tautan Anggota untuk yang berpermission kelola)
- Modify: `backend/resources/views/guru/_nav.blade.php`
- Create: `backend/resources/views/pembina/_nav.blade.php`
- Modify: `backend/app/Support/RuteBeranda.php` (tujuan login role pembina)
- Modify: `backend/routes/web.php` (grup guru, pembina, dan admin)
- Test: `backend/tests/Feature/EkstrakurikulerPersetujuanTest.php`

**Interfaces:**
- Consumes: pendaftaran Task 3, tautan pembina dan permission kelola Task 2.
- Produces: `EkstrakurikulerScope::guruPembina(User $user): ?Guru`, `EkstrakurikulerScope::untukPembina(User $user): Builder` (query `Ekstrakurikuler` yang `pembina_guru_id` nya guru milik user, atau yang `pembina_user_id` nya user login bila user berrole `pembina`; kosong bila keduanya tidak cocok), `EkstrakurikulerScope::bolehKelolaPembina(User $user, Ekstrakurikuler $e): bool` dengan aturan yang sama, `EkstrakurikulerScope::untukWali(User $user): Builder` (query `PendaftaranEkskul` historis per rombel yang pernah diwali guru), dan `PendaftaranEkskul::transisiKe(string $status, User $actor, ?string $catatan = null): void` untuk transisi menunggu ke diterima atau ditolak, diterima ke keluar, dan keluar ke diterima. Transisi di luar peta itu melempar `DomainException`. Route guru `guru.ekstrakurikuler.index`, `guru.ekstrakurikuler.anggota`, `guru.ekstrakurikuler.anggota.status`; route pembina `pembina.dashboard`, `pembina.ekstrakurikuler.index`, `pembina.ekstrakurikuler.anggota`, `pembina.ekstrakurikuler.anggota.status` yang menunjuk controller yang sama dengan route guru; route admin `admin.ekstrakurikulers.anggota.index` dan `admin.ekstrakurikulers.anggota.status`.

- [ ] **Step 1: Write the failing test**

```php
test('pembina hanya menyetujui anggota ekskulnya sendiri', function () {
    // guru pembina PRAMUKA menyetujui miliknya: 302 dan status diterima;
    // guru yang sama pada pendaftaran PASKIBRA milik pembina lain: 403
});

test('guru tanpa tautan pembina mendapat daftar kosong dan 403 pada detail', function () {
    // tidak pernah fail open ke semua ekskul, termasuk ekskul pelatih luar
});

test('pelatih luar menyetujui anggota dari area pembina dan ditolak di luar ekskulnya', function () {
    // user role pembina tertaut ke satu ekskul: POST status lewat route
    // pembina berhasil di miliknya dan 403 di milik pelatih lain
});

test('pelatih luar yang rolenya dicabut kehilangan akses walau tautan masih ada', function () {
    // Review Focus pembina luar: cabut role pembina, daftar kosong dan 403
});

test('login pelatih luar diarahkan ke dashboard pembina', function () {
    // GET /admin sebagai pelatih luar; harapkan redirect ke route
    // pembina.dashboard lewat RuteBeranda
});

test('admin berpermission kelola menyetujui ekskul tanpa pembina tertaut', function () {
    // kedua tautan pembina kosong; admin role admin menyetujui; berhasil
});

test('antrean hanya memuat tahun ajaran aktif', function () {
    // Review Focus rollover: baris menunggu tahun lalu tidak tampil dan
    // tidak dapat disetujui dari antrean tahun aktif
});

test('transisi status tidak valid ditolak', function () {
    // diterima kembali ke menunggu menghasilkan error, status tidak berubah
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerPersetujuanTest.php`
Expected: FAIL, scope dan controller belum ada.

- [ ] **Step 3: Implement scope, transisi, controller, route, dan partial bersama**

`EkstrakurikulerScope` adalah satu-satunya tempat cakupan pembina dan wali; controller guru/pembina dan admin memanggilnya dan tidak menulis ulang daftar ekskul manual. `untukPembina()` dan `bolehKelolaPembina()` menerima guru tertaut lewat `pembina_guru_id` maupun pelatih luar lewat `pembina_user_id` yang hanya berlaku bila user saat itu berrole `pembina`. Route grup guru (`role:guru|guru-piket`) dan grup pembina baru (`prefix('pembina')`, `name('pembina.')`, `middleware(['auth','role:pembina'])`) menunjuk kelas controller `Guru\...` yang sama untuk aksi pembina; controller meneruskan variabel view `area` (`guru` atau `pembina`, diturunkan dari nama route aktif) dan view memakai variabel itu untuk nama route dan memilih `_nav` area yang benar, mengikuti layout `layouts.app` yang sama seperti halaman guru. Route wali di Task 7 hanya didaftarkan di grup guru setelah route ini, jadi daftarkan route literal sebelum route berparameter pada grup guru. `RuteBeranda::untuk()` ditambah cabang: bukan admin, berrole `pembina`, dan tidak berrole guru, diarahkan ke `pembina.dashboard`; cabang itu diletakkan sesudah cabang guru agar guru tidak berubah tujuan. Controller admin memakai `HasMiddleware` dengan `permission:ekstrakurikulers.kelola` untuk semua method pengelolaan anggota. Semua controller mengotorisasi cakupan lalu memanggil `transisiKe()` yang sama, menangkap `DomainException` menjadi pesan error. Partial `_status-anggota` dipakai view anggota guru, pembina, dan admin.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerPersetujuanTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Support/EkstrakurikulerScope.php backend/app/Support/RuteBeranda.php backend/app/Models/PendaftaranEkskul.php backend/app/Http/Controllers/Guru/EkstrakurikulerController.php backend/app/Http/Controllers/Admin/PendaftaranEkskulController.php backend/resources/views/ekstrakurikuler backend/resources/views/guru backend/resources/views/pembina backend/resources/views/admin/ekstrakurikulers backend/routes/web.php backend/tests/Feature/EkstrakurikulerPersetujuanTest.php
git commit -m "feat(ekskul): scope pembina access and approvals"
```

### Task 5: Absensi Ekskul oleh Pembina dan Admin

**Files:**
- Create: `backend/app/Services/PencatatanAbsensiEkskul.php`
- Create: `backend/app/Http/Requests/StoreAbsensiEkskulRequest.php`
- Create: `backend/app/Http/Controllers/Guru/AbsensiEkskulController.php`
- Create: `backend/app/Http/Controllers/Admin/AbsensiEkskulController.php`
- Create: `backend/resources/views/ekstrakurikuler/_form-absensi.blade.php`
- Create: `backend/resources/views/ekstrakurikuler/_rekap-absensi.blade.php`
- Create: `backend/resources/views/guru/ekstrakurikuler/absensi.blade.php`
- Create: `backend/resources/views/admin/ekstrakurikulers/absensi.blade.php`
- Modify: `backend/routes/web.php`
- Test: `backend/tests/Feature/EkstrakurikulerAbsensiTest.php`

**Interfaces:**
- Consumes: cakupan dan transisi Task 4, hanya pendaftaran `diterima` sebagai roster.
- Produces: `PencatatanAbsensiEkskul::catat(PendaftaranEkskul $p, string $tanggal, string $status, ?string $keterangan, User $actor): AbsensiEkskul` memakai `updateOrCreate` dengan kunci pendaftaran dan tanggal, dan `PencatatanAbsensiEkskul::rekap(PendaftaranEkskul $p): array` dengan kunci `hadir`, `sakit`, `izin`, `alpa`, `tercatat`, `persen_hadir`. Route guru `guru.ekstrakurikuler.absensi` (GET form per tanggal dan POST simpan pada URL yang sama) dan `guru.ekstrakurikuler.absensi.rekap`; route pembina `pembina.ekstrakurikuler.absensi` dan `pembina.ekstrakurikuler.absensi.rekap` menunjuk controller yang sama; route admin `admin.ekstrakurikulers.absensi` dan `admin.ekstrakurikulers.absensi.rekap`. Request bersama memvalidasi `tanggal` tanggal tidak di masa depan dan baris `rows.*.status` dalam `AbsensiEkskul::STATUS`.

- [ ] **Step 1: Write the failing test**

```php
test('pembina mencatat absensi anggota diterima pada satu tanggal', function () {
    // POST empat status berbeda untuk empat anggota; harapkan empat baris
    // dan rekap satu pendaftaran: hadir 1, tercatat 1, persen_hadir 100
});

test('submit ulang tanggal yang sama memperbarui baris yang sama', function () {
    // Review Focus duplikat: POST dua kali, tetap satu baris, status terakhir menang
});

test('roster hanya memuat anggota diterima dan rekap historis tetap memuat yang keluar', function () {
    // menunggu dan ditolak tidak ada di form; anggota keluar tidak ada di form
    // tetapi hitungan historisnya tetap tampil di rekap
});

test('tanggal masa depan dan status tidak dikenal ditolak', function () {
    // dua POST terpisah, keduanya session errors
});

test('pelatih luar mencatat absensi ekskulnya sendiri dari area pembina', function () {
    // Review Focus pembina luar: POST lewat route pembina untuk ekskul
    // tertaut berhasil; untuk ekskul pelatih lain 403
});

test('admin mencatat untuk ekskul tanpa pembina tertaut dan pembina lain ditolak', function () {
    // fallback admin hanya bila kedua tautan pembina kosong
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerAbsensiTest.php`
Expected: FAIL, service dan route belum ada.

- [ ] **Step 3: Implement service, request, controller, partial, dan route**

Controller guru/pembina (kelas yang sama untuk kedua grup route) dan controller admin mengotorisasi lewat `EkstrakurikulerScope` (pembina pemilik guru atau luar, atau admin berpermission kelola), memuat roster `diterima` pada tahun ajaran pendaftaran, lalu memanggil service yang sama untuk tiap baris terkirim. Id pendaftaran di luar roster yang sah diabaikan oleh query roster, bukan dipercaya dari input. Partial form dipakai view guru, pembina, dan admin; partial rekap dipakai form dan halaman rekap Task 7. View guru dan pembina memakai variabel `area` dari Task 4 untuk nama route form dan `_nav` yang benar. Persentase dihitung dari baris yang tercatat saja, mengikuti pola rekap absensi kelas yang ada.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerAbsensiTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Services/PencatatanAbsensiEkskul.php backend/app/Http/Requests/StoreAbsensiEkskulRequest.php backend/app/Http/Controllers/Guru/AbsensiEkskulController.php backend/app/Http/Controllers/Admin/AbsensiEkskulController.php backend/resources/views/ekstrakurikuler backend/resources/views/guru/ekstrakurikuler backend/resources/views/admin/ekstrakurikulers backend/routes/web.php backend/tests/Feature/EkstrakurikulerAbsensiTest.php
git commit -m "feat(ekskul): record extracurricular attendance"
```

### Task 6: Nilai Ekskul oleh Pembina dan Admin

**Files:**
- Create: `backend/app/Services/PencatatanNilaiEkskul.php`
- Create: `backend/app/Http/Requests/StoreNilaiEkskulRequest.php`
- Create: `backend/app/Http/Controllers/Guru/NilaiEkskulController.php`
- Create: `backend/app/Http/Controllers/Admin/NilaiEkskulController.php`
- Create: `backend/resources/views/ekstrakurikuler/_form-nilai.blade.php`
- Create: `backend/resources/views/guru/ekstrakurikuler/nilai.blade.php`
- Create: `backend/resources/views/admin/ekstrakurikulers/nilai.blade.php`
- Modify: `backend/routes/web.php`
- Test: `backend/tests/Feature/EkstrakurikulerNilaiTest.php`

**Interfaces:**
- Consumes: cakupan Task 4 dan roster historis (diterima dan keluar), berbeda dari absensi.
- Produces: `PencatatanNilaiEkskul::catat(PendaftaranEkskul $p, string $semester, ?string $predikat, User $actor): ?NilaiEkskul` di mana predikat kosong menghapus baris semester itu dan mengembalikan null. Route guru `guru.ekstrakurikuler.nilai` (GET per semester dan POST simpan), route pembina `pembina.ekstrakurikuler.nilai` menunjuk controller yang sama, dan admin `admin.ekstrakurikulers.nilai`. Request bersama memvalidasi `semester` dalam `NilaiEkskul::SEMESTER` dan tiap predikat terisi dalam kunci `NilaiEkskul::PREDIKAT`.

- [ ] **Step 1: Write the failing test**

```php
test('pembina mengisi predikat berbeda untuk ganjil dan genap', function () {
    // POST ganjil A dan genap B untuk pendaftaran yang sama;
    // harapkan dua baris dan label tampil Sangat Baik serta Baik
});

test('mengosongkan predikat menghapus nilai semester itu', function () {
    // isi A, lalu POST kosong untuk semester yang sama; harapkan baris hilang
});

test('anggota yang sudah keluar tetap bisa dinilai, yang menunggu tidak', function () {
    // Review Focus keluar: keluar termasuk roster nilai, menunggu tidak
    // termasuk dan POST dengan id-nya tidak membuat baris
});

test('pembina ekskul lain ditolak dan label predikat berasal dari model', function () {
    // halaman nilai memuat label dari NilaiEkskul::PREDIKAT, bukan teks di view
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerNilaiTest.php`
Expected: FAIL, service dan route belum ada.

- [ ] **Step 3: Implement service, request, controller, partial, dan route**

Roster nilai memuat pendaftaran `diterima` dan `keluar` pada tahun ajaran yang dipilih, karena nilai merangkum semester yang sempat diikuti. Controller guru/pembina dan admin memakai satu service bersama dan partial form yang sama untuk ketiga area; pilihan predikat kosong pada baris yang ada berarti menghapus, mengikuti Interfaces di atas.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerNilaiTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Services/PencatatanNilaiEkskul.php backend/app/Http/Requests/StoreNilaiEkskulRequest.php backend/app/Http/Controllers/Guru/NilaiEkskulController.php backend/app/Http/Controllers/Admin/NilaiEkskulController.php backend/resources/views/ekstrakurikuler/_form-nilai.blade.php backend/resources/views/guru/ekstrakurikuler/nilai.blade.php backend/resources/views/admin/ekstrakurikulers/nilai.blade.php backend/routes/web.php backend/tests/Feature/EkstrakurikulerNilaiTest.php
git commit -m "feat(ekskul): record semester predicates"
```

### Task 7: Tontonan Siswa, Orang Tua, dan Wali Kelas

**Files:**
- Modify: `backend/app/Http/Controllers/Siswa/EkstrakurikulerController.php` (`saya()` memuat rekap dan nilai)
- Modify: `backend/resources/views/siswa/ekstrakurikuler/saya.blade.php`
- Create: `backend/app/Http/Controllers/Ortu/EkstrakurikulerController.php`
- Create: `backend/resources/views/ortu/ekstrakurikuler.blade.php`
- Modify: `backend/resources/views/ortu/anak.blade.php` (tautan ke halaman ekskul anak)
- Modify: `backend/app/Http/Controllers/Guru/EkstrakurikulerController.php` (method wali)
- Create: `backend/resources/views/guru/ekstrakurikuler/wali.blade.php`
- Create: `backend/resources/views/guru/ekstrakurikuler/wali-siswa.blade.php`
- Modify: `backend/routes/web.php`
- Test: `backend/tests/Feature/EkstrakurikulerPenontonTest.php`

**Interfaces:**
- Consumes: `EkstrakurikulerScope::untukWali()` dari Task 4, service rekap Task 5, partial rekap bersama, dan predikat Task 6.
- Produces: route ortu `ortu.anak.ekstrakurikuler` pada `GET /anak/{waliMurid}/ekstrakurikuler`, route guru `guru.ekstrakurikuler.wali` dan `guru.ekstrakurikuler.wali.siswa`, serta halaman milikku siswa yang menampilkan rekap absensi dan predikat per semester untuk pendaftaran diterima dan keluar.

- [ ] **Step 1: Write the failing test**

```php
test('siswa melihat absensi dan predikatnya sendiri saja', function () {
    // dua siswa satu ekskul dengan predikat berbeda; halaman milikku siswa A
    // memuat predikat A dan tidak memuat predikat siswa B
});

test('orang tua hanya melihat anaknya dan predikatnya', function () {
    // anak sendiri dapat dibuka dan memuat A; anak orang lain 403
});

test('mantan wali melihat tahun rombel yang pernah diwalinya, bukan tahun sesudahnya', function () {
    // Review Focus wali: guru adalah wali rombel tahun lalu, siswa kini di
    // rombel tahun aktif milik guru lain; halaman wali memuat catatan tahun
    // lalu dan tidak memuat pendaftaran tahun aktif
});

test('wali tetangga tidak melihat siswa di luar perwaliannya', function () {
    // halaman siswa milik rombel lain menghasilkan 403
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerPenontonTest.php`
Expected: FAIL, halaman penonton belum ada.

- [ ] **Step 3: Implement halaman penonton dengan cakupan yang sama**

Halaman siswa memperluas `saya()` yang sudah ada dengan `PencatatanAbsensiEkskul::rekap()` dan nilai per semester; pendaftaran `menunggu` hanya menampilkan status, tanpa rekap dan tanpa predikat. Controller ortu meniru pola kepemilikan `Ortu\RiwayatController` persis (abort 403 bila `waliMurid.user_id` bukan user login) dan memuat pendaftaran diterima dan keluar urut tahun ajaran terbaru. Halaman wali memakai `EkstrakurikulerScope::untukWali()` untuk daftar dan memeriksa keanggotaan siswa pada rombel yang pernah diwali guru untuk halaman per siswa; semua memakai partial rekap bersama dari Task 5 supaya angka tidak dihitung ulang dengan cara berbeda.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerPenontonTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/app/Http/Controllers/Siswa/EkstrakurikulerController.php backend/app/Http/Controllers/Ortu/EkstrakurikulerController.php backend/app/Http/Controllers/Guru/EkstrakurikulerController.php backend/resources/views/siswa/ekstrakurikuler backend/resources/views/ortu backend/resources/views/guru/ekstrakurikuler backend/routes/web.php backend/tests/Feature/EkstrakurikulerPenontonTest.php
git commit -m "feat(ekskul): show records to students parents and homeroom teachers"
```

### Task 8: Regresi, Formatting, dan Pemeriksaan Akhir

**Files:**
- Modify: hanya file yang gagal pada langkah verifikasi, tanpa mengubah cakupan fitur
- Test: seluruh file test ekstrakurikuler dari Task 1 sampai 7

**Interfaces:**
- Consumes: semua task sebelumnya.
- Produces: bukti regresi landing dan katalog tetap hijau dan diff yang bersih dari perubahan di luar cakupan.

- [ ] **Step 1: Run the focused feature tests**

Run: `php artisan test --compact tests/Feature/EkstrakurikulerSchemaTest.php tests/Feature/EkstrakurikulerTest.php tests/Feature/EkstrakurikulerPendaftaranSiswaTest.php tests/Feature/EkstrakurikulerPersetujuanTest.php tests/Feature/EkstrakurikulerAbsensiTest.php tests/Feature/EkstrakurikulerNilaiTest.php tests/Feature/EkstrakurikulerPenontonTest.php`
Expected: PASS semua.

- [ ] **Step 2: Run landing regression tests for extracurricular cards**

Run: `php artisan test --compact tests/Feature/SpmbPendaftaranTest.php --filter="kartu ekstrakurikuler|empty state saat belum ada ekstrakurikuler"`
Expected: PASS, termasuk nama pembina dari tautan guru pada kartu landing.

- [ ] **Step 3: Format PHP changes**

Run: `vendor/bin/pint --dirty --format agent`
Expected: tidak ada perubahan perilaku; bila ada file berubah, ulangi Step 1.

- [ ] **Step 4: Check the diff stays inside the spec**

Run: `git diff --stat HEAD~7..HEAD` dari root repo (sesuaikan dengan jumlah commit aktual)
Expected: tidak ada perubahan pada migration `absensis`, `PencatatanAbsensi`, atau `RiwayatSiswa`, dan satu-satunya role baru adalah `pembina` untuk pelatih luar.

- [ ] **Step 5: Commit formatting-only changes if any**

```bash
git add -A backend
git commit -m "style(ekskul): format extracurricular management code"
```

