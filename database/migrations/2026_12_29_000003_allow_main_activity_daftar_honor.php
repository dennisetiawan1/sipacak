<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $column = collect(Schema::getColumns('daftar_honor'))
            ->firstWhere('name', 'sub_kegiatan_id');

        if ($column && ! $column['nullable']) {
            Schema::table('daftar_honor', function (Blueprint $table) {
                $table->unsignedBigInteger('sub_kegiatan_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::table('daftar_honor')->whereNull('sub_kegiatan_id')->exists()) {
            throw new RuntimeException(
                'Cannot make daftar_honor.sub_kegiatan_id required while main activity honor records exist.'
            );
        }

        Schema::table('daftar_honor', function (Blueprint $table) {
            $table->unsignedBigInteger('sub_kegiatan_id')->nullable(false)->change();
        });
    }
};
