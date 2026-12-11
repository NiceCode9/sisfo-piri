<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Predikat per anggota per semester ekstrakurikuler.
     */
    public function up(): void
    {
        Schema::create('nilai_ekskuls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_ekskul_id')->constrained('pendaftaran_ekskuls')->onDelete('cascade');
            $table->enum('semester', ['ganjil', 'genap']);
            $table->enum('predikat', ['A', 'B', 'C', 'D']);
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->unique(['pendaftaran_ekskul_id', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_ekskuls');
    }
};
