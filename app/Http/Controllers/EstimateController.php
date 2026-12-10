<?php

namespace App\Http\Controllers;

use App\Models\RoutePrice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EstimateController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_city' => ['required', 'string', Rule::in(config('transport.cities'))],
            'to_city' => ['required', 'string', Rule::in(config('transport.cities'))],
        ], [
            'required' => __('The :attribute field is required.'),
            'string' => __('The :attribute must be a string.'),
            'in' => __('The selected :attribute is invalid.'),
        ], [
            'from_city' => __('Pickup city field'),
            'to_city' => __('Drop-off city field'),
        ]);

        $routePrice = RoutePrice::query()
            ->where('from_city', $validated['from_city'])
            ->where('to_city', $validated['to_city'])
            ->first();

        if ($routePrice === null) {
            return response()->json([
                'available' => false,
                'message' => __('This route needs a custom quote.'),
            ]);
        }

        return response()->json([
            'available' => true,
            'min_price' => (int) $routePrice->min_price,
            'max_price' => (int) $routePrice->max_price,
            'currency' => config('transport.currency'),
            'note' => __('Estimate, confirmed by our team.'),
        ]);
    }
}
