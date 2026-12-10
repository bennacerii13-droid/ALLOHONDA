<?php

namespace Database\Seeders;

use App\Models\RoutePrice;
use Illuminate\Database\Seeder;

class RoutePriceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Illustrative MAD ranges: confirm and update these before accepting live bookings.
        foreach ([
            ['Casablanca', 'Rabat', 650, 850],
            ['Rabat', 'Casablanca', 650, 850],
            ['Casablanca', 'Kenitra', 550, 750],
            ['Kenitra', 'Casablanca', 550, 750],
            ['Rabat', 'Kenitra', 450, 650],
            ['Kenitra', 'Rabat', 450, 650],
            ['Marrakech', 'Casablanca', 900, 1200],
            ['Casablanca', 'Marrakech', 900, 1200],
            ['Fes', 'Rabat', 850, 1100],
            ['Rabat', 'Fes', 850, 1100],
            ['Tangier', 'Rabat', 900, 1200],
            ['Rabat', 'Tangier', 900, 1200],
        ] as [$fromCity, $toCity, $minPrice, $maxPrice]) {
            RoutePrice::query()->updateOrCreate(
                ['from_city' => $fromCity, 'to_city' => $toCity],
                ['min_price' => $minPrice, 'max_price' => $maxPrice],
            );
        }
    }
}
