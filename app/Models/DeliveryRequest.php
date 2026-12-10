<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryRequest extends Model
{
    protected $fillable = [
        'tracking_code',
        'status',
        'pickup_city',
        'pickup_address',
        'dropoff_city',
        'dropoff_address',
        'item_type',
        'quantity',
        'size_description',
        'weight_kg',
        'photo_path',
        'stairs',
        'loading_help',
        'waiting_minutes',
        'scheduled_date',
        'time_slot',
        'recipient_name',
        'recipient_phone',
        'cash_on_delivery',
        'cod_amount',
        'notes',
        'min_price',
        'max_price',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'stairs' => 'boolean',
            'loading_help' => 'boolean',
            'cash_on_delivery' => 'boolean',
            'min_price' => 'decimal:2',
            'max_price' => 'decimal:2',
            'cod_amount' => 'decimal:2',
            'weight_kg' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'tracking_code';
    }
}
