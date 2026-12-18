<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['super_admin', 'admin', 'petugas'])->default('petugas')->change();
            $table->boolean('onboarding_required')->default(false)->after('role');
            $table->boolean('must_change_password')->default(false)->after('onboarding_required');
            $table->timestamp('profile_completed_at')->nullable()->after('must_change_password');
        });

        Schema::table('petugas', function (Blueprint $table) {
            $table->string('nomor_whatsapp', 25)->nullable()->change();
            $table->string('sobat_id', 40)->nullable()->after('nama_lengkap')->index();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'super_admin')->exists()) {
            throw new RuntimeException('Tidak dapat rollback selama akun Super Admin masih ada. Ubah atau hapus akun Super Admin terlebih dahulu.');
        }

        Schema::table('petugas', function (Blueprint $table) {
            $table->dropIndex(['sobat_id']);
            $table->dropColumn('sobat_id');
            // nomor_whatsapp tetap nullable agar profil import yang belum onboarding tidak menyebabkan rollback gagal.
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['onboarding_required', 'must_change_password', 'profile_completed_at']);
            $table->enum('role', ['admin', 'petugas'])->default('petugas')->change();
        });
    }
};
