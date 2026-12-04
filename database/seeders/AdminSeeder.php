<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * php artisan db:seed --class=AdminSeeder
 * Isi ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD di .env terlebih dahulu.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        if (! $email) {
            $this->command->error('ADMIN_EMAIL belum diisi di .env');

            return;
        }

        $password = env('ADMIN_PASSWORD');
        $generated = false;
        if (! $password) {
            $password = Str::password(16);
            $generated = true;
        }

        User::updateOrCreate(
            ['email' => strtolower($email)],
            [
                'name' => env('ADMIN_NAME', 'Administrator'),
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
