<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateSipacakSuperAdmin extends Command
{
    protected $signature = 'sipacak:make-super-admin {email} {name}';
    protected $description = 'Membuat akun Super Admin SIPACAK secara eksplisit dan aman';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('Email sudah digunakan. Command ini tidak mengubah atau mempromosikan akun yang sudah ada.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Password Super Admin (minimal 12 karakter)');
        if (strlen($password) < 12) {
            $this->error('Password minimal 12 karakter.');
            return self::FAILURE;
        }
        $confirmation = (string) $this->secret('Ulangi password');
        if (! hash_equals($password, $confirmation)) {
            $this->error('Konfirmasi password tidak sama.');
            return self::FAILURE;
        }

        $base = Str::lower(preg_replace('/[^a-z0-9._-]/i', '', Str::before($email, '@'))) ?: 'superadmin';
        $username = Str::limit($base, 70, '');
        $suffix = 1;
        while (User::where('username', $username)->exists()) {
            $tail = (string) $suffix++;
            $username = Str::limit($base, 79 - strlen($tail), '').$tail;
        }

        User::create([
            'name' => $this->argument('name'),
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'super_admin',
            'email_verified_at' => now(),
            'onboarding_required' => false,
            'must_change_password' => false,
        ]);

        $this->info('Super Admin berhasil dibuat.');
        $this->line('Username: '.$username);
        $this->line('Email: '.$email);
        return self::SUCCESS;
    }
}
