<?php

namespace App\Http\Controllers;

use App\Models\DeliveryRequest;
use App\Models\RoutePrice;
use App\Models\SiteSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DeliveryRequestController extends Controller
{
    public function create(Request $request): View
    {
        return view('requests.create', [
            'cities' => config('transport.cities'),
            'routePrices' => RoutePrice::query()
                ->get(['from_city', 'to_city', 'min_price', 'max_price'])
                ->map(fn (RoutePrice $routePrice): array => [
                    'from_city' => $routePrice->from_city,
                    'to_city' => $routePrice->to_city,
                    'min_price' => (float) $routePrice->min_price,
                    'max_price' => (float) $routePrice->max_price,
                ])
                ->all(),
            'extras' => $this->extras(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cities = config('transport.cities');
        $validated = $request->validate([
            'pickup_city' => ['required', 'string', Rule::in($cities)],
            'pickup_address' => ['required', 'string', 'max:255'],
            'dropoff_city' => ['required', 'string', Rule::in($cities)],
            'dropoff_address' => ['required', 'string', 'max:255'],
            'item_type' => ['required', 'string', 'max:80'],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'size_description' => ['nullable', 'string', 'max:255'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'stairs' => ['nullable', 'boolean'],
            'loading_help' => ['nullable', 'boolean'],
            'waiting_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'time_slot' => ['required', Rule::in(['08:00-11:00', '11:00-14:00', '14:00-17:00', '17:00-20:00'])],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'max:40'],
            'cash_on_delivery' => ['nullable', 'boolean'],
            'cod_amount' => ['nullable', 'required_if:cash_on_delivery,1', 'numeric', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], $this->validationMessages(), $this->validationAttributes());

        $routePrice = RoutePrice::query()
            ->where('from_city', $validated['pickup_city'])
            ->where('to_city', $validated['dropoff_city'])
            ->first();
        $extras = $this->extras();
        $extraPrice = ($request->boolean('stairs') ? $extras['stairs_fee'] : 0)
            + ($request->boolean('loading_help') ? $extras['loading_help_fee'] : 0)
            + (int) ceil(($validated['waiting_minutes'] ?? 0) / 30) * $extras['waiting_per_30_minutes'];

        $deliveryRequest = DeliveryRequest::query()->create([
            ...collect($validated)->except('photo')->all(),
            'tracking_code' => 'TR-'.Str::upper((string) Str::ulid()),
            'status' => 'received',
            'photo_path' => $request->file('photo')?->store('delivery-items'),
            'stairs' => $request->boolean('stairs'),
            'loading_help' => $request->boolean('loading_help'),
            'cash_on_delivery' => $request->boolean('cash_on_delivery'),
            'waiting_minutes' => $validated['waiting_minutes'] ?? 0,
            'min_price' => $routePrice === null ? null : (float) $routePrice->min_price + $extraPrice,
            'max_price' => $routePrice === null ? null : (float) $routePrice->max_price + $extraPrice,
        ]);

        return redirect()->route('requests.confirmation', $deliveryRequest);
    }

    public function confirmation(DeliveryRequest $deliveryRequest): View
    {
        return view('requests.confirmation', [
            'deliveryRequest' => $deliveryRequest,
            'whatsAppUrl' => $this->whatsAppUrl($deliveryRequest),
        ]);
    }

    /**
     * @return array{stairs_fee: int, loading_help_fee: int, waiting_per_30_minutes: int}
     */
    private function extras(): array
    {
        $storedExtras = SiteSetting::query()->whereKey('extras')->first()?->value ?? [];

        return array_merge(config('transport.extras'), $storedExtras);
    }

    private function whatsAppUrl(DeliveryRequest $deliveryRequest): string
    {
        $message = __('Hello, I submitted delivery request :code from :pickup to :dropoff.', [
            'code' => $deliveryRequest->tracking_code,
            'pickup' => $deliveryRequest->pickup_city,
            'dropoff' => $deliveryRequest->dropoff_city,
        ]);

        return 'https://wa.me/'.config('transport.contact.whatsapp').'?text='.rawurlencode($message);
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'required' => __('The :attribute field is required.'),
            'required_if' => __('The :attribute field is required when :other is :value.'),
            'string' => __('The :attribute must be a string.'),
            'integer' => __('The :attribute must be an integer.'),
            'numeric' => __('The :attribute must be a number.'),
            'min.numeric' => __('The :attribute must be at least :min.'),
            'max.string' => __('The :attribute may not be greater than :max characters.'),
            'max.numeric' => __('The :attribute may not be greater than :max.'),
            'max.file' => __('The :attribute may not be greater than :max kilobytes.'),
            'different' => __('The :attribute must be different from :other.'),
            'in' => __('The selected :attribute is invalid.'),
            'date' => __('The :attribute must be a valid date.'),
            'after_or_equal' => __('The :attribute must be a date after or equal to :date.'),
            'image' => __('The :attribute must be a valid image.'),
            'mimes' => __('The :attribute must be a file of type: :values.'),
            'boolean' => __('The :attribute field must be true or false.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationAttributes(): array
    {
        return [
            'pickup_city' => __('Pickup city field'),
            'pickup_address' => __('Pickup address field'),
            'dropoff_city' => __('Drop-off city field'),
            'dropoff_address' => __('Drop-off address field'),
            'item_type' => __('Item type field'),
            'quantity' => __('Quantity field'),
            'size_description' => __('Size description field'),
            'weight_kg' => __('Weight field'),
            'photo' => __('Photo field'),
            'stairs' => __('Stairs field'),
            'loading_help' => __('Loading help field'),
            'waiting_minutes' => __('Waiting time field'),
            'scheduled_date' => __('Scheduled date field'),
            'time_slot' => __('Time slot field'),
            'recipient_name' => __('Recipient name field'),
            'recipient_phone' => __('Recipient phone field'),
            'cash_on_delivery' => __('Cash on delivery field'),
            'cod_amount' => __('Amount to collect field'),
            'notes' => __('Notes field'),
        ];
    }
}
