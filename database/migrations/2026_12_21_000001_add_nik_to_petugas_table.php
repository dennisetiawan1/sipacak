<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('petugas', 'nik')) {
            Schema::table('petugas', function (Blueprint $table) { $table->string('nik', 20)->nullable()->after('nip'); });
        }
    }
    public function down(): void {
        if (Schema::hasColumn('petugas', 'nik')) Schema::table('petugas', function (Blueprint $table) { $table->dropColumn('nik'); });
    }
};
