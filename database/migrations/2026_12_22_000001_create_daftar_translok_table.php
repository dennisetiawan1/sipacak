<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('daftar_translok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->cascadeOnDelete();
            $table->foreignId('sub_kegiatan_id')->unique()->constrained('sub_kegiatan')->cascadeOnDelete();
            $table->string('nama_daftar')->nullable();
            $table->year('tahun_anggaran')->nullable();
            $table->string('program')->nullable(); $table->string('aktivitas')->nullable();
            $table->string('kro')->nullable(); $table->string('ro')->nullable();
            $table->string('komponen')->nullable(); $table->string('sub_komponen')->nullable();
            $table->string('akun')->nullable(); $table->string('uraian')->nullable();
            $table->string('keterangan')->nullable(); $table->decimal('pph21',15,2)->default(0);
            $table->string('kota',100)->nullable(); $table->date('tanggal_dokumen')->nullable();
            $table->string('bulan_lunas',40)->nullable();
            $table->string('ppk_nama',150)->nullable(); $table->string('ppk_nip',30)->nullable();
            $table->string('bendahara_nama',150)->nullable(); $table->string('bendahara_nip',30)->nullable();
            $table->string('pembuat_daftar',150)->nullable(); $table->string('pembuat_daftar_nip',30)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('daftar_translok'); }
};
