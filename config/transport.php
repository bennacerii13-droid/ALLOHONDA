<?php

return [
    'brand' => [
        'name' => env('TRANSPORT_BRAND_NAME', 'ALLO HONDA'),
    ],
    'contact' => [
        'phone' => env('TRANSPORT_PHONE', '+212 774446194'),
        'whatsapp' => env('TRANSPORT_WHATSAPP', '212774446194'),
        'email' => env('TRANSPORT_EMAIL', 'hello@allohonda.example'),
    ],
    'currency' => env('TRANSPORT_CURRENCY', 'MAD'),
    'cities' => [
        'Casablanca',
        'Rabat',
        'Marrakech',
        'Fes',
        'Tangier',
        'Kenitra',
    ],
    'stats' => [
        // Starter figures: replace these with verified business numbers before launch.
        'deliveries' => '12,500+',
        'cities' => '6',
        'customers' => '4,800+',
    ],
    'vehicle' => [
        'name' => 'DFSK mini truck',
        'max_load' => '1,000 kg',
        'cargo_size' => '2.7 m × 1.5 m × 1.5 m',
        'ideal_for' => 'Furniture, appliances, shop deliveries and small moves',
    ],
    'extras' => [
        'stairs_fee' => 80,
        'loading_help_fee' => 120,
        'waiting_per_30_minutes' => 50,
    ],
];
