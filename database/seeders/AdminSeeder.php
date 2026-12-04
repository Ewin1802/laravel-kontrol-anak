<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * php artisan db:seed --class=AdminSeeder
 * Nilai dibaca dari config/safekid.php (ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD di .env),
 * sehingga tetap bekerja walaupun konfigurasi sudah di-cache.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('safekid.admin.email');
        if (! $email) {
            $this->command->error('ADMIN_EMAIL belum diisi di .env (jalankan php artisan config:cache setelah mengubah .env)');

            return;
        }

        $password = config('safekid.admin.password');
        $generated = false;
        if (! $password) {
            $password = Str::password(16);
            $generated = true;
        }

        User::updateOrCreate(
            ['email' => strtolower($email)],
            [
                'name' => config('safekid.admin.name', 'Administrator'),
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'status' => User::STATUS_ACTIVE,
            ]
        );

        $this->command->info("Admin siap: {$email}");
        if ($generated) {
            $this->command->warn("Kata sandi dibuat otomatis (simpan sekarang): {$password}");
        }
    }
}
