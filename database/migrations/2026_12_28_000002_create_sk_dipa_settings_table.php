<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sk_dipa_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun_anggaran')->unique();
            $table->string('nomor_dipa',150);
            $table->date('tanggal_pengesahan_dipa')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('sk_dipa_settings'); }
};
