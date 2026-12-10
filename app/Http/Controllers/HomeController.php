<?php

namespace App\Http\Controllers;

use App\Models\RoutePrice;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'cities' => config('transport.cities'),
            'routePrices' => RoutePrice::query()
                ->orderBy('from_city')
                ->orderBy('to_city')
                ->get(['from_city', 'to_city', 'min_price', 'max_price']),
        ]);
    }
}
