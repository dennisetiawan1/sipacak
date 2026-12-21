<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sk_pelaksanaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_tahunan_id')->constrained('periode_tahunan')->cascadeOnDelete();
            $table->string('nomor_sk',100);
            $table->unsignedSmallInteger('tahun_sk');
            $table->string('nama_kegiatan',255);
            $table->unsignedSmallInteger('tahun_anggaran');
            $table->string('tim_pelaksana',255)->nullable();
            $table->text('menimbang')->nullable();
            $table->json('dasar_hukum')->nullable();
            $table->string('nomor_dipa',150)->nullable();
            $table->unsignedSmallInteger('tahun_dipa')->nullable();
            $table->date('tanggal_pengesahan_dipa')->nullable();
            $table->text('menetapkan')->nullable();
            $table->json('diktum')->nullable();
            $table->text('pembiayaan')->nullable();
            $table->decimal('honor',16,2)->nullable();
            $table->string('satuan_honor',150)->nullable();
            $table->date('tanggal_mulai_berlaku')->nullable();
            $table->string('tempat_penetapan',150)->nullable();
            $table->date('tanggal_penetapan')->nullable();
            $table->string('nama_kepala_bps',180)->nullable();
            $table->json('lampiran_meta')->nullable();
            $table->timestamps();
            $table->index(['periode_tahunan_id','tahun_anggaran']);
        });
        Schema::create('sk_pelaksanaan_petugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sk_pelaksanaan_id')->constrained('sk_pelaksanaan')->cascadeOnDelete();
            $table->foreignId('petugas_id')->nullable()->constrained('petugas')->nullOnDelete();
            $table->string('nama',180);
            $table->string('jabatan',180)->nullable();
            $table->string('nip_golongan',120)->nullable();
            $table->string('ditetapkan_sebagai',180)->nullable();
            $table->string('periode_kegiatan',180)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->index(['sk_pelaksanaan_id','urutan']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('sk_pelaksanaan_petugas');
        Schema::dropIfExists('sk_pelaksanaan');
    }
};
