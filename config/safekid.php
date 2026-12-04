<?php

return [
    // Akun admin awal, dibuat oleh: php artisan db:seed --class=AdminSeeder
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
