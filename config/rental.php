<?php

return [
    'company' => [
        'name' => env('RENTAL_COMPANY_NAME', 'Smart Rental Property'),
        'name_km' => env('RENTAL_COMPANY_NAME_KM', 'ប្រព័ន្ធគ្រប់គ្រងអគារបន្ទប់ជួលឆ្លាតវៃ'),
        'phone' => env('RENTAL_COMPANY_PHONE', '012 345 678'),
        'address' => env('RENTAL_COMPANY_ADDRESS', 'Phnom Penh, Cambodia'),
        'currency' => env('RENTAL_CURRENCY', 'USD'),
    ],

    'khqr' => [
        'image_path' => env('KHQR_IMAGE_PATH', 'images/khqr-placeholder.png'),
        'account_name' => env('KHQR_ACCOUNT_NAME', 'SMART RENTAL PROPERTY'),
        'bank_name' => env('KHQR_BANK_NAME', 'ABA Bank (KHQR)'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'bot_username' => env('TELEGRAM_BOT_USERNAME'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'webhook_url' => env('TELEGRAM_WEBHOOK_URL'),
        'admin_chat_id' => env('TELEGRAM_ADMIN_CHAT_ID'),
    ],

    /*
     * Tiered utility rates used when a building selects "tiered" billing.
     * Format: ['up_to' => max_units|null, 'rate' => price_per_unit_in_USD]
     */
    'tiers' => [
        'electricity' => [
            ['up_to' => 50, 'rate' => 0.15],
            ['up_to' => 200, 'rate' => 0.22],
            ['up_to' => null, 'rate' => 0.28],
        ],
        'water' => [
            ['up_to' => 5, 'rate' => 0.40],
            ['up_to' => 15, 'rate' => 0.60],
            ['up_to' => null, 'rate' => 0.85],
        ],
    ],
];
