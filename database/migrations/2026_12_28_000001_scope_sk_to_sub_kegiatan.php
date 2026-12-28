<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sk_pelaksanaan', function (Blueprint $table) {
            $table->foreignId('sub_kegiatan_id')->nullable()->after('kegiatan_id')
                ->constrained('sub_kegiatan')->cascadeOnDelete();
            $table->string('status',20)->default('draft')->after('nama_kegiatan');
            $table->index(['sub_kegiatan_id','status']);
            $table->unique('sub_kegiatan_id');
        });
    }

    public function down(): void
    {
        Schema::table('sk_pelaksanaan', function (Blueprint $table) {
            $table->dropUnique(['sub_kegiatan_id']);
            $table->dropIndex(['sub_kegiatan_id','status']);
            $table->dropConstrainedForeignId('sub_kegiatan_id');
            $table->dropColumn('status');
        });
    }
};
