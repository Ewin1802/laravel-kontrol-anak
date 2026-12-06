<?php

return [
    // Akun admin awal, dibuat oleh: php artisan db:seed --class=AdminSeeder
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Kontak dukungan & privasi (ditampilkan di /privasi dan /hapus-akun).
    'support_email' => env('SUPPORT_EMAIL', 'support@zdtech.my.id'),
    // Nama pengembang yang tercantum di Play Console.
    'developer_name' => env('DEVELOPER_NAME', 'ZD Technology'),

    // SafeKid Premium lewat Google Play Billing.
    'google_play' => [
        // applicationId aplikasi Android.
        'package_name' => env('GOOGLE_PLAY_PACKAGE', 'com.kontrolanak.kontrol_anak'),
        // Kunci JSON service account (simpan di luar folder public dan jangan di-commit).
        'service_account' => env('GOOGLE_PLAY_SERVICE_ACCOUNT', storage_path('app/private/google-play-service-account.json')),
        // ID produk langganan yang dijual di Play Console.
        'products' => array_filter(explode(',', env('GOOGLE_PLAY_PRODUCTS', 'safekid_premium_monthly'))),
        // Token rahasia di URL push Pub/Sub (Real-time developer notifications).
        'rtdn_token' => env('GOOGLE_PLAY_RTDN_TOKEN'),
    ],
];
