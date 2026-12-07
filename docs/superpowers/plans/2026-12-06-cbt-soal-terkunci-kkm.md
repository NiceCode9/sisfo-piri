# Kunci Soal CBT + KKM Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Lock all exam-question mutations once an exam leaves draft, and show KKM pass/fail wherever a CBT score appears.

**Architecture:** A single `Exam::soalTerkunci()` gate is used by every controller that can add, delete, copy, or import exam questions. A status-transition guard makes the draft escape hatch safe. KKM is computed on read from `exam.mataPelajaran.kkm`, carried through `RiwayatSiswa` and both dashboard controllers, and rendered with the existing `badge-nexus badge-danger` component.

**Tech Stack:** Laravel 12, Blade, Pest, SQLite in-memory test database.

**Spec:** `docs/superpowers/specs/2026-12-06-cbt-soal-terkunci-kkm-design.md`

## Global Constraints

- Do **not** commit. The working tree already contains the uncommitted CBT scoring changes from the previous task; the user has not asked for a commit.
- Run commands from `backend/`.
- Targeted tests: `php artisan test --compact --filter='...'`.
- Full suite: `php -d memory_limit=512M vendor/bin/pest --compact` (the default 128 MB limit exhausts during the zipstream test).
- UI copy is Indonesian, matching the existing badges and messages.
- KKM rule: `skor < kkm` = below, `skor >= kkm` = tuntas, `skor === null` = no badge.
- Use `Exam::SOAL_TERKUNCI` for every mutation rejection so the wording cannot drift.
- No migration.

## Review Focus

- A published exam with an ongoing session: the server must reject a mutation even if a stale form is posted.
- A published exam without sessions: the teacher must be able to return to draft, edit, then republish.
- A legacy draft exam that already has sessions: the UI must not suggest "return to draft" as a remedy, because it is already draft.
- A pending essay (`score === null`): no KKM badge and no `null >= kkm` comparison.
- CSV export: a pending session's `Ketuntasan` cell is blank, not `Belum tuntas`.
- Remedial chain: the best score already chosen by `rekapCbt()` decides `tuntas`.
- KKM boundary: a score exactly equal to KKM is `Tuntas`.

---

### Task 1: Model gate, mutation guards, and status transition

**Files:**
- Modify: `app/Models/Exam.php`
- Modify: `app/Http/Controllers/Admin/Cbt/ExamQuestionController.php`
- Modify: `app/Http/Controllers/Admin/Cbt/ExamController.php`
- Modify: `app/Http/Controllers/Admin/Cbt/SoalImportController.php`
- Create: `tests/Feature/CbtSoalLockTest.php`
- Modify: `tests/Feature/CbtAnswerKeyTest.php` (`waliKunci()` helper)
- Modify: `tests/Feature/CbtSoalImportTest.php` (`setupImport()` helper)
- Modify: `tests/Feature/CbtQuestionImageTest.php` (`bankUji()` helper)

**Interfaces:**
- Produces: `Exam::SOAL_TERKUNCI` (string) and `Exam::soalTerkunci(): bool`.
- Later tasks read `soalTerkunci()` and `SOAL_TERKUNCI`.

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/CbtSoalLockTest.php` with the setup, helpers, and lock tests:

```php
<?php

use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
});

function adminKunci(): User
{
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    return $user;
}

function soalValid(): array
{
    return [
        'question_text' => 'Soal terkunci',
        'type' => 'single_choice',
        'options' => [
            ['key' => 'a', 'text' => 'A'],
            ['key' => 'b', 'text' => 'B'],
        ],
        'correct_answer' => ['a'],
        'score' => 10,
    ];
}

function bankKunci(Exam $exam): QuestionBank
{
    return QuestionBank::factory()->create([
        'mata_pelajaran_id' => $exam->mata_pelajaran_id,
        'created_by' => $exam->created_by,
    ]);
}

test('tambah soal ditolak setelah ujian diterbitkan', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->create(); // published

    $this->actingAs($admin)
        ->post(route('admin.cbt.exams.questions.store', $exam), soalValid())
        ->assertSessionHasErrors('soal');

    expect($exam->fresh()->questions()->count())->toBe(0);
});

test('tambah soal tetap boleh saat ujian masih draf', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->draft()->create();

    $this->actingAs($admin)
        ->post(route('admin.cbt.exams.questions.store', $exam), soalValid())
        ->assertSessionHasNoErrors();

    expect($exam->fresh()->questions()->count())->toBe(1);
});

test('hapus soal ditolak setelah ujian diterbitkan', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->create();
    $soal = ExamQuestion::factory()->milikUjian($exam->id)->create();

    $this->actingAs($admin)
        ->delete(route('admin.cbt.questions.destroy', $soal))
        ->assertSessionHasErrors('soal');

    expect(ExamQuestion::find($soal->id))->not->toBeNull();
});

test('salin dari bank ditolak setelah ujian diterbitkan', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->create();
    $bank = bankKunci($exam);

    $this->actingAs($admin)
        ->post(route('admin.cbt.exams.banks.import', [$exam, $bank]), ['question_ids' => [1]])
        ->assertSessionHasErrors('soal');

    expect($exam->fresh()->questions()->count())->toBe(0);
});

test('unggah dan simpan impor ditolak setelah ujian diterbitkan', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.cbt.import.unggah', $exam))
        ->assertSessionHasErrors('soal');

    $this->actingAs($admin)
        ->post(route('admin.cbt.import.simpan', ['exam' => $exam->id, 'token' => 'token-uji']))
        ->assertSessionHasErrors('soal');
});

test('status tidak bisa kembali ke draf jika sudah ada sesi', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->create();
    ExamSession::factory()->create(['exam_id' => $exam->id]);

    $this->actingAs($admin)
        ->put(route('admin.cbt.exams.update', $exam), [
            'rombel_id' => $exam->rombel_id,
            'mata_pelajaran_id' => $exam->mata_pelajaran_id,
            'name' => $exam->name,
            'description' => $exam->description,
            'duration_minutes' => $exam->duration_minutes,
            'max_violation_count' => $exam->max_violation_count,
            'status' => 'draft',
        ])
        ->assertSessionHasErrors('status');

    expect($exam->fresh()->status)->toBe('published');
});

test('status boleh kembali ke draf jika belum ada sesi', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.cbt.exams.update', $exam), [
            'rombel_id' => $exam->rombel_id,
            'mata_pelajaran_id' => $exam->mata_pelajaran_id,
            'name' => $exam->name,
            'description' => $exam->description,
            'duration_minutes' => $exam->duration_minutes,
            'max_violation_count' => $exam->max_violation_count,
            'status' => 'draft',
        ])
        ->assertSessionHasNoErrors();

    expect($exam->fresh()->status)->toBe('draft');
});
```

- [ ] **Step 2: Run the new tests to verify they fail**

Run: `php artisan test --compact --filter=CbtSoalLockTest`

Expected: the published-exam tests fail because mutations still succeed; the status tests fail because the transition is still allowed.

- [ ] **Step 3: Implement the model gate and guards**

Add to `Exam` near `STATUS`:

```php
public const SOAL_TERKUNCI = 'Soal terkunci: ujian sudah diterbitkan atau sudah punya sesi siswa.';
```

Add at the end of the model:

```php
/**
 * Soal tidak boleh berubah setelah ujian keluar dari draf atau sudah
 * dikerjakan siswa: jawaban dan skor yang tersimpan menunjuk soal yang sama.
 */
public function soalTerkunci(): bool
{
    return $this->status !== 'draft' || $this->sessions()->exists();
}
```

In `ExamQuestionController@store`, after `$this->authorize('update', $exam);`:

```php
if ($exam->soalTerkunci()) {
    return back()->withErrors(['soal' => Exam::SOAL_TERKUNCI]);
}
```

In `ExamQuestionController@destroy`, after `$this->authorize('update', $question->exam);`:

```php
if ($question->exam->soalTerkunci()) {
    return back()->withErrors(['soal' => Exam::SOAL_TERKUNCI]);
}
```

In `ExamController@importFromBank`, after `$this->authorize('update', $exam);`:

```php
if ($exam->soalTerkunci()) {
    return back()->withErrors(['soal' => Exam::SOAL_TERKUNCI]);
}
```

In `SoalImportController@unggah`, after `$this->authorize('update', $exam);`:

```php
if ($exam->soalTerkunci()) {
    return back()->withErrors(['soal' => Exam::SOAL_TERKUNCI]);
}
```

In `SoalImportController@simpan`, after `$this->authorize('update', $exam);`:

```php
if ($exam->soalTerkunci()) {
    return back()->withErrors(['soal' => Exam::SOAL_TERKUNCI]);
}
```

In `ExamController@update`, after `$this->authorizePengampu(...)` and before `rapikanRemedial(...)`:

```php
if ($data['status'] === 'draft' && $exam->status !== 'draft' && $exam->sessions()->exists()) {
    throw ValidationException::withMessages([
        'status' => 'Ujian yang sudah punya sesi tidak bisa dikembalikan ke Draf.',
    ]);
}
```

- [ ] **Step 4: Keep existing tests on draft exams**

These tests exercise question mutations, so their exams must be draft:

- `tests/Feature/CbtAnswerKeyTest.php`: in `waliKunci()`, change `'status' => 'published'` to `'status' => 'draft'`.
- `tests/Feature/CbtSoalImportTest.php`: in `setupImport()`, add `'status' => 'draft'` to the `Exam::factory()->create([...])` array.
- `tests/Feature/CbtQuestionImageTest.php`: in `bankUji()`, change `Exam::factory()->create([...])` to `Exam::factory()->draft()->create([...])`.

- [ ] **Step 5: Run the lock tests and the affected existing tests**

Run:

```bash
php artisan test --compact --filter='CbtSoalLockTest|CbtAnswerKeyTest|CbtSoalImportTest|CbtQuestionImageTest|QuestionBankTest'
```

Expected: PASS.

- [ ] **Step 6: No commit**

Leave the changes in the working tree.

---

### Task 2: Locked question UI and edit-form status guard

**Files:**
- Modify: `resources/views/admin/cbt/exams/show.blade.php`
- Modify: `resources/views/admin/cbt/exams/_form.blade.php`
- Modify: `app/Http/Controllers/Admin/Cbt/ExamController.php` (`edit()`)
- Modify: `tests/Feature/CbtSoalLockTest.php`

**Interfaces:**
- Consumes: `Exam::soalTerkunci()`, `Exam::SOAL_TERKUNCI`.
- Produces: `$punyaSesi` passed by `ExamController@edit` to the shared `_form` partial.

- [ ] **Step 1: Add failing UI tests**

Append to `tests/Feature/CbtSoalLockTest.php`:

```php
test('halaman ujian terkunci menyembunyikan form soal', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->create();
    $bank = bankKunci($exam);

    $this->actingAs($admin)
        ->get(route('admin.cbt.exams.show', $exam))
        ->assertOk()
        ->assertSee('Soal terkunci')
        ->assertSee('Terkunci')
        ->assertDontSee(route('admin.cbt.exams.questions.store', $exam), escape: false)
        ->assertDontSee(route('admin.cbt.import.unggah', $exam), escape: false)
        ->assertDontSee(route('admin.cbt.exams.banks.import', [$exam, $bank]), escape: false);
});

test('halaman ujian draf tetap menampilkan form soal', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->draft()->create();
    $bank = bankKunci($exam);

    $this->actingAs($admin)
        ->get(route('admin.cbt.exams.show', $exam))
        ->assertOk()
        ->assertSee(route('admin.cbt.exams.questions.store', $exam), escape: false)
        ->assertSee(route('admin.cbt.exams.banks.import', [$exam, $bank]), escape: false)
        ->assertSee(route('admin.cbt.import.unggah', $exam), escape: false);
});

test('opsi draf dinonaktifkan jika ujian sudah punya sesi', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->create();
    ExamSession::factory()->create(['exam_id' => $exam->id]);

    $html = $this->actingAs($admin)
        ->get(route('admin.cbt.exams.edit', $exam))
        ->assertOk()
        ->assertSee('status tidak bisa dikembalikan ke Draf')
        ->getContent();

    expect($html)->toMatch('/<option value="draft"[^>]*disabled/');
});

test('opsi draf tetap aktif jika belum ada sesi', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->create();

    $html = $this->actingAs($admin)
        ->get(route('admin.cbt.exams.edit', $exam))
        ->assertOk()
        ->getContent();

    expect($html)->not->toMatch('/<option value="draft"[^>]*disabled/');
});
```

- [ ] **Step 2: Run the UI tests to verify they fail**

Run: `php artisan test --compact --filter=CbtSoalLockTest`

Expected: the published show page still contains the mutation routes; the edit page has no disabled draft option and no note.

- [ ] **Step 3: Update the show view**

In `resources/views/admin/cbt/exams/show.blade.php`, inside the first `@php` block, add:

```php
$punyaSesi = $exam->sessions->isNotEmpty();
$soalTerkunci = $exam->soalTerkunci();
```

After the question-table card (the `</div>` before `<details class="card-nexus mb-3 cbt-unduh">`), add:

```blade
@if($soalTerkunci)
    <div class="alert alert-warning" role="status">
        <strong>Soal terkunci.</strong>
        @if($punyaSesi)
            Ujian ini sudah punya sesi siswa; soal dan status tidak bisa dikembalikan ke Draf.
        @else
            Ujian sudah {{ strtolower($exam->statusLabel()) }}. Ubah status ke Draf lewat
            <a href="{{ route('admin.cbt.exams.edit', $exam) }}">Edit Ujian</a> untuk mengubah soal.
        @endif
    </div>
@endif
```

In the empty state, replace the fixed `Tambah soal manual di bawah...` sentence with:

```blade
<p class="empty-text">
    @if($soalTerkunci)
        Soal tidak bisa ditambahkan setelah ujian diterbitkan.
    @else
        Tambah soal manual di bawah, salin dari bank soal, atau unggah paket Excel.
    @endif
</p>
```

In the question table's action cell, wrap the delete form:

```blade
<td>
    @if($soalTerkunci)
        <span class="small text-secondary">Terkunci</span>
    @else
        @can('update', $exam)
            <form method="POST" action="{{ route('admin.cbt.questions.destroy', $q) }}" onsubmit="return confirm('Hapus soal nomor {{ $loop->iteration }}?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm text-danger">Hapus</button>
            </form>
        @endcan
    @endif
</td>
```

Wrap the manual-add `<details>` block with `@if(! $soalTerkunci)` / `@endif`.

Wrap the bank-copy card condition with the lock:

```blade
@if(! $soalTerkunci && $banks->isNotEmpty())
```

Wrap the Excel import card with `@if(! $soalTerkunci)` / `@endif`.

- [ ] **Step 4: Update the edit form**

In `app/Http/Controllers/Admin/Cbt/ExamController.php`, in `edit()`, add to the view array:

```php
'punyaSesi' => $exam->sessions()->exists(),
```

In `resources/views/admin/cbt/exams/_form.blade.php`, change the status option to:

```blade
<option value="{{ $value }}" @selected(old('status', $exam->status ?? 'draft') === $value) @disabled(($punyaSesi ?? false) && isset($exam) && $exam->status !== 'draft' && $value === 'draft')>{{ $meta['label'] }}</option>
```

After the `@error('status')` line, add:

```blade
@if(($punyaSesi ?? false) && isset($exam) && $exam->status !== 'draft')
    <div class="form-text">Ujian ini sudah punya sesi; status tidak bisa dikembalikan ke Draf.</div>
@endif
```

- [ ] **Step 5: Run the lock tests**

Run: `php artisan test --compact --filter='CbtSoalLockTest|CbtTombolUjianTest'`

Expected: PASS. The existing status-form tests in `CbtTombolUjianTest` still pass because a draft exam without sessions keeps the draft option enabled.

- [ ] **Step 6: No commit**

---

### Task 3: KKM in `RiwayatSiswa`

**Files:**
- Modify: `app/Services/RiwayatSiswa.php`
- Modify: `tests/Feature/RiwayatTerpaduTest.php`

**Interfaces:**
- Produces: every `rekapCbt()` row gains `kkm:?int` and `tuntas:?bool`.
- Later tasks read `$row['kkm']` and `$row['tuntas']`.

- [ ] **Step 1: Add failing assertions**

In `tests/Feature/RiwayatTerpaduTest.php`, inside the existing test `rata-rata nilai tugas dan skor ujian dihitung`, add:

```php
expect($tahunPertama['cbt'][0]['kkm'])->toBe(75)
    ->and($tahunPertama['cbt'][0]['tuntas'])->toBeFalse()
    ->and($tahunKedua['cbt'][0]['kkm'])->toBe(75)
    ->and($tahunKedua['cbt'][0]['tuntas'])->toBeTrue();
```

Also add to the existing test `siswa melihat riwayat sendiri`:

```php
$respons->assertSee('Di bawah KKM');
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test --compact --filter='RiwayatTerpaduTest'`

Expected: FAIL with undefined array key `kkm` and a missing badge.

- [ ] **Step 3: Implement the row fields**

In `RiwayatSiswa::rekapCbt()`, after `$terlihat = $terbaik ?? $sesiGrup->last();`, add:

```php
$kkm = $terlihat->exam?->mataPelajaran?->kkm;
$kkm = $kkm === null ? null : (int) $kkm;
```

Add to the returned array, next to `menungguKoreksi`:

```php
'kkm' => $kkm,
'tuntas' => $terbaik?->score !== null && $kkm !== null
    ? (float) $terbaik->score >= $kkm
    : null,
```

Update the method's `@return` docblock shape to include `kkm:?int` and `tuntas:?bool`.

- [ ] **Step 4: Run the test**

Run: `php artisan test --compact --filter='RiwayatTerpaduTest'`

Expected: the data assertions pass; the page badge still fails until Task 5. That is expected at this point. To keep this task independently green, run only the aggregation test for now:

Run: `php artisan test --compact --filter='rata-rata nilai tugas dan skor ujian dihitung'`

Expected: PASS.

- [ ] **Step 5: No commit**

---

### Task 4: KKM on the teacher results page and CSV

**Files:**
- Modify: `resources/views/admin/cbt/results/index.blade.php`
- Modify: `app/Http/Controllers/Admin/Cbt/ExamResultController.php`
- Modify: `tests/Feature/CbtValidationTampilanTest.php`
- Modify: `tests/Feature/CbtApiTest.php`

**Interfaces:**
- Consumes: `exam.mataPelajaran.kkm`.
- Produces: CSV header `Ketuntasan` and values `Tuntas` / `Belum tuntas` / blank.

- [ ] **Step 1: Add failing tests**

Append to `tests/Feature/CbtValidationTampilanTest.php`:

```php
test('hasil ujian menandai skor di bawah KKM', function () {
    $exam = buatExamTampilanUji(['status' => 'published']);
    $sesi = buatSesiSiswaTampilanUji($exam);
    $sesi->update(['score' => 60, 'finished_at' => now()]);

    $this->actingAs(superAdmin())
        ->get(route('admin.cbt.results.index', $exam))
        ->assertOk()
        ->assertSee('KKM 75')
        ->assertSee('Di bawah KKM');
});

test('sesi menunggu koreksi tidak diberi badge KKM', function () {
    $exam = buatExamTampilanUji();
    $sesi = buatSesiSiswaTampilanUji($exam);
    $esai = ExamQuestion::create([
        'exam_id' => $exam->id,
        'question_text' => 'Uraian',
        'type' => 'essay',
        'score' => 10,
        'order' => 1,
    ]);
    ExamAnswer::create([
        'exam_session_id' => $sesi->id,
        'exam_question_id' => $esai->id,
        'answer' => ['text' => 'Jawaban'],
        'answered_at' => now(),
    ]);

    $html = $this->actingAs(superAdmin())
        ->get(route('admin.cbt.results.index', $exam))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Menunggu koreksi')
        ->and($html)->not->toContain('Di bawah KKM');
});
```

Append to `tests/Feature/CbtApiTest.php`:

```php
test('export hasil memuat ketuntasan KKM', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super-admin');
    [$exam] = buatExamApi();
    $exam->mataPelajaran->update(['kkm' => 75]);

    ExamSession::factory()->selesai(60)->create(['exam_id' => $exam->id]);
    ExamSession::factory()->selesai(75)->create(['exam_id' => $exam->id]);
    ExamSession::factory()->selesai(90)->create(['exam_id' => $exam->id]);

    $response = $this->actingAs($admin)->get(route('admin.cbt.results.export', $exam));
    $response->assertOk();

    expect($response->streamedContent())
        ->toContain('Ketuntasan')
        ->toContain('Belum tuntas')
        ->toContain('Tuntas');
});
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact --filter='hasil ujian menandai skor di bawah KKM|sesi menunggu koreksi tidak diberi badge KKM|export hasil memuat ketuntasan KKM'`

Expected: FAIL — no KKM text, no `Ketuntasan` column.

- [ ] **Step 3: Implement the results view**

In `resources/views/admin/cbt/results/index.blade.php`, after `@php $cellGagal = old('answer_id'); @endphp`, add:

```blade
@php $kkm = $exam->mataPelajaran?->kkm; @endphp
```

In the page subtitle, append:

```blade
• KKM {{ $kkm ?? 75 }}
```

so the line reads:

```blade
<p class="page-subtitle">{{ $exam->mataPelajaran->nama ?? '-' }} • {{ $exam->rombel->kelas->nama_kelas ?? '-' }} • {{ $exam->questions->count() }} soal • KKM {{ $kkm ?? 75 }}</p>
```

In the score cell, replace the score branch:

```blade
@if($s->score !== null)
  {{ $s->score }}
  @if($kkm !== null && (float) $s->score < $kkm)
    <span class="badge-nexus badge-danger ms-1">Di bawah KKM</span>
  @endif
@elseif($menungguKoreksi)
```

- [ ] **Step 4: Implement the CSV column**

In `ExamResultController@export`, change the exam load to include the subject:

```php
$exam->load(['questions', 'mataPelajaran']);
$kkm = $exam->mataPelajaran?->kkm;
```

Change the header to:

```php
$head = ['Nama', 'NIS', 'Status', 'Skor (0-100)', 'Ketuntasan', 'Pelanggaran', 'Selesai'];
```

In the row loop, before `$row`:

```php
$ketuntasan = $s->score === null || $kkm === null
    ? ''
    : ((float) $s->score >= $kkm ? 'Tuntas' : 'Belum tuntas');
```

Change the row to:

```php
$row = [$s->user->name ?? '-', $s->user->username ?? '-', $s->status, $s->score ?? '', $ketuntasan, $s->violation_count, $s->finished_at];
```

- [ ] **Step 5: Run the tests**

Run: `php artisan test --compact --filter='hasil ujian menandai skor di bawah KKM|sesi menunggu koreksi tidak diberi badge KKM|export hasil memuat ketuntasan KKM|CBTAdminTest'`

Expected: PASS.

- [ ] **Step 6: No commit**

---

### Task 5: KKM on student/parent dashboards and the shared history view

**Files:**
- Modify: `app/Http/Controllers/Siswa/DashboardController.php`
- Modify: `app/Http/Controllers/Ortu/DashboardController.php`
- Modify: `resources/views/components/partials/riwayat-terpadu.blade.php`
- Modify: `resources/views/siswa/dashboard.blade.php`
- Modify: `resources/views/ortu/dashboard.blade.php`
- Modify: `tests/Feature/RiwayatTerpaduTest.php`
- Modify: `tests/Feature/DashboardOrtuTest.php`
- Modify: `tests/Feature/DashboardSiswaTest.php`

**Interfaces:**
- Consumes: `RiwayatSiswa` rows' `kkm` and `tuntas`.
- Produces: `nilaiCbtTerakhir()` returns `kkm:?int` and `tuntas:?bool` in both dashboards.

- [ ] **Step 1: Add failing display tests**

In `tests/Feature/RiwayatTerpaduTest.php`, the assertion `$respons->assertSee('Di bawah KKM');` added in Task 3 should now be expected to pass.

In `tests/Feature/DashboardOrtuTest.php`, inside the existing test `nilai CBT dilabeli terakhir, bukan nilai rapor`, add:

```php
->assertSee('Di bawah KKM');
```

In `tests/Feature/DashboardSiswaTest.php`, add:

```php
test('nilai CBT di bawah KKM ditandai di dashboard', function () {
    [$user, $siswa] = siswaDasbor();
    $rombel = Rombel::whereHas('kelas', fn ($q) => $q->where('nama_kelas', '7A'))
        ->where('tahun_ajaran_id', $siswa->tahun_ajaran_id)
        ->firstOrFail();
    $mapel = MataPelajaran::factory()->create(['kkm' => 75]);

    $admin = User::factory()->create();
    $admin->assignRole('super-admin');

    $exam = Exam::create([
        'rombel_id' => $rombel->id,
        'mata_pelajaran_id' => $mapel->id,
        'name' => 'Ujian KKM',
        'duration_minutes' => 60,
        'max_violation_count' => 3,
        'status' => 'published',
        'created_by' => $admin->id,
    ]);

    $token = ExamToken::create([
        'exam_id' => $exam->id,
        'token' => 'KKM-'.uniqid(),
        'active_from' => now()->subHour(),
        'active_until' => now()->addHour(),
        'created_by' => $admin->id,
    ]);

    ExamSession::create([
        'exam_id' => $exam->id,
        'exam_token_id' => $token->id,
        'user_id' => $user->id,
        'started_at' => now()->subHour(),
        'expected_end_at' => now()->addHour(),
        'finished_at' => now(),
        'status' => 'finished',
        'score' => 60,
    ]);

    $this->actingAs($user)
        ->get(route('siswa.dashboard'))
        ->assertOk()
        ->assertSee('Nilai CBT Terakhir')
        ->assertSee('Di bawah KKM');
});
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact --filter='siswa melihat riwayat sendiri|nilai CBT dilabeli terakhir|nilai CBT di bawah KKM ditandai di dashboard'`

Expected: FAIL — no `Di bawah KKM` in the history view, parent dashboard, or student dashboard.

- [ ] **Step 3: Plumb the fields through both dashboards**

In `Siswa\DashboardController::nilaiCbtTerakhir()`, add to the returned array:

```php
'kkm' => $hasil['kkm'] ?? null,
'tuntas' => $hasil['tuntas'] ?? null,
```

Update the method's `@return` shape to:

```php
@return array{ujian: string, mapel: ?string, skor: float, persen: int, kkm: ?int, tuntas: ?bool}|null
```

In `Ortu\DashboardController::nilaiCbtTerakhir()`, change the eager load to:

```php
$sesi = ExamSession::with('exam.mataPelajaran')
```

Inside the loop, before assigning `$hasil[...]`:

```php
$kkm = $s->exam?->mataPelajaran?->kkm;
$kkm = $kkm === null ? null : (int) $kkm;
```

Change the assignment to:

```php
$hasil[(int) $s->user_id] ??= [
    'skor' => (float) $s->score,
    'nama' => $s->exam?->name ?? 'Ujian',
    'kkm' => $kkm,
    'tuntas' => $kkm !== null ? (float) $s->score >= $kkm : null,
];
```

Update the method's `@return` shape to include `kkm:?int` and `tuntas:?bool`.

- [ ] **Step 4: Render the badges**

In `resources/views/components/partials/riwayat-terpadu.blade.php`, replace the score cell with:

```blade
<td>
    {{ $u['skor'] === null ? '—' : $u['skor'] }}
    @if(($u['tuntas'] ?? null) === false)
        <span class="badge-nexus badge-danger ms-1">Di bawah KKM</span>
    @endif
</td>
```

In `resources/views/siswa/dashboard.blade.php`, inside `@if ($nilaiCbt)` in the CBT stat card, add after the exam name:

```blade
@if(($nilaiCbt['tuntas'] ?? null) === false)
    <span class="badge-nexus badge-danger ms-1">Di bawah KKM</span>
@endif
```

In `resources/views/ortu/dashboard.blade.php`, after the last-CBT score:

```blade
@if($cbt && $cbt['tuntas'] === false)
    <span class="badge-nexus badge-danger ms-1">Di bawah KKM</span>
@endif
```

- [ ] **Step 5: Run the display tests**

Run: `php artisan test --compact --filter='RiwayatTerpaduTest|DashboardOrtuTest|DashboardSiswaTest'`

Expected: PASS.

- [ ] **Step 6: No commit**

---

### Task 6: Format and full verification

**Files:**
- No new files.

- [ ] **Step 1: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

Expected: `{"tool":"pint","result":"passed"}`.

- [ ] **Step 2: Run the focused CBT, riwayat, and dashboard suites**

Run:

```bash
php artisan test --compact --filter='Cbt|Riwayat|Dashboard'
```

Expected: PASS with zero failures.

- [ ] **Step 3: Run the full suite with the larger memory limit**

Run:

```bash
php -d memory_limit=512M vendor/bin/pest --compact
```

Expected: all tests pass.

- [ ] **Step 4: Check the diff for whitespace errors**

Run: `git diff --check`

Expected: no output.

- [ ] **Step 5: No commit**

Leave the working tree uncommitted. Report the changed files, the test totals, and the two operational notes:
- Existing published/archived exams are now locked; to edit their questions, a teacher must return them to draft, and that is only possible while no session exists.
- No migration or recalculating command is needed for KKM; it is computed on read.
