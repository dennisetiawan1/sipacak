<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kegiatan', 'mode_pengelolaan')) {
            Schema::table('kegiatan', function (Blueprint $table) {
                $table->string('mode_pengelolaan', 20)
                    ->default('langsung')
                    ->after('has_sub_kegiatan');
            });
        }

        DB::table('kegiatan')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('sub_kegiatan')
                    ->whereColumn('sub_kegiatan.kegiatan_id', 'kegiatan.id');
            })
            ->update(['mode_pengelolaan' => 'sub']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('kegiatan', 'mode_pengelolaan')) {
            Schema::table('kegiatan', function (Blueprint $table) {
                $table->dropColumn('mode_pengelolaan');
            });
        }
    }
};
