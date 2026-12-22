<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('daftar_honor', function (Blueprint $table) {
            $table->year('tahun_anggaran')->nullable()->after('sub_kegiatan_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daftar_honor', function (Blueprint $table) {
            $table->dropColumn('tahun_anggaran');
        });
    }
};