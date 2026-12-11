<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu baris keanggotaan siswa pada satu ekstrakurikuler dalam satu
     * tahun ajaran. Absensi dan nilai ekskul menempel pada baris ini.
     */
    public function up(): void
    {
        Schema::create('pendaftaran_ekskuls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ekstrakurikuler_id')->constrained('ekstrakurikulers')->onDelete('cascade');
            $table->foreignId('siswa_id')->constrained('siswas')->onDelete('cascade');
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->onDelete('cascade');
            $table->enum('status', ['menunggu', 'diterima', 'ditolak', 'keluar'])->default('menunggu');
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('disetujui_pada')->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->timestamps();
            $table->unique(['ekstrakurikuler_id', 'siswa_id', 'tahun_ajaran_id'], 'pendaftaran_ekskul_unik');
            $table->index(['ekstrakurikuler_id', 'status', 'tahun_ajaran_id'], 'pendaftaran_ekskul_status_tahun_idx');
            $table->index(['siswa_id', 'tahun_ajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_ekskuls');
    }
};
