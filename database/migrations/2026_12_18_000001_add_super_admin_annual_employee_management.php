<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('petugas', function (Blueprint $table) {
            if (!Schema::hasColumn('petugas', 'pangkat')) $table->string('pangkat', 120)->nullable();
            if (!Schema::hasColumn('petugas', 'golongan')) $table->string('golongan', 10)->nullable();
        });

        Schema::create('pegawai_data_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petugas_id')->constrained('petugas')->cascadeOnDelete();
            $table->string('nama_pegawai', 180)->nullable();
            $table->string('field', 80);
            $table->text('nilai_sebelum')->nullable();
            $table->text('nilai_sesudah')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['petugas_id', 'created_at']);
        });

        Schema::create('pengaturan_administrasi_tahunan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_tahunan_id')->unique()->constrained('periode_tahunan')->cascadeOnDelete();
            $table->string('nama_tim_anggaran', 255)->nullable();
            $table->foreignId('kpa_petugas_id')->nullable()->constrained('petugas')->nullOnDelete();
            $table->foreignId('ppk_petugas_id')->nullable()->constrained('petugas')->nullOnDelete();
            $table->foreignId('bendahara_petugas_id')->nullable()->constrained('petugas')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_administrasi_tahunan');
        Schema::dropIfExists('pegawai_data_histories');
        Schema::table('petugas', function (Blueprint $table) {
            if (Schema::hasColumn('petugas', 'golongan')) $table->dropColumn('golongan');
            if (Schema::hasColumn('petugas', 'pangkat')) $table->dropColumn('pangkat');
        });
    }
};
