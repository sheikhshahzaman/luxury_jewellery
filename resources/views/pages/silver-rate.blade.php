@extends('layouts.app')

@php
    $seo = \App\Support\Seo::page('silver-rate');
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
@push('styles')
    <link rel="stylesheet" href="{{ asset_v('css/rate-pages.css') }}">
@endpush

@section('content')
<div class="rp rp-silver">
    <section class="rp-hero" aria-labelledby="rp-title">
        <div class="container">
            <div class="crumbs"><a href="{{ route('home') }}">Home</a><span class="sep">✦</span>Silver rate today in Pakistan</div>
            <p class="rp-kicker">Silver · PKR</p>
            <h1 class="display" id="rp-title">Silver rate today in Pakistan</h1>
            <p class="rp-lead">Today’s silver rate from LAX Jewellers, Islamabad, per tola, per 10 grams and per gram, for pure and sterling silver.</p>
            @include('partials.rate-nav', ['active' => 'silver'])
        </div>
    </section>
    <section class="rp-section rp-board" aria-labelledby="rp-board-title">
        <div class="container rp-narrow">
            <h2 class="display" id="rp-board-title">Silver rate by purity</h2>
            @include('partials.rate-table', ['table' => $table, 'first' => 'Silver purity'])
        </div>
    </section>
    @include('partials.rate-bars', ['bars' => $bars, 'metal' => 'silver', 'heading' => 'Silver bars', 'lead' => 'Silver bars priced from today’s silver rate, in sizes from 1 gram to 1 kg. Each bar links to its own product page.'])
    @include('partials.rate-article')
    @include('partials.rate-links', ['heading' => 'Shop silver at today’s rate', 'collections' => $collections, 'extra' => [['Gold rate today', route('rate.gold')], ['Silver bars', route('shop.category', ['parent' => 'silver-bars'])], ['Live rates', route('rates.index')]]])
    @include('partials.rate-faq')
</div>
@endsection
