@extends('layouts.app')

@php $seo = \App\Support\Seo::page('offers'); @endphp
@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@push('jsonld'){!! \App\Support\Seo::jsonLd($seo['schema']) !!}@endpush

@section('content')
<div class="page-strip">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a><span class="sep">✦</span>Offers</div>
        <h1 class="display">{{ setting('offers_title', 'Offers & coupons') }}</h1>
    </div>
</div>

<div class="container" style="padding:56px 0 96px">
    <p style="color:var(--moss);max-width:56ch;margin-bottom:40px">{{ setting('offers_intro', 'Copy a code below and paste it in your cart to save on your next order. Codes are limited — use them while they last.') }}</p>

    @if ($coupons->isEmpty() && $offerCards === [])
        <div class="empty">
            <span class="gem">✦</span>
            <h3>No active offers right now</h3>
            <p>Join our newsletter and we will let you know the moment a new code goes live.</p>
            <a href="{{ route('home') }}#collections" class="btn btn-solid">Shop the collection</a>
        </div>
    @else
        <div class="offers-grid">
            {{-- Automatic offers: no code needed (rules and amounts are set in Admin → Settings → Offers & packaging). --}}
            @foreach ($offerCards as $card)
                <div class="offer-card reveal">
                    <div class="offer-badge">{{ $card['badge'] }}</div>
                    <div class="offer-body">
                        <div class="offer-terms">
                            @foreach ($card['terms'] as $term)
                                <span>{{ $term }}</span>
                            @endforeach
                        </div>
                        <div class="offer-code">
                            <code>No code needed</code>
                        </div>
                    </div>
                </div>
            @endforeach
            @foreach ($coupons as $coupon)
                <div class="offer-card reveal">
                    <div class="offer-badge">{{ $coupon->summary }}</div>
                    <div class="offer-body">
                        <div class="offer-terms">
                            @if ($coupon->min_order)
                                <span>On orders over {{ price_format($coupon->min_order) }}</span>
                            @else
                                <span>On any order</span>
                            @endif
                            @if ($coupon->expires_at)
                                <span>Ends {{ $coupon->expires_at->format('M j, Y') }}</span>
                            @endif
                        </div>
                        <div class="offer-code">
                            <code>{{ $coupon->code }}</code>
                            <button type="button" class="offer-copy" data-code="{{ $coupon->code }}">Copy</button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @if ($offerCards !== [])
            <p class="form-note" style="margin-top:34px">
                Offers apply automatically in your cart. Shopping discounts are not combined with each other or with a coupon code: you get the larger one.
                @if ($packagingFee > 0)
                    Gold and Silver Bars carry a packaging charge of {{ price_format($packagingFee) }} {{ $packagingPerBar ? 'per bar' : 'per order' }}, shown separately from the bar's price.
                @endif
            </p>
        @endif
        <p class="form-note" style="margin-top:{{ $offerCards !== [] ? '14' : '34' }}px">Have a code already? <a href="{{ route('cart.index') }}">Go to your cart</a> to apply it at checkout.</p>
    @endif
</div>

@include('partials.seo-content')
@endsection
