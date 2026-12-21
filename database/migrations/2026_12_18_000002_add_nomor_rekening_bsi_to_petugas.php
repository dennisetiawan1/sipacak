<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('petugas', 'nomor_rekening_bsi')) {
            Schema::table('petugas', function (Blueprint $table) {
                $table->string('nomor_rekening_bsi', 25)->nullable()->after('nomor_whatsapp');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('petugas', 'nomor_rekening_bsi')) {
            Schema::table('petugas', function (Blueprint $table) {
                $table->dropColumn('nomor_rekening_bsi');
            });
        }
    }
};
