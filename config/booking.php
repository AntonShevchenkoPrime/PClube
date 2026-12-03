<?php

return [
    'bundle_price' => 390,
    'timezone' => env('BOOKING_TIMEZONE', 'Europe/Saratov'),
    'durations' => [30 => '30 минут', 60 => '1 час', 120 => '2 часа', 180 => '3 часа', 240 => '4 часа', 300 => '5 часов'],
    'platforms' => [
        'PC' => ['hall' => 'Cyber Arena', 'hourly' => 250, 'places' => 18],
        'PS5' => ['hall' => 'Console Lounge', 'hourly' => 350, 'places' => 8],
        'VR' => ['hall' => 'VR Lab', 'hourly' => 450, 'places' => 6],
    ],
];
