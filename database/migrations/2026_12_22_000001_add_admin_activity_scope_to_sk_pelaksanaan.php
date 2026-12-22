<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sk_pelaksanaan', function (Blueprint $table) {
            $table->foreignId('kegiatan_id')->nullable()->after('periode_tahunan_id')->constrained('kegiatan')->cascadeOnDelete();
            $table->foreignId('template_sk_id')->nullable()->after('kegiatan_id')->constrained('sk_pelaksanaan')->nullOnDelete();
            $table->index(['kegiatan_id', 'periode_tahunan_id']);
        });
    }

    public function down(): void
    {
        Schema::table('sk_pelaksanaan', function (Blueprint $table) {
            $table->dropIndex(['kegiatan_id', 'periode_tahunan_id']);
            $table->dropConstrainedForeignId('template_sk_id');
            $table->dropConstrainedForeignId('kegiatan_id');
        });
    }
};
