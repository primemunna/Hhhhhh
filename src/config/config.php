<?php
// src/Config/config.php

return [
    'app_name' => getenv('APP_NAME') ?: 'UPI Merchant APIs',
    'app_secret' => getenv('APP_SECRET') ?: 'uma_super_secret_signing_key_2026_change_in_prod',
    'base_url' => getenv('APP_URL') ?: '',

    // Admin Credentials (override via Vercel Environment Variables in production)
    'admin' => [
        'email' => getenv('ADMIN_EMAIL') ?: 'pmirajmolla786@gmail.com',
        'password' => getenv('ADMIN_PASSWORD') ?: '78723',
    ],

    // Firebase Realtime Database (REST API)
    'firebase' => [
        'db_url' => rtrim(getenv('FIREBASE_DB_URL') ?: '', '/'),
        'db_secret' => getenv('FIREBASE_DB_SECRET') ?: '',
    ],

    // ZorvPay Auto Payment Gateway
    'zorvpay' => [
        'base_url' => rtrim(getenv('ZORVPAY_BASE_URL') ?: 'https://zorvpay.onrender.com', '/'),
        'api_key' => getenv('ZORVPAY_API_KEY') ?: 'zp_live_4deac97fe91b98f464adb2a0cfaacfff3a8b653a',
        'webhook_secret' => getenv('ZORVPAY_WEBHOOK_SECRET') ?: 'zp_whsec_30568570392ea90313bff98dda24d6bdc1f7',
    ],
];
