<?php

use Laravel\Fortify\Features;

/*
| Fortify HANYA dipakai untuk login panel admin (sesi web).
| Aplikasi Flutter tetap memakai token Sanctum lewat routes/api.php.
*/

return [

    'guard' => 'web',

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    'lowercase_usernames' => true,

    // Tujuan setelah login berhasil.
    'home' => '/admin',

    // Semua rute Fortify berada di bawah /admin, misalnya /admin/login.
    'prefix' => 'admin',

    'domain' => null,

    'middleware' => ['web'],

    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
    ],

    'views' => true,

    'features' => [
        // Features::registration() SENGAJA DIMATIKAN:
        // pendaftaran hanya lewat API (POST /api/v1/auth/register) karena foto wajib.
        // Features::resetPasswords() bisa diaktifkan nanti setelah email (SMTP) diatur.
        Features::updatePasswords(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],

];
