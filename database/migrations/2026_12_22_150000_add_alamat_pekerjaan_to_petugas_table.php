<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('petugas', function (Blueprint $table) {
            $table->text('alamat')->nullable()->after('nik');
            $table->string('pekerjaan', 150)->nullable()->after('alamat');
        });
    }

    public function down(): void
    {
        Schema::table('petugas', function (Blueprint $table) {
            $table->dropColumn(['alamat', 'pekerjaan']);
        });
    }
};
