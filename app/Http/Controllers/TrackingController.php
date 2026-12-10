<?php

namespace App\Http\Controllers;

use App\Models\DeliveryRequest;
use Illuminate\Contracts\View\View;

class TrackingController extends Controller
{
    public function show(DeliveryRequest $deliveryRequest): View
    {
        return view('tracking.show', [
            'deliveryRequest' => $deliveryRequest,
            'statuses' => [
                'received' => __('Request received'),
                'confirmed' => __('Confirmed by our team'),
                'picked_up' => __('Picked up'),
                'on_the_way' => __('On the way'),
                'delivered' => __('Delivered'),
            ],
        ]);
    }
}
