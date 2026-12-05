@extends('layouts.app')

@php
    $seo = \App\Support\Seo::page('diamond-rate');
    $seo['schema'][] = ['@type' => 'WebPage', 'name' => $seo['title'], 'url' => $seo['canonical'], 'description' => $seo['description']];
    $cs = [
        ['Carat', 'Weight', 'One carat is 0.2 grams. Price rises faster than weight: a stone twice as heavy usually costs more than twice as much, because large diamonds are rarer.', '<circle cx="12" cy="12" r="8"/><path d="M12 7v10M7 12h10"/>'],
        ['Cut', 'Shape and finish', 'Cut is how well a diamond is proportioned and polished. A well-cut stone returns more light, so it looks brighter than a poorly cut stone of the same weight.', '<path d="M12 3 5 8l7 13 7-13-7-5Z"/><path d="M5 8h14M9.5 8 12 21 14.5 8"/>'],
        ['Clarity', 'Marks inside and out', 'Clarity grades how few natural marks a diamond has. Fewer marks mean a rarer stone and a higher price; many marks can only be seen under magnification.', '<circle cx="11" cy="11" r="6"/><path d="m20 20-4.5-4.5"/>'],
        ['Colour', 'How colourless', 'White diamonds are graded for how colourless they are. The less colour a stone shows, the higher its grade and price. Fancy colours are priced separately.', '<path d="M12 3c3 4 6 6.5 6 10a6 6 0 0 1-12 0c0-3.5 3-6 6-10Z"/>'],
    ];
@endphp
@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@push('jsonld'){!! \App\Support\Seo::jsonLd($seo['schema']) !!}@endpush
@push('styles')
    <link rel="stylesheet" href="{{ asset_v('css/rate-pages.css') }}">
@endpush

@section('content')
<div class="rp rp-diamond">
    <section class="rp-hero" aria-labelledby="rp-title">
        <div class="container">
            <div class="crumbs"><a href="{{ route('home') }}">Home</a><span class="sep">✦</span>Diamond rate</div>
            <p class="rp-kicker">Diamond · pricing guide</p>
            <h1 class="display" id="rp-title">Diamond rate and price guide</h1>
            <p class="rp-lead">Diamonds are priced stone by stone, not by a daily rate. Here is what decides the price, and how to get a price for a piece you like.</p>
            @include('partials.rate-nav', ['active' => 'diamond'])
        </div>
    </section>

    <section class="rp-section rp-board" aria-labelledby="rp-cs-title">
        <div class="container">
            <h2 class="display rp-center" id="rp-cs-title">The four Cs that set a diamond’s price</h2>
            <div class="rp-cs">
                @foreach ($cs as [$name, $sub, $text, $icon])
                    <article class="rp-c">
                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true">{!! $icon !!}</svg>
                        <h3>{{ $name }}</h3>
                        <b>{{ $sub }}</b>
                        <p>{{ $text }}</p>
                    </article>
                @endforeach
            </div>
            <div class="rp-notice">
                <b>No live diamond rate.</b> There is no daily market rate for diamonds like there is for gold and silver, and we have no verified price feed for them, so we do not show one. Any price on this site is the listed price of a specific piece.
            </div>
        </div>
    </section>

    @include('partials.rate-article')

    <section class="rp-section rp-pieces" aria-labelledby="rp-pieces-title">
        <div class="container">
            <h2 class="display rp-center" id="rp-pieces-title">Diamond pieces in our store</h2>
            @if ($products->isNotEmpty())
                <p class="rp-center rp-sub">Prices below are the listed prices of these pieces.</p>
                <div class="rp-grid">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            @else
                <p class="rp-center rp-sub">We have no diamond pieces listed online at the moment, so there is no price to show. Tell us what you are looking for and we will let you know what is available.</p>
            @endif
            <div class="rp-cta">
                <a href="{{ route('page.contact') }}" class="btn btn-solid">Ask for a diamond quote</a>
                <a href="{{ route('search.index', ['q' => 'diamond']) }}" class="btn btn-ghost">Search the store</a>
            </div>
        </div>
    </section>

    @include('partials.rate-links', ['heading' => 'The setting is priced from the metal rate', 'collections' => $collections, 'extra' => [['Gold rate today', route('rate.gold')], ['Silver rate today', route('rate.silver')], ['Live rates', route('rates.index')]]])
    @include('partials.rate-faq')
</div>
@endsection