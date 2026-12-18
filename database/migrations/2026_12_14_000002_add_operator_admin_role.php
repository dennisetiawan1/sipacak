<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Memperluas ENUM tanpa menyentuh baris/akun pengguna yang sudah ada.
        DB::statement("ALTER TABLE users MODIFY role ENUM('super_admin','admin','petugas','operator_admin') NOT NULL DEFAULT 'petugas'");
    }

    public function down(): void
    {
        // Jangan menghapus akun bawaan atau memaksa penghapusan akun saat rollback.
        // Jika masih ada akun Operator Admin, biarkan ENUM tetap kompatibel.
        if (DB::table('users')->where('role', 'operator_admin')->exists()) {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('super_admin','admin','petugas') NOT NULL DEFAULT 'petugas'");
    }
};
