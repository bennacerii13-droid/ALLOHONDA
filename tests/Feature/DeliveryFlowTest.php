<?php

namespace Tests\Feature;

use App\Models\DeliveryRequest;
use App\Models\RoutePrice;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_displays_the_delivery_booking_widget(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Get an estimate')
            ->assertSee('What can we')
            ->assertSee('class="as-scene"', false)
            ->assertSee('A courier takes a parcel from a customer, loads it into the ALLO HONDA truck, and drives away.')
            ->assertSee('ALLO HONDA')
            ->assertSee('Safe, Fast & Quality')
            ->assertSee('+212 774446194')
            ->assertSee('https://wa.me/212774446194')
            ->assertDontSee('https://wa.me/212774446194212774446194');
    }

    public function test_locale_cookie_localizes_home_request_confirmation_and_tracking_pages(): void
    {
        $this->post(route('requests.store'), $this->validRequestData());
        $deliveryRequest = DeliveryRequest::query()->firstOrFail();
        $localizedContent = [
            'fr' => [
                'dir' => 'ltr',
                'home' => 'Transportez vos articles du point A au point B avec notre mini-camion.',
                'vehicle' => 'Un coursier récupère un colis auprès d’un client, le charge dans le camion ALLO HONDA et prend la route.',
                'request' => 'Demander une livraison',
                'confirmation' => 'Demande reçue',
                'tracking' => 'Suivez le trajet.',
            ],
            'ar' => [
                'dir' => 'rtl',
                'home' => 'انقل أغراضك من نقطة إلى أخرى بشاحنتنا الصغيرة.',
                'vehicle' => 'يستلم المندوب طرداً من العميل ويضعه في شاحنة ألو هوندا ثم ينطلق بها.',
                'request' => 'اطلب خدمة توصيل',
                'confirmation' => 'تم استلام الطلب',
                'tracking' => 'تابع الرحلة.',
            ],
        ];

        foreach ($localizedContent as $locale => $content) {
            $this->withUnencryptedCookies(['allo_honda_locale' => $locale])
                ->get(route('home'))
                ->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$content['dir'].'">', false)
                ->assertSee($content['home'])
                ->assertSee($content['vehicle']);

            $this->withUnencryptedCookies(['allo_honda_locale' => $locale])
                ->get(route('requests.create'))
                ->assertOk()
                ->assertSee($content['request']);

            $this->withUnencryptedCookies(['allo_honda_locale' => $locale])
                ->get(route('requests.confirmation', $deliveryRequest))
                ->assertOk()
                ->assertSee($content['confirmation']);

            $this->withUnencryptedCookies(['allo_honda_locale' => $locale])
                ->get(route('tracking.show', $deliveryRequest))
                ->assertOk()
                ->assertSee($content['tracking']);
        }
    }

    public function test_transport_subdirectory_url_redirects_to_the_homepage(): void
    {
        $this->get('/transport')->assertRedirect('/');
    }

    public function test_estimate_returns_the_configured_range_for_a_priced_route(): void
    {
        RoutePrice::query()->create([
            'from_city' => 'Casablanca',
            'to_city' => 'Rabat',
            'min_price' => 650,
            'max_price' => 850,
        ]);

        $this->getJson(route('estimate', ['from_city' => 'Casablanca', 'to_city' => 'Rabat']))
            ->assertOk()
            ->assertExactJson([
                'available' => true,
                'min_price' => 650,
                'max_price' => 850,
                'currency' => 'MAD',
                'note' => 'Estimate, confirmed by our team.',
            ]);
    }

    public function test_estimate_marks_unpriced_routes_for_a_custom_quote(): void
    {
        $this->getJson(route('estimate', ['from_city' => 'Casablanca', 'to_city' => 'Fes']))
            ->assertOk()
            ->assertExactJson([
                'available' => false,
                'message' => 'This route needs a custom quote.',
            ]);
    }

    public function test_estimate_allows_the_same_city_for_a_custom_quote(): void
    {
        $this->getJson(route('estimate', ['from_city' => 'Rabat', 'to_city' => 'Rabat']))
            ->assertOk()
            ->assertExactJson([
                'available' => false,
                'message' => 'This route needs a custom quote.',
            ]);
    }

    public function test_unpriced_route_request_explains_the_custom_quote_flow(): void
    {
        $this->get(route('requests.create', [
            'pickup_city' => 'Casablanca',
            'dropoff_city' => 'Fes',
            'quote' => '1',
        ]))
            ->assertOk()
            ->assertSee('Request a quote for this route');
    }

    public function test_request_submission_saves_the_server_calculated_estimate_and_tracking_code(): void
    {
        RoutePrice::query()->create([
            'from_city' => 'Casablanca',
            'to_city' => 'Rabat',
            'min_price' => 650,
            'max_price' => 850,
        ]);
        SiteSetting::query()->create([
            'key' => 'extras',
            'value' => [
                'stairs_fee' => 80,
                'loading_help_fee' => 120,
                'waiting_per_30_minutes' => 50,
            ],
        ]);

        $response = $this->post(route('requests.store'), $this->validRequestData([
            'stairs' => '1',
            'loading_help' => '1',
            'waiting_minutes' => '30',
        ]));

        $deliveryRequest = DeliveryRequest::query()->firstOrFail();

        $response->assertRedirect(route('requests.confirmation', $deliveryRequest));
        $this->assertTrue(str_starts_with($deliveryRequest->tracking_code, 'TR-'));
        $this->assertSame('900.00', $deliveryRequest->min_price);
        $this->assertSame('1100.00', $deliveryRequest->max_price);
        $this->assertDatabaseHas('delivery_requests', [
            'tracking_code' => $deliveryRequest->tracking_code,
            'status' => 'received',
            'pickup_city' => 'Casablanca',
            'dropoff_city' => 'Rabat',
        ]);
    }

    public function test_request_rejects_a_city_outside_configured_coverage(): void
    {
        $response = $this->from(route('requests.create'))->post(route('requests.store'), $this->validRequestData([
            'pickup_city' => 'Not a supported city',
        ]));

        $response->assertRedirect(route('requests.create'))
            ->assertSessionHasErrors('pickup_city');
        $this->assertDatabaseCount('delivery_requests', 0);
    }

    public function test_request_allows_the_same_city_for_pickup_and_drop_off(): void
    {
        $response = $this->post(route('requests.store'), $this->validRequestData([
            'pickup_city' => 'Rabat',
            'dropoff_city' => 'Rabat',
        ]));

        $deliveryRequest = DeliveryRequest::query()->firstOrFail();
        $response->assertRedirect(route('requests.confirmation', $deliveryRequest));
        $this->assertDatabaseHas('delivery_requests', [
            'pickup_city' => 'Rabat',
            'dropoff_city' => 'Rabat',
        ]);
    }

    public function test_confirmation_escapes_recipient_content_and_provides_tracking(): void
    {
        $response = $this->post(route('requests.store'), $this->validRequestData([
            'recipient_name' => 'Rana <script>alert("x")</script>',
        ]));

        $deliveryRequest = DeliveryRequest::query()->firstOrFail();
        $response->assertRedirect(route('requests.confirmation', $deliveryRequest));

        $this->get(route('requests.confirmation', $deliveryRequest))
            ->assertOk()
            ->assertSee('Rana &lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("x")</script>', false)
            ->assertSee($deliveryRequest->tracking_code)
            ->assertSee('Send details on WhatsApp');
    }

    public function test_tracking_page_shows_the_current_delivery_step(): void
    {
        $response = $this->post(route('requests.store'), $this->validRequestData());
        $deliveryRequest = DeliveryRequest::query()->firstOrFail();
        $response->assertRedirect(route('requests.confirmation', $deliveryRequest));

        $this->get(route('tracking.show', $deliveryRequest))
            ->assertOk()
            ->assertSee($deliveryRequest->tracking_code)
            ->assertSee('Request received')
            ->assertSee('Confirmed by our team')
            ->assertSee('Current status');
    }

    public function test_tracking_returns_not_found_for_an_unknown_code(): void
    {
        $this->get(route('tracking.show', 'TR-UNKNOWN'))
            ->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validRequestData(array $overrides = []): array
    {
        return array_merge([
            'pickup_city' => 'Casablanca',
            'pickup_address' => '12 Avenue Hassan II',
            'dropoff_city' => 'Rabat',
            'dropoff_address' => '8 Rue Atlas',
            'item_type' => 'Furniture',
            'quantity' => 1,
            'scheduled_date' => now()->addDay()->toDateString(),
            'time_slot' => '08:00-11:00',
            'recipient_name' => 'Rana El Amrani',
            'recipient_phone' => '+212600000000',
            'stairs' => '0',
            'loading_help' => '0',
            'waiting_minutes' => '0',
            'cash_on_delivery' => '0',
        ], $overrides);
    }
}
