<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('administrasi_bast', function (Blueprint $table) {
            $table->date('tanggal_bast')->nullable();
            $table->string('format_nomor', 100)->nullable();
            $table->unsignedInteger('nomor_awal')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('administrasi_bast', function (Blueprint $table) {
            $table->dropColumn(['tanggal_bast', 'format_nomor', 'nomor_awal']);
        });
    }
};
