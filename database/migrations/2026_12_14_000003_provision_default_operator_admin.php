<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration {
    public function up(): void
    {
        // Do not claim or modify an existing account if either unique identifier is occupied.
        $conflict = DB::table('users')
            ->where('username', 'operatoradmin')
            ->orWhere('email', 'operator.admin@sipacak.local')
            ->exists();

        if ($conflict) {
            return;
        }

        DB::table('users')->insert([
            'name' => 'Operator Admin',
            'username' => 'operatoradmin',
            'email' => 'operator.admin@sipacak.local',
            'password' => Hash::make('SIPACAK#Operator2026!'),
            'role' => 'operator_admin',
            'onboarding_required' => false,
            'must_change_password' => false,
            'profile_completed_at' => null,
            'email_verified_at' => null,
            'remember_token' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Intentionally preserve the provisioned account on rollback.
    }
};
