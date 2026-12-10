@extends('layouts.app')

@section('title', __('Track delivery').' | '.config('transport.brand.name'))

@section('content')
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ config('transport.brand.name') }} {{ __('Home') }}"><span class="brand-mark">A</span><span>{{ config('transport.brand.name') }}</span></a>
        @include('partials.language-switcher', ['id' => 'header-language'])
        <a class="button button-primary button-small" href="{{ route('home') }}">{{ __('Back to home') }} <span aria-hidden="true">→</span></a>
    </div>
</header>
<main class="tracking-page">
    <div class="container tracking-container">
        <div class="tracking-heading">
            <p class="eyebrow">{{ __('Your delivery, at a glance') }}</p>
            <h1>{{ __('Follow the journey.') }}</h1>
            <p>{{ __('Tracking code :code', ['code' => '']) }}<strong>{{ $deliveryRequest->tracking_code }}</strong></p>
        </div>
        <section class="tracking-card">
            <div class="tracking-route">
                <div><small>{{ __('PICKUP') }}</small><strong>{{ $deliveryRequest->pickup_city }}</strong><span>{{ $deliveryRequest->pickup_address }}</span></div>
                <span class="route-arrow" aria-hidden="true">→</span>
                <div><small>{{ __('DROP-OFF') }}</small><strong>{{ $deliveryRequest->dropoff_city }}</strong><span>{{ $deliveryRequest->dropoff_address }}</span></div>
            </div>
            <div class="timeline">
                @php($currentStatusIndex = array_search($deliveryRequest->status, array_keys($statuses), true))
                @foreach ($statuses as $status => $label)
                    <div class="timeline-step {{ $loop->index <= $currentStatusIndex ? 'is-complete' : '' }} {{ $status === $deliveryRequest->status ? 'is-current' : '' }}">
                        <span class="timeline-marker">@if ($loop->index < $currentStatusIndex)✓@else{{ $loop->index + 1 }}@endif</span>
                        <div>
                            <strong>{{ $label }}</strong>
                            @if ($status === 'received')
                                <small>{{ $deliveryRequest->created_at->locale(app()->getLocale())->translatedFormat('j M Y · g:i A') }}{{ $status === $deliveryRequest->status ? ' · '.__('Current status') : '' }}</small>
                            @elseif ($status === $deliveryRequest->status)
                                <small>{{ __('Current status') }}</small>
                            @else
                                <small>{{ __('We\'ll update this as your delivery progresses.') }}</small>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="tracking-card-footer"><span>{{ __('Need an update?') }}</span><a class="button button-primary button-small" href="https://wa.me/{{ config('transport.contact.whatsapp') }}" target="_blank" rel="noopener">{{ __('Message our team') }}</a></div>
        </section>
    </div>
</main>
@endsection
