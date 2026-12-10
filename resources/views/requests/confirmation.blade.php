@extends('layouts.app')

@section('title', __('Request received').' | '.config('transport.brand.name'))

@section('content')
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ config('transport.brand.name') }} {{ __('Home') }}"><span class="brand-mark">A</span><span>{{ config('transport.brand.name') }}</span></a>
        @include('partials.language-switcher', ['id' => 'header-language'])
        <a class="button button-primary button-small" href="{{ route('home') }}">{{ __('Back to home') }} <span aria-hidden="true">→</span></a>
    </div>
</header>
<main class="confirmation-page">
    <section class="confirmation-card">
        <div class="success-mark" aria-hidden="true">✓</div>
        <p class="eyebrow">{{ __('Request received') }}</p>
        <h1>{{ __('We\'ve got it') }} <span>{{ __('from here.') }}</span></h1>
        <p class="confirmation-lead">{{ __('Thanks, :name. Our team will review your details and confirm your delivery.', ['name' => $deliveryRequest->recipient_name]) }}</p>
        <div class="tracking-code-card">
            <span>{{ __('Your tracking code') }}</span>
            <strong>{{ $deliveryRequest->tracking_code }}</strong>
            <a href="{{ route('tracking.show', $deliveryRequest) }}">{{ __('Track your request') }} <span aria-hidden="true">→</span></a>
        </div>
        <div class="confirmation-details">
            <div><small>{{ __('ROUTE') }}</small><strong>{{ $deliveryRequest->pickup_city }} → {{ $deliveryRequest->dropoff_city }}</strong></div>
            <div><small>{{ __('DATE') }}</small><strong>{{ $deliveryRequest->scheduled_date->locale(app()->getLocale())->translatedFormat('j M Y') }} · {{ str_replace('-', ' – ', $deliveryRequest->time_slot) }}</strong></div>
            <div><small>{{ __('ESTIMATE') }}</small><strong>@if ($deliveryRequest->min_price !== null){{ number_format((float) $deliveryRequest->min_price) }} – {{ number_format((float) $deliveryRequest->max_price) }} {{ config('transport.currency') }}@else {{ __('Quote to be confirmed') }} @endif</strong></div>
        </div>
        <a class="button button-primary button-full" href="{{ $whatsAppUrl }}" target="_blank" rel="noopener">{{ __('Send details on WhatsApp') }} <span aria-hidden="true">↗</span></a>
        <a class="confirmation-home-link" href="{{ route('home') }}">{{ __('Return to homepage') }}</a>
    </section>
</main>
@endsection
