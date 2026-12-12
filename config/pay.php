<?php

return [
    'base_url' => env('PAY_BASE_URL', 'https://pay.bytelayer.com'),

    // Shown once in the pay dashboard (Client Apps) when the app is created.
    'key' => env('PAY_KEY'),
    'secret' => env('PAY_SECRET'),

    // Seconds. Creating a payment waits for the gateway, so keep it above 20.
    'timeout' => env('PAY_TIMEOUT', 30),
];
