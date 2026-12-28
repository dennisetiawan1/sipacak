<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('administrasi_perjanjian', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kegiatan_id')->unique()->constrained('kegiatan')->cascadeOnDelete();
            $t->string('nama_ppk', 150);
            $t->string('nip_ppk', 30);
            $t->string('jabatan_ppk', 150)->default('Pejabat Pembuat Komitmen');
            $t->string('unit_kerja', 150)->default('Badan Pusat Statistik Kabupaten Ogan Ilir');
            $t->string('alamat_unit_kerja', 255);
            $t->date('tanggal_berakhir');
            $t->unsignedBigInteger('ganti_rugi')->default(0);
            $t->string('file_excel_path')->nullable();
            $t->string('file_excel_original_name')->nullable();
            $t->timestamp('uploaded_at')->nullable();
            $t->timestamps();
        });

        Schema::create('perjanjian_kerja', function (Blueprint $t) {
            $t->id();
            $t->foreignId('administrasi_perjanjian_id')->constrained('administrasi_perjanjian')->cascadeOnDelete();
            $t->foreignId('petugas_id')->constrained('petugas')->cascadeOnDelete();
            $t->string('nomor_perjanjian', 100);
            $t->date('tanggal_perjanjian');
            $t->string('pekerjaan', 150);
            $t->text('alamat');
            $t->json('honor'); // {"<sub_kegiatan_id>": nominal}
            $t->string('file_pdf')->nullable();
            $t->timestamp('generated_at')->nullable();
            $t->timestamps();
            $t->unique(['administrasi_perjanjian_id', 'petugas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perjanjian_kerja');
        Schema::dropIfExists('administrasi_perjanjian');
    }
};