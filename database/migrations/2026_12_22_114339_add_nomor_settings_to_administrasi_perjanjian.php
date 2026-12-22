<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('administrasi_perjanjian', function (Blueprint $t) {
            $t->date('tanggal_perjanjian')->nullable()->after('ganti_rugi');
            $t->string('format_nomor', 100)->nullable()->after('tanggal_perjanjian');
            $t->unsignedInteger('nomor_awal')->default(1)->after('format_nomor');
        });
    }

    public function down(): void
    {
        Schema::table('administrasi_perjanjian', function (Blueprint $t) {
            $t->dropColumn(['tanggal_perjanjian', 'format_nomor', 'nomor_awal']);
        });
    }
};