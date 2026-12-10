@extends('layouts.app')

@section('title', config('transport.brand.name').' | '.__('Delivery, made simple'))

@section('content')
@include('partials.truck-intro')

<header class="site-header" x-data="{ menuOpen: false }">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ config('transport.brand.name') }} {{ __('Home') }}">
            <img class="brand-logo" src="{{ asset('images/allo-honda-logo-black.png') }}" alt="{{ config('transport.brand.name') }}">
        </a>
        <button class="menu-toggle" type="button" aria-label="{{ __('Toggle navigation') }}" @click="menuOpen = !menuOpen">☰</button>
        <nav class="main-nav" :class="{ 'is-open': menuOpen }" aria-label="{{ __('Main navigation') }}">
            <a href="#services" @click="menuOpen = false">{{ __('Services') }}</a>
            <a href="#how-it-works" @click="menuOpen = false">{{ __('How it works') }}</a>
            <a href="#vehicle" @click="menuOpen = false">{{ __('Our vehicle') }}</a>
            <a href="#coverage" @click="menuOpen = false">{{ __('Coverage') }}</a>
            <a href="#faq" @click="menuOpen = false">{{ __('FAQ') }}</a>
        </nav>
        <div class="header-actions">
            @include('partials.language-switcher', ['id' => 'header-language'])
            <a class="button button-primary button-small" href="{{ route('requests.create') }}">{{ __('Request a delivery') }}</a>
        </div>
    </div>
</header>

<main>
    <section class="hero section-shell">
        <div class="container hero-grid">
            <div class="hero-copy reveal">
                <p class="eyebrow"><span class="eyebrow-dot"></span> {{ __('Your local delivery partner') }}</p>
                <h1>{{ __('Send your items from A to B with our mini truck.') }}</h1>
                <p class="hero-subtitle">{{ __('A dependable ride for the things that matter. Book a pickup in minutes and let our team take it from here.') }}</p>
                <div class="trust-row" aria-label="Service benefits">
                    <span><b>✓</b> {{ __('Fast delivery') }}</span>
                    <span><b>✓</b> {{ __('Careful handling') }}</span>
                    <span><b>✓</b> {{ __('Cash on delivery') }}</span>
                </div>
                <a class="text-link" href="#how-it-works">{{ __('See how it works') }} <span aria-hidden="true">→</span></a>
            </div>

            <div class="hero-visual reveal">
                <div class="hero-photo-placeholder">
                    {{-- Replace this photo placeholder with an original DFSK mini-truck photo. --}}
                    <div class="photo-halo"></div>
                    <div class="truck-illustration" aria-hidden="true">
                        <div class="truck-cab"><span></span></div>
                        <div class="truck-box"><i></i><i></i><i></i></div>
                        <div class="truck-wheel wheel-one"></div>
                        <div class="truck-wheel wheel-two"></div>
                    </div>
                    <span class="photo-caption">{{ __('A little truck, ready for a big day') }}</span>
                </div>

                <div class="booking-card" x-data="{
                    fromCity: '',
                    toCity: '',
                    pickupAddress: '',
                    dropoffAddress: '',
                    itemType: '',
                    preferredDate: '',
                    estimate: null,
                    errorMessage: '',
                    networkError: @js(__('We could not check this route right now. Please try again.')),
                    isLoading: false,
                    estimateUrl: @js(route('estimate')),
                    requestUrl: @js(route('requests.create')),
                    async getEstimate() {
                        if (!this.$refs.bookingForm.reportValidity()) return;
                        this.isLoading = true;
                        this.errorMessage = '';
                        const values = new URLSearchParams({ from_city: this.fromCity, to_city: this.toCity });
                        try {
                            const response = await fetch(`${this.estimateUrl}?${values.toString()}`, { headers: { Accept: 'application/json' } });
                            if (!response.ok) throw new Error(this.networkError);
                            const result = await response.json();
                            if (!result.available) {
                                const target = new URL(this.requestUrl, window.location.origin);
                                Object.entries({
                                    pickup_city: this.fromCity,
                                    pickup_address: this.pickupAddress,
                                    dropoff_city: this.toCity,
                                    dropoff_address: this.dropoffAddress,
                                    item_type: this.itemType,
                                    scheduled_date: this.preferredDate
                                }).forEach(([key, value]) => target.searchParams.set(key, value));
                                target.searchParams.set('quote', '1');
                                window.location.href = target.toString();
                                return;
                            }
                            this.estimate = result;
                        } catch (error) {
                            this.errorMessage = error?.message || this.networkError;
                        } finally {
                            this.isLoading = false;
                        }
                    },
                    get continueUrl() {
                        const target = new URL(this.requestUrl, window.location.origin);
                        Object.entries({
                            pickup_city: this.fromCity,
                            pickup_address: this.pickupAddress,
                            dropoff_city: this.toCity,
                            dropoff_address: this.dropoffAddress,
                            item_type: this.itemType,
                            scheduled_date: this.preferredDate
                        }).forEach(([key, value]) => target.searchParams.set(key, value));
                        return target.toString();
                    }
                }">
                    <div class="booking-heading">
                        <div>
                            <p class="eyebrow">{{ __('Plan your delivery') }}</p>
                            <h2>{{ __('Where are we going?') }}</h2>
                        </div>
                        <span class="booking-spark" aria-hidden="true">✦</span>
                    </div>
                    <form x-ref="bookingForm" @submit.prevent="getEstimate()">
                        <div class="field-grid">
                            <label class="field">
                                <span>{{ __('Pickup city') }}</span>
                                <select required x-model="fromCity">
                                    <option value="" disabled>{{ __('Select a city') }}</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city }}">{{ $city }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="field">
                                <span>{{ __('Drop-off city') }}</span>
                                <select required x-model="toCity">
                                    <option value="" disabled>{{ __('Select a city') }}</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city }}">{{ $city }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="field field-wide">
                                <span>{{ __('Pickup address') }}</span>
                                <input type="text" required maxlength="255" placeholder="{{ __('Street, building or landmark') }}" x-model="pickupAddress">
                            </label>
                            <label class="field field-wide">
                                <span>{{ __('Drop-off address') }}</span>
                                <input type="text" required maxlength="255" placeholder="{{ __('Where should we deliver?') }}" x-model="dropoffAddress">
                            </label>
                            <label class="field">
                                <span>{{ __('What are you sending?') }}</span>
                                <select required x-model="itemType">
                                    <option value="" disabled>{{ __('Select item type') }}</option>
                                    <option value="Furniture">{{ __('Furniture') }}</option>
                                    <option value="Appliances">{{ __('Appliances') }}</option>
                                    <option value="Shop goods">{{ __('Shop goods') }}</option>
                                    <option value="Small move">{{ __('Small move') }}</option>
                                    <option value="Building materials">{{ __('Building materials') }}</option>
                                    <option value="Event items">{{ __('Event items') }}</option>
                                    <option value="Other">{{ __('Other') }}</option>
                                </select>
                            </label>
                            <label class="field">
                                <span>{{ __('Preferred date') }}</span>
                                <input type="date" required min="{{ now()->toDateString() }}" x-model="preferredDate">
                            </label>
                        </div>
                        <p class="inline-error" role="alert" x-show="errorMessage" x-text="errorMessage"></p>
                        <button class="button button-primary button-full estimate-button" type="submit" :disabled="isLoading">
                            <span x-show="!isLoading">{{ __('Get an estimate') }} <span aria-hidden="true">→</span></span>
                            <span x-show="isLoading">{{ __('Checking route…') }}</span>
                        </button>
                    </form>
                    <div class="estimate-result" x-cloak x-show="estimate" aria-live="polite">
                        <div>
                            <p class="estimate-label">{{ __('Estimated price range') }}</p>
                            <p class="estimate-price"><span x-text="estimate ? Number(estimate.min_price).toLocaleString() : ''"></span>  <span x-text="estimate ? Number(estimate.max_price).toLocaleString() : ''"></span> <small x-text="estimate?.currency"></small></p>
                            <p class="estimate-note" x-text="estimate?.note"></p>
                        </div>
                        <a class="button button-primary button-small" :href="continueUrl">{{ __('Continue your request') }}</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="hero-bottom container">
            <span>{{ __('Moving homes, restocking a shop, or sending one important thing?') }}</span>
            <span class="hero-bottom-line"></span>
            <span>{{ __('We make the trip feel simple.') }}</span>
        </div>
    </section>

    <section class="section section-white" id="vehicle">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">{{ __('The right ride') }}</p>
                <h2>{{ __('Small truck.') }} <span>{{ __('Big help.') }}</span></h2>
                <p>{{ __('One practical vehicle, ready for everyday deliveries and the awkwardly-sized things that don\'t fit in a car.') }}</p>
            </div>
            <article class="vehicle-card reveal">
                <div class="vehicle-art">
                    <div class="as-scene" role="img" aria-label="{{ __('A courier takes a parcel from a customer, loads it into the ALLO HONDA truck, and drives away.') }}">
                        <svg viewBox="0 0 800 420" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <defs>
                                <g id="as-pkg">
                                    <rect x="-14" y="-12" width="28" height="24" rx="3" fill="var(--dawn)"/>
                                    <rect x="-3" y="-12" width="6" height="24" fill="color-mix(in srgb, var(--dawn) 52%, var(--cream))"/>
                                    <rect x="5" y="2" width="7" height="5" rx="1" fill="var(--cream)" opacity=".8"/>
                                </g>
                            </defs>

                            <rect x="0" y="342" width="800" height="3" fill="var(--road)" opacity=".08"/>

                            <rect x="10" y="196" width="66" height="146" rx="10" fill="var(--cream)" opacity=".4"/>
                            <circle cx="64" cy="274" r="3.5" fill="var(--dawn)"/>

                            <g transform="translate(85,342)">
                                <ellipse cx="0" cy="2" rx="22" ry="4" fill="var(--road)" opacity=".12"/>
                                <g transform="translate(0,-34)">
                                    <rect x="-9" y="0" width="8" height="32" rx="4" fill="var(--dusk)"/>
                                    <rect x="1" y="0" width="8" height="32" rx="4" fill="var(--dusk)"/>
                                </g>
                                <rect x="-9" y="-6" width="14" height="6" rx="3" fill="var(--road)"/>
                                <rect x="2" y="-6" width="14" height="6" rx="3" fill="var(--road)"/>
                                <rect x="-12" y="-80" width="24" height="46" rx="9" fill="var(--cab)"/>
                                <circle cx="0" cy="-92" r="12" fill="#c68a62"/>
                                <path d="M-12,-92 Q-10,-109 4,-105 Q13,-101 12,-90 Q0,-97 -12,-92Z" fill="#2a2018"/>
                                <circle cx="5" cy="-91" r="1.6" fill="#2a2018"/>
                                <path d="M2,-85 Q6,-82 10,-85" stroke="#2a2018" stroke-width="1.6" fill="none" stroke-linecap="round"/>
                                <g transform="translate(0,-72)">
                                    <g class="as-clarm">
                                        <rect x="-4" y="-4" width="8" height="32" rx="4" fill="var(--cab)"/>
                                        <circle cy="29" r="5" fill="#c68a62"/>
                                    </g>
                                </g>
                            </g>
                            <g class="as-clpk" transform="translate(124,266)">
                                <use href="#as-pkg"/>
                            </g>

                            <g class="as-truck">
                                <ellipse cx="500" cy="344" rx="230" ry="8" fill="var(--road)" opacity=".12"/>
                                <g class="as-run">
                                    <g class="as-lines" stroke="var(--cream)" stroke-width="5" stroke-linecap="round" opacity=".8">
                                        <line x1="190" y1="200" x2="270" y2="200"/>
                                        <line x1="160" y1="240" x2="270" y2="240"/>
                                        <line x1="200" y1="280" x2="270" y2="280"/>
                                    </g>
                                    <g fill="var(--cream)">
                                        <circle class="as-puff" cx="310" cy="334" r="12"/>
                                        <circle class="as-puff" cx="310" cy="334" r="12"/>
                                        <circle class="as-puff" cx="310" cy="334" r="12"/>
                                    </g>
                                </g>
                                <rect x="300" y="304" width="400" height="14" rx="5" fill="var(--road)"/>
                                <rect x="300" y="170" width="250" height="140" rx="10" fill="var(--cream)"/>
                                <g stroke="var(--line)" stroke-width="2">
                                    <line x1="362" y1="182" x2="362" y2="296"/>
                                    <line x1="425" y1="182" x2="425" y2="296"/>
                                    <line x1="488" y1="182" x2="488" y2="296"/>
                                </g>
                                <image href="{{ asset('images/allo-honda-logo-black.png') }}" x="320" y="188" width="210" height="112" preserveAspectRatio="xMidYMid meet"/>
                                <rect x="300" y="176" width="22" height="128" fill="var(--road)"/>
                                <rect class="as-door" x="300" y="176" width="22" height="128" fill="var(--cream)" stroke="var(--line)"/>
                                <path d="M570,222 H632 Q646,222 656,234 L696,266 V312 H570 Z" fill="var(--cab)"/>
                                <path d="M634,232 H646 Q651,232 656,238 L680,262 H634 Z" fill="var(--cream)"/>
                                <g class="as-driver">
                                    <circle cx="654" cy="254" r="8" fill="#c68a62"/>
                                    <path d="M646,251 Q654,240 662,251Z" fill="var(--dawn)"/>
                                </g>
                                <rect x="690" y="284" width="8" height="12" rx="3" fill="var(--dawn)"/>
                                <g class="as-badge">
                                    <circle cx="425" cy="130" r="22" fill="var(--success)"/>
                                    <path d="M414,130 l8,9 l15,-17" stroke="var(--cream)" stroke-width="5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                                </g>
                                <g class="as-wheel">
                                    <circle cx="370" cy="316" r="26" fill="var(--road)"/>
                                    <circle cx="370" cy="316" r="13" fill="var(--cream)"/>
                                    <path d="M370,305v22M359,316h22" stroke="var(--dusk)" stroke-width="3"/>
                                </g>
                                <g class="as-wheel">
                                    <circle cx="640" cy="316" r="26" fill="var(--road)"/>
                                    <circle cx="640" cy="316" r="13" fill="var(--cream)"/>
                                    <path d="M640,305v22M629,316h22" stroke="var(--dusk)" stroke-width="3"/>
                                </g>
                            </g>

                            <g class="as-courier">
                                <ellipse cx="0" cy="2" rx="22" ry="4" fill="var(--road)" opacity=".12"/>
                                <g class="as-face">
                                    <g transform="translate(0,-34)">
                                        <g class="as-legA">
                                            <rect x="-4" y="0" width="8" height="32" rx="4" fill="var(--night)"/>
                                            <rect x="-4" y="28" width="14" height="6" rx="3" fill="var(--road)"/>
                                        </g>
                                        <g class="as-legB">
                                            <rect x="-4" y="0" width="8" height="32" rx="4" fill="var(--dusk)"/>
                                            <rect x="-4" y="28" width="14" height="6" rx="3" fill="var(--road)"/>
                                        </g>
                                    </g>
                                    <rect x="-12" y="-80" width="24" height="46" rx="9" fill="var(--dusk)"/>
                                    <rect x="-12" y="-62" width="24" height="5" fill="var(--dawn)"/>
                                    <circle cx="0" cy="-92" r="12" fill="#c68a62"/>
                                    <path d="M-12,-94 Q0,-110 12,-94Z" fill="var(--dusk)"/>
                                    <rect x="6" y="-97" width="13" height="4" rx="2" fill="var(--night)"/>
                                    <circle cx="5" cy="-90" r="1.6" fill="#2a2018"/>
                                    <path d="M2,-84 Q6,-81 10,-84" stroke="#2a2018" stroke-width="1.6" fill="none" stroke-linecap="round"/>
                                    <g class="as-cpk">
                                        <use href="#as-pkg"/>
                                    </g>
                                    <g transform="translate(0,-72)">
                                        <g class="as-carm">
                                            <rect x="-4" y="-4" width="8" height="32" rx="4" fill="var(--dusk)"/>
                                            <circle cy="29" r="5" fill="#c68a62"/>
                                        </g>
                                    </g>
                                </g>
                            </g>
                        </svg>
                    </div>
                </div>
                <div class="vehicle-copy">
                    <span class="vehicle-tag">{{ __('Our vehicle') }}</span>
                    <h3>{{ config('transport.vehicle.name') }}</h3>
                    <p>{{ __('Made for city streets and the essential things you\'re moving today.') }}</p>
                    <div class="vehicle-specs">
                        <div><span class="spec-icon">↗</span><span><small>{{ __('Maximum load') }}</small><strong>{{ config('transport.vehicle.max_load') }}</strong></span></div>
                        <div><span class="spec-icon">▱</span><span><small>{{ __('Cargo box') }}</small><strong>{{ config('transport.vehicle.cargo_size') }}</strong></span></div>
                    </div>
                    <div class="ideal-for"><strong>{{ __('Ideal for') }}</strong><span>{{ __('Furniture, appliances, shop deliveries and small moves') }}</span></div>
                    <a class="button button-primary" href="{{ route('requests.create') }}">{{ __('Book this vehicle') }} <span aria-hidden="true">→</span></a>
                </div>
            </article>
        </div>
    </section>

    <section class="section section-soft" id="how-it-works">
        <div class="container">
            <div class="section-heading reveal">
                <p class="eyebrow">{{ __('A smooth little journey') }}</p>
                <h2>{{ __('Three steps.') }} <span>{{ __('One less thing to worry about.') }}</span></h2>
            </div>
            <div class="steps-grid">
                <div class="route-dots" id="delivery-route" aria-hidden="true">
                    <span class="route-marker route-marker-start">A</span>
                    <span class="route-marker route-marker-end">B</span>
                    <span class="route-truck" id="route-truck">
                        <svg viewBox="0 0 42 24">
                            <path d="M2 4h23v14H2zM25 9h8l7 7v2H25z" fill="var(--cab)" stroke="var(--night)" stroke-width="1.5" stroke-linejoin="round"/>
                            <path d="M28 11h4l4 4h-8z" fill="var(--cream)"/>
                            <circle cx="10" cy="19" r="3" fill="var(--road)"/>
                            <circle cx="33" cy="19" r="3" fill="var(--road)"/>
                        </svg>
                    </span>
                </div>
                <article class="step-card reveal">
                    <span class="step-number">01</span><span class="step-icon">⌖</span>
                    <h3>{{ __('Tell us the route') }}</h3>
                    <p>{{ __('Choose your pickup and drop-off, then add a few details about what you\'re sending.') }}</p>
                </article>
                <article class="step-card reveal">
                    <span class="step-number">02</span><span class="step-icon">▣</span>
                    <h3>{{ __('Pick a time') }}</h3>
                    <p>{{ __('Choose a day and time that works. We\'ll confirm the details with you directly.') }}</p>
                </article>
                <article class="step-card reveal">
                    <span class="step-number">03</span><span class="step-icon">↗</span>
                    <h3>{{ __('We get moving') }}</h3>
                    <p>{{ __('Follow your delivery with a tracking code and get updates as it travels.') }}</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section section-white" id="services">
        <div class="container">
            <div class="section-heading section-heading-row reveal">
                <div><p class="eyebrow">{{ __('Room for your plans') }}</p><h2>{{ __('What can we') }} <span>{{ __('carry for you?') }}</span></h2></div>
                <p>{{ __('From one sofa to a shop\'s daily stock, our mini truck is ready for the useful stuff of life.') }}</p>
            </div>
            <div class="service-grid">
                @foreach ([
                    ['🪑', __('Furniture'), __('That new chair, a few boxes, or a full room refresh.')],
                    ['▤', __('Appliances'), __('Careful transport for the things that keep home running.')],
                    ['▦', __('Shop goods'), __('Keep your shelves stocked and your business moving.')],
                    ['⌂', __('Small moves'), __('A simpler way to move the essentials across town.')],
                    ['▰', __('Building materials'), __('Get practical supplies to the right place.')],
                    ['✳', __('Event items'), __('Tables, décor, and all the details for your big day.')],
                ] as [$icon, $title, $description])
                    <article class="service-card reveal">
                        <span class="service-icon" aria-hidden="true">{{ $icon }}</span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $description }}</p>
                        <span class="card-arrow" aria-hidden="true">↗</span>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section-dark">
        <div class="container">
            <div class="section-heading section-heading-inverse reveal">
                <p class="eyebrow">{{ __('The little things matter') }}</p>
                <h2>{{ __('Why people choose :brand.', ['brand' => config('transport.brand.name')]) }}</h2>
                <p>{{ __('Good delivery is more than getting from here to there. It\'s the care you feel along the way.') }}</p>
            </div>
            <div class="benefit-grid">
                @foreach ([
                    ['◷', __('On-time arrivals'), __('We respect your schedule and keep you informed.')],
                    ['♡', __('Careful handling'), __('Your items are treated like they belong in our home.')],
                    ['₵', __('Clear estimates'), __('Know the expected price before your team confirms.')],
                    ['▣', __('Cash on delivery'), __('Choose cash collection for eligible deliveries.')],
                    ['☏', __('WhatsApp support'), __('Reach a real person when you need an update.')],
                    ['⌖', __('Local knowledge'), __('Friendly drivers who know the neighbourhoods.')],
                ] as [$icon, $title, $description])
                    <article class="benefit-card reveal">
                        <span class="benefit-icon" aria-hidden="true">{{ $icon }}</span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $description }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="stats-strip">
        <div class="container stats-grid">
            <div><strong>{{ config('transport.stats.deliveries') }}</strong><span>{{ __('deliveries completed') }}</span></div>
            <div><strong>{{ config('transport.stats.cities') }}</strong><span>{{ __('cities covered') }}</span></div>
            <div><strong>{{ config('transport.stats.customers') }}</strong><span>{{ __('happy customers') }}</span></div>
            <p>{{ __('Real people, real local journeys.') }}</p>
        </div>
    </section>

    <section class="section section-white" id="coverage">
        <div class="container coverage-layout">
            <div class="coverage-copy reveal">
                <p class="eyebrow">{{ __('Around the corner, and beyond') }}</p>
                <h2>{{ __('Local routes.') }} <span>{{ __('Thoughtful service.') }}</span></h2>
                <p>{{ __('Choose a city to see where our team can help. Not seeing your route? Ask us for a custom quote.') }}</p>
                <a class="text-link" href="https://wa.me/{{ config('transport.contact.whatsapp') }}" target="_blank" rel="noopener">{{ __('Ask about your city') }} <span aria-hidden="true">→</span></a>
            </div>
            <div class="city-grid reveal">
                @foreach ($cities as $city)
                    <details class="city-card">
                        <summary><span class="city-pin">⌖</span>{{ $city }}<span class="city-plus">+</span></summary>
                        <p>{{ __('Local pickups and deliveries in :city. Select your route in the estimate form to check availability.', ['city' => $city]) }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section-soft reviews-section">
        <div class="container" x-data="{
            activeReview: 0,
            reviews: [
                { quote: @js(__('Booking was straightforward and the driver handled my furniture with real care. I would use them again.')), name: 'Salma A.', detail: @js(__('Home delivery')) },
                { quote: @js(__('Our shop needed stock moved quickly. The team kept us updated from pickup to drop-off.')), name: 'Youssef R.', detail: @js(__('Small business owner')) },
                { quote: @js(__('Friendly service, clear communication, and everything arrived right on time.')), name: 'Nadia E.', detail: @js(__('Local customer')) }
            ],
            nextReview() { this.activeReview = (this.activeReview + 1) % this.reviews.length },
            previousReview() { this.activeReview = (this.activeReview + this.reviews.length - 1) % this.reviews.length }
        }">
            <div class="reviews-top">
                <div class="section-heading reveal">
                    <p class="eyebrow">{{ __('Kind words from the road') }}</p>
                    <h2>{{ __('Good journeys leave') }} <span>{{ __('good stories.') }}</span></h2>
                    <p class="review-placeholder-note">{{ __('Sample review content — replace with verified customer feedback before launch.') }}</p>
                </div>
            </div>
            <article class="review-card" aria-live="polite">
                <div class="review-stars" aria-label="{{ __('5 out of 5 stars') }}">★★★★★</div>
                <blockquote x-text="reviews[activeReview].quote"></blockquote>
                <div class="review-author"><span class="avatar" x-text="reviews[activeReview].name.charAt(0)"></span><span><strong x-text="reviews[activeReview].name"></strong><small x-text="reviews[activeReview].detail"></small></span></div>
                <span class="review-mark" aria-hidden="true">“</span>
            </article>
            <div class="carousel-controls">
                <button class="circle-button" type="button" aria-label="{{ __('Previous review') }}" @click="previousReview()">←</button>
                <button class="circle-button" type="button" aria-label="{{ __('Next review') }}" @click="nextReview()">→</button>
            </div>
            <div class="review-dots" aria-label="{{ __('Review selection') }}">
                <template x-for="(review, index) in reviews" :key="index">
                    <button type="button" :class="{ 'is-active': activeReview === index }" :aria-label="`${@js(__('Show review :number', ['number' => '']))}${index + 1}`" @click="activeReview = index"></button>
                </template>
            </div>
        </div>
    </section>

    <section class="section section-white" id="faq">
        <div class="container faq-layout">
            <div class="section-heading reveal">
                <p class="eyebrow">{{ __('A few helpful answers') }}</p>
                <h2>{{ __('Good to') }} <span>{{ __('know.') }}</span></h2>
                <p>{{ __('Still have a question? Our team is one message away.') }}</p>
                <a class="text-link" href="https://wa.me/{{ config('transport.contact.whatsapp') }}" target="_blank" rel="noopener">{{ __('Chat with our team') }} <span aria-hidden="true">→</span></a>
            </div>
            <div class="faq-list reveal">
                @foreach ([
                    [__('What can I send with the mini truck?'), __('Furniture, appliances, shop goods, building materials, event items, and the essentials for a small move. Tell us what you have in the request form.')],
                    [__('How is my delivery price calculated?'), __('For listed city pairs, we show an estimated range. Stairs, loading help, and waiting time may add fees. Our team confirms your final price before the delivery.')],
                    [__('Can I pay cash on delivery?'), __('Yes. Choose cash on delivery in the request form and let us know the amount to collect. Our team will confirm the details with you.')],
                    [__('Can I follow my delivery?'), __('After submitting a request, you will receive a tracking code. Use it on the tracking page to see the latest delivery status.')],
                    [__('What if my city pair is not listed?'), __('Submit your route as a quote request. Our team will check availability and get back to you with the details.')],
                ] as [$question, $answer])
                    <details class="faq-item">
                        <summary>{{ $question }}<span aria-hidden="true">+</span></summary>
                        <p>{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <section class="final-cta">
        <div class="container final-cta-inner reveal">
            <div>
                <p class="eyebrow eyebrow-light">{{ __('Let\'s get it moving') }}</p>
                <h2>{{ __('Ready to move your items?') }}</h2>
                <p>{{ __('Tell us where it starts. We\'ll help with the rest.') }}</p>
            </div>
            <div class="final-cta-actions">
                <a class="button button-light" href="{{ route('requests.create') }}">{{ __('Request a delivery') }} <span aria-hidden="true">→</span></a>
                <a class="button button-outline-light" href="https://wa.me/{{ config('transport.contact.whatsapp') }}" target="_blank" rel="noopener">{{ __('WhatsApp us') }}</a>
            </div>
            <span class="cta-decoration" aria-hidden="true">↗</span>
        </div>
    </section>
</main>

<footer class="site-footer">
    <div class="container footer-main">
        <div class="footer-brand">
            <a class="brand brand-light" href="{{ route('home') }}"><span class="brand-mark">A</span><span>{{ config('transport.brand.name') }}</span></a>
            <p>{{ __('Good things, going places.') }}</p>
        </div>
        <div class="footer-column"><strong>{{ __('Explore') }}</strong><a href="#services">{{ __('Services') }}</a><a href="#how-it-works">{{ __('How it works') }}</a><a href="#coverage">{{ __('Coverage') }}</a><a href="#faq">{{ __('FAQ') }}</a></div>
        <div class="footer-column"><strong>{{ __('Get in touch') }}</strong><a href="tel:{{ config('transport.contact.phone') }}">{{ config('transport.contact.phone') }}</a><a href="mailto:{{ config('transport.contact.email') }}">{{ config('transport.contact.email') }}</a><a href="https://wa.me/{{ config('transport.contact.whatsapp') }}" target="_blank" rel="noopener">{{ __('WhatsApp support') }}</a></div>
        <div class="footer-column footer-language"><strong>{{ __('Language') }}</strong>@include('partials.language-switcher', ['id' => 'footer-language'])<div class="social-links"><a href="https://www.instagram.com/allo__honda?gwpx=MWYydnU1cWE4NTZ4" aria-label="{{ __('Instagram') }}">ig</a><a href="https://www.tiktok.com/@transport_abdelilah?_r=1&_t=ZS-9C3YvMVMPnI" aria-label="{{ __('TikTok') }}"><svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.03 1.72 4.12 1.1 1.07 2.61 1.53 4.03 1.68v4.02c-1.33-.04-2.66-.32-3.9-.83-.54-.22-1.05-.5-1.55-.79-.01 2.71.01 5.41-.02 8.11-.07 1.3-.5 2.59-1.24 3.66-1.2 1.77-3.29 2.92-5.43 2.96-1.32.08-2.64-.28-3.77-.95-1.88-1.11-3.18-3.16-3.2-5.36-.04-1.37.35-2.74 1.11-3.88 1.22-1.87 3.4-3.06 5.63-3.02.2-.01.4-.01.6 0 .02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.64.43-1.13 1.1-1.29 1.85-.13.62-.09 1.29.2 1.86.46.98 1.49 1.69 2.58 1.74.73.05 1.49-.15 2.06-.62.73-.59 1.08-1.55 1.06-2.47.02-4.25.01-8.5.02-12.75.01-.99.01-1.97.03-2.96z"/></svg></a></div></div>
    </div>
    <div class="container footer-bottom"><span>© {{ now()->year }} {{ config('transport.brand.name') }}. {{ __('Made for the road ahead.') }}</span><span>{{ __('Track a delivery') }}</span><form class="footer-track" action="#" onsubmit="event.preventDefault(); window.location.href = '{{ url('/track') }}/' + encodeURIComponent(this.code.value)"><label class="sr-only" for="tracking-code">{{ __('Tracking code') }}</label><input id="tracking-code" name="code" placeholder="{{ __('Tracking code') }}" required><button type="submit" aria-label="{{ __('Track delivery') }}">{{ __('Go') }}</button></form></div>
</footer>

<a class="whatsapp-float" href="https://wa.me/{{ config('transport.contact.whatsapp') }}" target="_blank" rel="noopener" aria-label="{{ __('Chat with our team') }}"><span>◉</span><small>{{ __('Chat with us') }}</small></a>
@endsection
