<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('daftar_honor', function (Blueprint $table) {
            $table->string('pembuat_daftar', 150)->nullable();
            $table->string('pembuat_daftar_nip', 30)->nullable();
    
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daftar_honor', function (Blueprint $table) {
            $table->dropColumn([
                'pembuat_daftar',
                'pembuat_daftar_nip'
            ]);
        });
    }
};