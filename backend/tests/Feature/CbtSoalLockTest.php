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
    $bank = QuestionBank::factory()->create([
        'mata_pelajaran_id' => $exam->mata_pelajaran_id,
        'created_by' => $exam->created_by,
    ]);

    // Kartu salin-bank hanya merender form kalau bank punya soal.
    ExamQuestion::factory()->milikBank($bank->id)->create();

    return $bank;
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

test('halaman ujian terkunci menyembunyikan form soal', function () {
    $admin = adminKunci();
    $exam = Exam::factory()->create();
    $bank = bankKunci($exam);
    $soal = ExamQuestion::factory()->milikUjian($exam->id)->create();

    $this->actingAs($admin)
        ->get(route('admin.cbt.exams.show', $exam))
        ->assertOk()
        ->assertSee('Soal terkunci')
        ->assertSee('Terkunci')
        ->assertDontSee(route('admin.cbt.exams.questions.store', $exam), escape: false)
        ->assertDontSee(route('admin.cbt.questions.destroy', $soal), escape: false)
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
