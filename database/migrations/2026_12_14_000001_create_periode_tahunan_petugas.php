<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('periode_tahunan', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->timestamps();
        });

        Schema::table('petugas', function (Blueprint $table) {
            if (!Schema::hasColumn('petugas', 'nip')) {
                $table->string('nip', 40)->nullable()->unique()->after('sobat_id');
            }
        });

        Schema::create('periode_petugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_tahunan_id')->constrained('periode_tahunan')->cascadeOnDelete();
            $table->foreignId('petugas_id')->constrained('petugas')->cascadeOnDelete();
            $table->enum('jenis_petugas', ['mitra', 'organik_bps']);
            $table->string('identitas_import', 40)->nullable();
            $table->timestamps();
            $table->unique(['periode_tahunan_id', 'petugas_id']);
            $table->index(['periode_tahunan_id', 'jenis_petugas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_petugas');
        Schema::dropIfExists('periode_tahunan');
        Schema::table('petugas', function (Blueprint $table) {
            if (Schema::hasColumn('petugas', 'nip')) $table->dropUnique(['nip']);
            if (Schema::hasColumn('petugas', 'nip')) $table->dropColumn('nip');
        });
    }
};
