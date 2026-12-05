@extends('layouts.app')

@php
    $seo = \App\Support\Seo::page('gold-rate');
    $seo['schema'][] = array_filter([
        '@type' => 'WebPage', 'name' => $seo['title'], 'url' => $seo['canonical'], 'description' => $seo['description'],
        'dateModified' => data_get($table, 'updated_at')?->toIso8601String(),
    ]);
@endphp
@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@section('og_image', (string) data_get($bars, 'products.0.image_url', ''))
@push('jsonld'){!! \App\Support\Seo::jsonLd($seo['schema']) !!}@endpush
@push('scripts')
    <script src="{{ asset_v('js/rate-calc.js') }}" defer></script>
@endpush
@push('styles')
    <link rel="stylesheet" href="{{ asset_v('css/rate-pages.css') }}">
@endpush

@section('content')
<div class="rp rp-gold">
    <section class="rp-hero" aria-labelledby="rp-title">
        <div class="container">
            <div class="crumbs"><a href="{{ route('home') }}">Home</a><span class="sep">✦</span>Gold rate today in Pakistan</div>
            <p class="rp-kicker">Gold · PKR</p>
            <h1 class="display" id="rp-title">Gold rate today in Pakistan</h1>
            <p class="rp-lead">Today’s 24K, 22K, 21K and 18K gold rates from LAX Jewellers, Islamabad, per tola, per 10 grams and per gram.</p>
            @include('partials.rate-nav', ['active' => 'gold'])
        </div>
    </section>
    <section class="rp-section rp-board" aria-labelledby="rp-board-title">
        <div class="container rp-wide">
            <div class="rp-duo @if (! $table) is-single @endif">
                <div class="rp-col">
                    <h2 class="display" id="rp-board-title">Gold rate by purity</h2>
                    @include('partials.rate-table', ['table' => $table, 'first' => 'Gold purity'])
                </div>
                @if ($table)
                    <div class="rp-col rp-col-calc">
                        <h2 class="display" id="rp-calc-title">Gold Rate Calculator</h2>
                        @include('partials.rate-calculator', ['table' => $table])
                    </div>
                @endif
            </div>
        </div>
    </section>
    @include('partials.rate-bars', ['bars' => $bars, 'metal' => 'gold', 'heading' => 'Gold bars', 'lead' => 'Gold bars priced from today’s gold rate, in sizes from 1 gram to 1 kg. Each bar links to its own product page.'])
    @include('partials.rate-article')
    @include('partials.rate-links', ['heading' => 'Shop gold at today’s rate', 'collections' => $collections, 'extra' => [['Silver rate today', route('rate.silver')], ['Diamond price guide', route('rate.diamond')], ['Gold bars', route('shop.category', ['parent' => 'gold-bars'])], ['Live rates', route('rates.index')]]])
    @include('partials.rate-faq')
</div>
@endsection
