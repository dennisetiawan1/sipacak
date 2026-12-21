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
        Schema::create('daftar_honor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->cascadeOnDelete();
            $table->foreignId('sub_kegiatan_id')->unique()->constrained('sub_kegiatan')->cascadeOnDelete();

            // Kop anggaran (teks lengkap dari pilihan dropdown, tercetak persis di dokumen)
            $table->string('program')->nullable();
            $table->string('aktivitas')->nullable();
            $table->string('kro')->nullable();
            $table->string('ro')->nullable();
            $table->string('komponen')->nullable();

            // Isi tabel
            $table->string('uraian')->nullable();      
            $table->string('keterangan')->nullable();
            $table->decimal('pph21', 15, 2)->default(0);

            // Penandatangan
            $table->string('kota', 100)->nullable();
            $table->date('tanggal_dokumen')->nullable();
            $table->string('ppk_nama', 150)->nullable();
            $table->string('ppk_nip', 30)->nullable();
            $table->string('bendahara_nama', 150)->nullable();
            $table->string('bendahara_nip', 30)->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daftar_honor');
    }
};