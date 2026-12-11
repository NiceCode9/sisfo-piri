<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tautkan pembina ke guru atau ke akun pelatih luar. Teks `pembina`
     * tetap dipertahankan untuk kompatibilitas dan pembina manual.
     */
    public function up(): void
    {
        Schema::table('ekstrakurikulers', function (Blueprint $table) {
            $table->foreignId('pembina_guru_id')->nullable()->after('pembina')
                ->constrained('gurus')->onDelete('set null');
            $table->foreignId('pembina_user_id')->nullable()->after('pembina_guru_id')
                ->constrained('users')->onDelete('set null');
        });

        $guruByNama = DB::table('gurus')
            ->where('is_aktif', true)
            ->select('id', 'nama')
            ->get()
            ->groupBy('nama')
            ->filter(fn ($group) => $group->count() === 1)
            ->map(fn ($group) => $group->first()->id);

        foreach (DB::table('ekstrakurikulers')->whereNotNull('pembina')->get() as $ekskul) {
            if (isset($guruByNama[$ekskul->pembina])) {
                DB::table('ekstrakurikulers')
                    ->where('id', $ekskul->id)
                    ->update(['pembina_guru_id' => $guruByNama[$ekskul->pembina]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('ekstrakurikulers', function (Blueprint $table) {
            $table->dropForeign(['pembina_user_id']);
            $table->dropForeign(['pembina_guru_id']);
            $table->dropColumn(['pembina_user_id', 'pembina_guru_id']);
        });
    }
};
