<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('administrasi_perjanjian', function (Blueprint $t) {
            // null = perjanjian level kegiatan
            $t->foreignId('sub_kegiatan_id')->nullable()->after('kegiatan_id')
                ->constrained('sub_kegiatan')->cascadeOnDelete();
            $t->unique(['kegiatan_id', 'sub_kegiatan_id'], 'adm_perjanjian_kegiatan_sub_unique');
        });

        // Dipisah: unique lama baru boleh dihapus setelah index baru ada (dibutuhkan foreign key kegiatan_id).
        Schema::table('administrasi_perjanjian', function (Blueprint $t) {
            $t->dropUnique('administrasi_perjanjian_kegiatan_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('administrasi_perjanjian', function (Blueprint $t) {
            $t->unique('kegiatan_id');
        });

        Schema::table('administrasi_perjanjian', function (Blueprint $t) {
            $t->dropUnique('adm_perjanjian_kegiatan_sub_unique');
            $t->dropConstrainedForeignId('sub_kegiatan_id');
        });
    }
};