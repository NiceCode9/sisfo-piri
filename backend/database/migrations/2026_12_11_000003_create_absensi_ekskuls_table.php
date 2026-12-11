<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kehadiran per anggota per tanggal pertemuan ekstrakurikuler.
     * Konteks uniknya pendaftaran, bukan siswa semata, supaya siswa
     * di dua ekstrakurikuler pada tanggal yang sama tidak tertimpa.
     */
    public function up(): void
    {
        Schema::create('absensi_ekskuls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_ekskul_id')->constrained('pendaftaran_ekskuls')->onDelete('cascade');
            $table->date('tanggal');
            $table->enum('status', ['hadir', 'sakit', 'izin', 'alpa'])->default('hadir');
            $table->text('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->unique(['pendaftaran_ekskul_id', 'tanggal']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_ekskuls');
    }
};
