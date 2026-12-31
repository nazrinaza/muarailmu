<?php

return [
    'legal_name' => 'Muara Ilmu Enterprise',
    'registration' => '202303194161 (JM0988962-D)',
    'email' => env('SHOP_EMAIL'),
    'whatsapp' => env('SHOP_WHATSAPP'), // contoh 60123456789
    'pickup_address' => env('SHOP_PICKUP_ADDRESS'), // kosong = ambil sendiri ditutup
    'hold_minutes' => 30,
    'waitlist_hours' => 24, // masa membayar selepas mendapat tempat daripada senarai menunggu
    'max_quantity' => 10,
    'low_stock' => 5,
    'newsletter_per_hour' => (int) env('NEWSLETTER_PER_HOUR', 100), // mesti di bawah had emel sejam hosting
    'staging' => ['user' => env('STAGING_USER'), 'password' => env('STAGING_PASSWORD')],
];
