@extends('layouts.app')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('title', __('Request a delivery').' | '.config('transport.brand.name'))

@section('content')
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ config('transport.brand.name') }} {{ __('Home') }}"><span class="brand-mark">A</span><span>{{ config('transport.brand.name') }}</span></a>
        @include('partials.language-switcher', ['id' => 'header-language'])
        <a class="button button-primary button-small" href="{{ route('home') }}">← {{ __('Back to home') }}</a>
        <a class="button button-primary button-small" href="https://wa.me/{{ config('transport.contact.whatsapp') }}" target="_blank" rel="noopener">{{ __('Need help?') }}</a>
    </div>
</header>

<main class="request-page">
    <div class="container request-container">
        <div class="request-intro">
            <p class="eyebrow">{{ __('A few details and you\'re done') }}</p>
            <h1>{{ __('Let\'s plan your delivery.') }}</h1>
            <p>{{ __('Share the details and our team will confirm the final price and timing with you.') }}</p>
        </div>

        @if ($errors->any())
            <div class="form-alert" role="alert">
                <strong>{{ __('We need a little more information.') }}</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @if (request()->boolean('quote'))
            <div class="quote-alert" role="status">
                <span aria-hidden="true">✦</span>
                <div><strong>{{ __('Request a quote for this route') }}</strong><p>{{ __('We don\'t have a listed estimate for this city pair yet. Send your details and our team will confirm availability and pricing.') }}</p></div>
            </div>
        @endif

        <div class="wizard-layout" x-data="{
            step: 1,
            summaryOpen: false,
            cities: @js($cities),
            routePrices: @js($routePrices),
            extras: @js($extras),
            pickupCity: @js(old('pickup_city', request('pickup_city', ''))),
            pickupAddress: @js(old('pickup_address', request('pickup_address', ''))),
            dropoffCity: @js(old('dropoff_city', request('dropoff_city', ''))),
            dropoffAddress: @js(old('dropoff_address', request('dropoff_address', ''))),
            mapOpenField: null,
            mapInstance: null,
            mapMarker: null,
            mapSelectedAddress: '',
            mapLoading: false,
            mapError: '',
            mapLookupId: 0,
            lastMapLookupAt: 0,
            locationCenters: {
                Casablanca: [33.5731, -7.5898],
                Rabat: [34.0209, -6.8416],
                Marrakech: [31.6295, -7.9811],
                Fes: [34.0331, -5.0003],
                Tangier: [35.7595, -5.834],
                Kenitra: [34.261, -6.5802],
            },
            itemType: @js(old('item_type', request('item_type', ''))),
            quantity: @js(old('quantity', '1')),
            sizeDescription: @js(old('size_description', '')),
            weightKg: @js(old('weight_kg', '')),
            stairs: @js((bool) old('stairs', false)),
            loadingHelp: @js((bool) old('loading_help', false)),
            waitingMinutes: @js(old('waiting_minutes', '0')),
            scheduledDate: @js(old('scheduled_date', request('scheduled_date', ''))),
            timeSlot: @js(old('time_slot', '')),
            recipientName: @js(old('recipient_name', '')),
            recipientPhone: @js(old('recipient_phone', '')),
            cashOnDelivery: @js((bool) old('cash_on_delivery', false)),
            codAmount: @js(old('cod_amount', '')),
            notes: @js(old('notes', '')),
            itemLabels: @js([
                'Furniture' => __('Furniture'),
                'Appliances' => __('Appliances'),
                'Shop goods' => __('Shop goods'),
                'Small move' => __('Small move'),
                'Building materials' => __('Building materials'),
                'Event items' => __('Event items'),
                'Other' => __('Other'),
            ]),
            get routePrice() {
                return this.routePrices.find((price) => price.from_city === this.pickupCity && price.to_city === this.dropoffCity);
            },
            get estimateMin() {
                if (!this.routePrice) return null;
                return Number(this.routePrice.min_price) + this.extraPrice;
            },
            get estimateMax() {
                if (!this.routePrice) return null;
                return Number(this.routePrice.max_price) + this.extraPrice;
            },
            get extraPrice() {
                const waitingFee = Math.ceil(Number(this.waitingMinutes || 0) / 30) * Number(this.extras.waiting_per_30_minutes || 0);
                return (this.stairs ? Number(this.extras.stairs_fee || 0) : 0)
                    + (this.loadingHelp ? Number(this.extras.loading_help_fee || 0) : 0)
                    + waitingFee;
            },
            get itemSummary() {
                return this.itemType ? `${this.itemLabels[this.itemType] || this.itemType} × ${this.quantity || 1}` : @js(__('Choose an item'));
            },
            openLocationMap(field) {
                this.mapOpenField = field;
                this.mapSelectedAddress = '';
                this.mapError = '';
                this.$nextTick(() => {
                    if (!window.L) {
                        this.mapError = @js(__('Map is unavailable. Please enter the address manually.'));
                        return;
                    }

                    const city = field === 'pickup' ? this.pickupCity : this.dropoffCity;
                    const center = this.locationCenters[city] || this.locationCenters.Casablanca;

                    if (!this.mapInstance) {
                        this.mapInstance = window.L.map(this.$refs.locationMap, { attributionControl: false }).setView(center, 14);
                        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '© OpenStreetMap contributors',
                            maxZoom: 19,
                        }).addTo(this.mapInstance);
                        this.mapInstance.on('click', (event) => this.lookupMapAddress(event.latlng));
                    } else {
                        this.mapInstance.setView(center, 14);
                    }

                    if (this.mapMarker) {
                        this.mapMarker.remove();
                        this.mapMarker = null;
                    }

                    this.$nextTick(() => this.mapInstance.invalidateSize());
                });
            },
            async lookupMapAddress(location) {
                const now = Date.now();
                if (now - this.lastMapLookupAt < 1100) {
                    this.mapError = @js(__('Please wait a moment before choosing another point.'));
                    return;
                }

                this.lastMapLookupAt = now;
                this.mapError = '';
                this.mapLoading = true;
                const lookupId = ++this.mapLookupId;
                const coordinates = `${location.lat.toFixed(6)}, ${location.lng.toFixed(6)}`;
                const coordinateSuffix = ` [${coordinates}]`;
                this.mapSelectedAddress = coordinates;

                if (this.mapMarker) {
                    this.mapMarker.setLatLng(location);
                } else {
                    this.mapMarker = window.L.marker(location).addTo(this.mapInstance);
                }

                const query = new URLSearchParams({
                    format: 'jsonv2',
                    lat: String(location.lat),
                    lon: String(location.lng),
                    zoom: '18',
                    addressdetails: '1',
                    'accept-language': document.documentElement.lang || 'en',
                });

                try {
                    const response = await fetch(`https://nominatim.openstreetmap.org/reverse?${query}`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error('Address lookup failed.');
                    }

                    const result = await response.json();
                    if (!result.display_name) {
                        throw new Error('No address was returned for this point.');
                    }

                    if (lookupId === this.mapLookupId) {
                        const address = result.display_name.slice(0, 255 - coordinateSuffix.length).trimEnd();
                        this.mapSelectedAddress = `${address}${coordinateSuffix}`;
                    }
                } catch (error) {
                    if (lookupId === this.mapLookupId) {
                        this.mapError = @js(__('Address lookup failed. You can still use the selected coordinates.'));
                    }
                } finally {
                    if (lookupId === this.mapLookupId) {
                        this.mapLoading = false;
                    }
                }
            },
            useMapLocation() {
                if (!this.mapOpenField || !this.mapSelectedAddress) {
                    return;
                }

                this[`${this.mapOpenField}Address`] = this.mapSelectedAddress;
                this.closeLocationMap();
            },
            closeLocationMap() {
                this.mapLookupId++;
                this.mapOpenField = null;
                this.mapLoading = false;
                this.mapError = '';
                this.mapSelectedAddress = '';
            },
            next() {
                const requiredFields = this.$refs.requestForm.querySelectorAll(`[data-step='${this.step}'] [required]`);
                for (const field of requiredFields) {
                    if (!field.checkValidity()) {
                        field.reportValidity();
                        return;
                    }
                }
                this.step = Math.min(this.step + 1, 4);
            },
            previous() {
                this.step = Math.max(this.step - 1, 1);
            },
            submitRequest() {
                this.$refs.requestForm.submit();
            }
        }">
            <div class="wizard-main">
                <div class="wizard-progress" aria-label="{{ __('Request progress') }}">
                    <div class="progress-label"><span>{{ __('Request details') }}</span><span>{{ __('Step :step of 4', ['step' => '']) }}<strong x-text="step"></strong></span></div>
                    <div class="progress-track"><span :style="`width: ${step * 25}%`"></span></div>
                    <div class="wizard-steps">
                        <button type="button" :class="{ 'is-active': step === 1, 'is-complete': step > 1 }" @click="step = 1"><span>1</span><small>{{ __('Route') }}</small></button>
                        <button type="button" :class="{ 'is-active': step === 2, 'is-complete': step > 2 }" @click="step = Math.min(step, 2)"><span>2</span><small>{{ __('Items') }}</small></button>
                        <button type="button" :class="{ 'is-active': step === 3, 'is-complete': step > 3 }" @click="step = Math.min(step, 3)"><span>3</span><small>{{ __('Schedule') }}</small></button>
                        <button type="button" :class="{ 'is-active': step === 4 }" @click="step = Math.min(step, 4)"><span>4</span><small>{{ __('Review') }}</small></button>
                    </div>
                </div>

                <form x-ref="requestForm" method="POST" action="{{ route('requests.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <section class="wizard-panel" data-step="1" x-show="step === 1">
                        <div class="wizard-panel-title"><span class="panel-icon">⌖</span><div><h2>{{ __('Where are we going?') }}</h2><p>{{ __('Enter the pickup and drop-off details.') }}</p></div></div>
                        <div class="wizard-fields">
                            <label class="field">
                                <span>{{ __('Pickup city') }} <b>*</b></span>
                                <select name="pickup_city" required x-model="pickupCity">
                                    <option value="" disabled>{{ __('Select a city') }}</option>
                                    @foreach ($cities as $city)<option value="{{ $city }}">{{ $city }}</option>@endforeach
                                </select>
                                @error('pickup_city')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                            <div class="field location-field">
                                <span><label for="pickup_address">{{ __('Pickup address') }}</label> <b>*</b></span>
                                <div class="location-input">
                                    <input id="pickup_address" name="pickup_address" type="text" required maxlength="255" placeholder="{{ __('Street, building or landmark') }}" x-model="pickupAddress">
                                    <button class="location-map-button" type="button" @click="openLocationMap('pickup')"><span aria-hidden="true">⌖</span>{{ __('Choose on map') }}</button>
                                </div>
                                @error('pickup_address')<small class="field-error">{{ $message }}</small>@enderror
                            </div>
                            <label class="field">
                                <span>{{ __('Drop-off city') }} <b>*</b></span>
                                <select name="dropoff_city" required x-model="dropoffCity">
                                    <option value="" disabled>{{ __('Select a city') }}</option>
                                    @foreach ($cities as $city)<option value="{{ $city }}">{{ $city }}</option>@endforeach
                                </select>
                                @error('dropoff_city')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                            <div class="field location-field">
                                <span><label for="dropoff_address">{{ __('Drop-off address') }}</label> <b>*</b></span>
                                <div class="location-input">
                                    <input id="dropoff_address" name="dropoff_address" type="text" required maxlength="255" placeholder="{{ __('Street, building or landmark') }}" x-model="dropoffAddress">
                                    <button class="location-map-button" type="button" @click="openLocationMap('dropoff')"><span aria-hidden="true">⌖</span>{{ __('Choose on map') }}</button>
                                </div>
                                @error('dropoff_address')<small class="field-error">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="map-note"><span aria-hidden="true">⌖</span><span>{{ __('Need help finding an address? Add a nearby landmark in the address field.') }}</span></div>
                        <div class="wizard-actions"><span></span><button class="button button-primary" type="button" @click="next()">{{ __('Continue to items') }} <span aria-hidden="true">→</span></button></div>
                    </section>

                    <section class="wizard-panel" data-step="2" x-show="step === 2" x-cloak>
                        <div class="wizard-panel-title"><span class="panel-icon">▣</span><div><h2>{{ __('What are we carrying?') }}</h2><p>{{ __('A little detail helps us prepare.') }}</p></div></div>
                        <div class="wizard-fields">
                            <label class="field">
                                <span>{{ __('What are you sending?') }} <b>*</b></span>
                                <select name="item_type" required x-model="itemType">
                                    <option value="" disabled>{{ __('Select item type') }}</option>
                                    <option value="Furniture">{{ __('Furniture') }}</option><option value="Appliances">{{ __('Appliances') }}</option><option value="Shop goods">{{ __('Shop goods') }}</option><option value="Small move">{{ __('Small move') }}</option><option value="Building materials">{{ __('Building materials') }}</option><option value="Event items">{{ __('Event items') }}</option><option value="Other">{{ __('Other') }}</option>
                                </select>
                                @error('item_type')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="field">
                                <span>{{ __('Quantity') }} <b>*</b></span>
                                <input name="quantity" type="number" min="1" max="500" required x-model="quantity">
                                @error('quantity')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="field">
                                <span>{{ __('Approximate size') }}</span>
                                <input name="size_description" type="text" maxlength="255" placeholder="{{ __('e.g. 2 large boxes') }}" x-model="sizeDescription">
                            </label>
                            <label class="field">
                                <span>{{ __('Approximate weight (kg)') }}</span>
                                <input name="weight_kg" type="number" min="0" max="1000" step="0.5" placeholder="{{ __('Optional') }}" x-model="weightKg">
                            </label>
                            <label class="field field-wide">
                                <span>{{ __('Photo of your items') }}</span>
                                <input name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                                <small class="field-hint">{{ __('JPG, PNG or WebP, up to 5 MB.') }}</small>
                                @error('photo')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                        </div>
                        <div class="choice-grid">
                            <label class="check-card"><input name="stairs" type="checkbox" value="1" x-model="stairs"><span><strong>{{ __('Stairs at pickup or drop-off') }}</strong><small>{{ __('Let us know if there is no elevator.') }}</small></span></label>
                            <label class="check-card"><input name="loading_help" type="checkbox" value="1" x-model="loadingHelp"><span><strong>{{ __('Help loading or unloading') }}</strong><small>{{ __('Request an extra pair of hands.') }}</small></span></label>
                        </div>
                        @error('stairs')<small class="field-error">{{ $message }}</small>@enderror
                        @error('loading_help')<small class="field-error">{{ $message }}</small>@enderror
                        <label class="field waiting-field"><span>{{ __('Expected waiting time') }}</span><select name="waiting_minutes" x-model="waitingMinutes"><option value="0">{{ __('No extra waiting') }}</option><option value="30">{{ __('Up to 30 minutes') }}</option><option value="60">{{ __('Up to 60 minutes') }}</option><option value="90">{{ __('Up to 90 minutes') }}</option><option value="120">{{ __('Up to 2 hours') }}</option></select></label>
                        <div class="wizard-actions"><button class="button button-quiet" type="button" @click="previous()">← {{ __('Back') }}</button><button class="button button-primary" type="button" @click="next()">{{ __('Continue to schedule') }} <span aria-hidden="true">→</span></button></div>
                    </section>

                    <section class="wizard-panel" data-step="3" x-show="step === 3" x-cloak>
                        <div class="wizard-panel-title"><span class="panel-icon">◷</span><div><h2>{{ __('When should we come?') }}</h2><p>{{ __('Choose your preferred date and time.') }}</p></div></div>
                        <div class="wizard-fields">
                            <label class="field">
                                <span>{{ __('Preferred date') }} <b>*</b></span>
                                <input name="scheduled_date" type="date" min="{{ now()->toDateString() }}" required x-model="scheduledDate">
                                @error('scheduled_date')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="field">
                                <span>{{ __('Time slot') }} <b>*</b></span>
                                <select name="time_slot" required x-model="timeSlot">
                                    <option value="" disabled>{{ __('Select a time') }}</option><option value="08:00-11:00">8:00 – 11:00</option><option value="11:00-14:00">11:00 – 14:00</option><option value="14:00-17:00">14:00 – 17:00</option><option value="17:00-20:00">17:00 – 20:00</option>
                                </select>
                                @error('time_slot')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="field">
                                <span>{{ __('Recipient name') }} <b>*</b></span>
                                <input name="recipient_name" type="text" required maxlength="120" autocomplete="name" x-model="recipientName">
                                @error('recipient_name')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="field">
                                <span>{{ __('Recipient phone') }} <b>*</b></span>
                                <input name="recipient_phone" type="tel" required maxlength="40" autocomplete="tel" placeholder="+212…" x-model="recipientPhone">
                                @error('recipient_phone')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                        </div>
                        <label class="check-card cod-card"><input name="cash_on_delivery" type="checkbox" value="1" x-model="cashOnDelivery"><span><strong>{{ __('Cash on delivery') }}</strong><small>{{ __('Ask us to collect payment from the recipient.') }}</small></span></label>
                        <label class="field cod-field" x-show="cashOnDelivery" x-cloak><span>{{ __('Amount to collect (:currency)', ['currency' => config('transport.currency')]) }} <b>*</b></span><input name="cod_amount" type="number" min="0" max="1000000" step="0.01" :required="cashOnDelivery" x-model="codAmount"></label>
                        @error('cash_on_delivery')<small class="field-error">{{ $message }}</small>@enderror
                        @error('cod_amount')<small class="field-error">{{ $message }}</small>@enderror
                        <label class="field notes-field"><span>{{ __('Anything else we should know?') }}</span><textarea name="notes" rows="3" maxlength="2000" placeholder="{{ __('Optional notes for our delivery team') }}" x-model="notes"></textarea></label>
                        <div class="wizard-actions"><button class="button button-quiet" type="button" @click="previous()">← {{ __('Back') }}</button><button class="button button-primary" type="button" @click="next()">{{ __('Review request') }} <span aria-hidden="true">→</span></button></div>
                    </section>

                    <section class="wizard-panel" data-step="4" x-show="step === 4" x-cloak>
                        <div class="wizard-panel-title"><span class="panel-icon">✓</span><div><h2>{{ __('Everything look right?') }}</h2><p>{{ __('Review your request before sending it to our team.') }}</p></div></div>
                        <div class="review-summary">
                            <div><small>{{ __('ROUTE') }}</small><strong x-text="`${pickupCity || @js(__('Pickup'))} → ${dropoffCity || @js(__('Drop-off'))}`"></strong><p x-text="`${pickupAddress || @js(__('Pickup address'))} · ${dropoffAddress || @js(__('Drop-off address'))}`"></p></div>
                            <div><small>{{ __('ITEM') }}</small><strong x-text="itemSummary"></strong><p x-text="sizeDescription || @js(__('Size details not provided'))"></p></div>
                            <div><small>{{ __('DATE & TIME') }}</small><strong x-text="scheduledDate || @js(__('Choose a date'))"></strong><p x-text="timeSlot || @js(__('Choose a time slot'))"></p></div>
                            <div><small>{{ __('RECIPIENT') }}</small><strong x-text="recipientName || @js(__('Recipient name'))"></strong><p x-text="recipientPhone || @js(__('Phone number'))"></p></div>
                        </div>
                        <div class="estimate-review">
                            <div><strong>{{ __('Estimated price range') }}</strong><small x-show="routePrice">{{ __('Estimate, confirmed by our team.') }}</small><small x-show="!routePrice">{{ __('Our team will prepare a custom quote for this route.') }}</small></div>
                            <strong class="estimate-review-price" x-show="routePrice"><span x-text="estimateMin?.toLocaleString()"></span> – <span x-text="estimateMax?.toLocaleString()"></span> {{ config('transport.currency') }}</strong>
                            <strong class="estimate-review-price" x-show="!routePrice">{{ __('Quote on request') }}</strong>
                        </div>
                        <p class="review-confirmation-note">{{ __('By submitting, you agree that our team may contact you to confirm your delivery details and final price.') }}</p>
                        <div class="wizard-actions"><button class="button button-quiet" type="button" @click="previous()">← {{ __('Edit details') }}</button><button class="button button-primary" type="button" @click="submitRequest()">{{ __('Submit request') }} <span aria-hidden="true">→</span></button></div>
                    </section>
                </form>
            </div>

            <aside class="summary-card" :class="{ 'summary-open': summaryOpen }">
                <button class="summary-mobile-toggle" type="button" @click="summaryOpen = !summaryOpen" :aria-expanded="summaryOpen">
                    <span>{{ __('Request summary') }}</span><span x-text="summaryOpen ? '−' : '+'"></span>
                </button>
                <div class="summary-content">
                    <div class="summary-card-title"><span class="summary-icon">▤</span><div><strong>{{ __('Your summary') }}</strong><small>{{ __('Updates as you go') }}</small></div></div>
                    <div class="summary-row"><small>{{ __('ROUTE') }}</small><strong x-text="`${pickupCity || @js(__('Pickup city'))} → ${dropoffCity || @js(__('Drop-off city'))}`"></strong></div>
                    <div class="summary-row"><small>{{ __('ITEM') }}</small><strong x-text="itemSummary"></strong></div>
                    <div class="summary-row"><small>{{ __('DATE') }}</small><strong x-text="scheduledDate || @js(__('Not selected yet'))"></strong></div>
                    <div class="summary-total"><small>{{ __('ESTIMATED PRICE') }}</small><strong x-show="routePrice"><span x-text="estimateMin?.toLocaleString(document.documentElement.lang)"></span> – <span x-text="estimateMax?.toLocaleString(document.documentElement.lang)"></span> {{ config('transport.currency') }}</strong><strong x-show="!routePrice">{{ __('Quote on request') }}</strong><p>{{ __('Estimate, confirmed by our team.') }}</p></div>
                    <div class="summary-help"><span>☏</span><p>{{ __('Questions?') }} <a href="https://wa.me/{{ config('transport.contact.whatsapp') }}" target="_blank" rel="noopener">{{ __('Chat with our team') }}</a></p></div>
                </div>
            </aside>

            <div class="location-map-backdrop" x-show="mapOpenField" x-cloak @click.self="closeLocationMap()" @keydown.escape.window="closeLocationMap()">
                <section class="location-map-dialog" role="dialog" aria-modal="true" aria-labelledby="location-map-title">
                    <div class="location-map-heading">
                        <div>
                            <h2 id="location-map-title">{{ __('Choose on map') }}</h2>
                            <p x-text="mapOpenField === 'pickup' ? @js(__('Pickup address')) : @js(__('Drop-off address'))"></p>
                        </div>
                        <button class="location-map-close" type="button" @click="closeLocationMap()" aria-label="{{ __('Close map') }}">×</button>
                    </div>
                    <p class="location-map-help">{{ __('Click the map to pin the exact location.') }}</p>
                    <div class="location-map-view" x-ref="locationMap"></div>
                    <p class="location-map-status" role="status" x-show="mapLoading">{{ __('Searching for address…') }}</p>
                    <p class="location-map-error" role="alert" x-show="mapError" x-text="mapError"></p>
                    <p class="location-map-selection" x-show="mapSelectedAddress && !mapLoading" x-text="mapSelectedAddress"></p>
                    <div class="location-map-actions">
                        <button class="button button-quiet" type="button" @click="closeLocationMap()">{{ __('Cancel') }}</button>
                        <button class="button button-primary" type="button" @click="useMapLocation()" :disabled="!mapSelectedAddress || mapLoading">{{ __('Use this location') }}</button>
                    </div>
                </section>
            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts')
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush
