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
            <p class="rp-lead">Diamonds are priced stone by stone, not by a daily rate. Here is what decides the price, an indicative price guide from published sources, and how to get a price for a piece you like.</p>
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
                <b>No live diamond rate.</b> There is no daily market rate for diamonds like there is for gold and silver, and we have no verified live price feed for them. Below is an <b>indicative price guide</b> built from published sources, with their dates, currency and units shown. It is not a live rate and it is not a LAX Jewellers price list.
            </div>
        </div>
    </section>

    @php
        $guide = config('diamond_guide');
        $range = fn ($r) => $r ? '$'.number_format($r[0]).' – $'.number_format($r[1]) : '—';
        $researched = \Illuminate\Support\Carbon::parse($guide['researched_on'])->format('j F Y');
    @endphp
    <section class="rp-section rp-guide" id="price-guide" aria-labelledby="rp-guide-title">
        <div class="container">
            <h2 class="display rp-center" id="rp-guide-title">Indicative diamond price guide</h2>
            <p class="rp-center rp-sub">Ranges published by the sources below, researched on {{ $researched }}. <b>Not live prices.</b> Currency, units and dates are shown for each source.</p>

            <div class="rp-guide-tabs">
                <h3 id="diamond-price-pkr">Diamond price in PKR</h3>
                @include('partials.diamond-pkr', ['pkr' => $pkr])

                <h3>Natural round diamonds, in dollars as published</h3>
                <div class="rp-table-wrap">
                    <table class="rp-table rp-table-guide">
                        <caption class="sr-only">Indicative natural round diamond prices by carat weight, from two published guides</caption>
                        <thead>
                            <tr><th scope="col">Carat</th><th scope="col">Brilliant Earth<small>total price</small></th><th scope="col">Diamond Pro<small>per carat</small></th><th scope="col">Diamond Pro<small>total price</small></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($guide['natural'] as $row)
                                <tr>
                                    <th scope="row">{{ $row['carat'] }} ct</th>
                                    <td data-label="Brilliant Earth, total">{{ $range($row['be_total']) }}</td>
                                    <td data-label="Diamond Pro, per carat">{{ $range($row['dp_per_ct']) }}</td>
                                    <td data-label="Diamond Pro, total">{{ $range($row['dp_total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <h3>Lab-grown diamonds</h3>
                <div class="rp-table-wrap">
                    <table class="rp-table rp-table-guide">
                        <caption class="sr-only">Indicative lab-grown diamond prices by carat weight, from Brilliant Earth</caption>
                        <thead><tr><th scope="col">Carat</th><th scope="col">Brilliant Earth<small>total price</small></th></tr></thead>
                        <tbody>
                            @foreach ($guide['lab'] as $row)
                                <tr><th scope="row">{{ $row['carat'] }} ct</th><td data-label="Brilliant Earth, total">{{ $range($row['be_total']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <ul class="rp-guide-notes">
                <li><b>Wide ranges.</b> Each range runs from a lower-grade stone to a top-grade one, so one carat weight can cost very different amounts. The two sources also differ, because they cover different stock and grades.</li>
                <li><b>The 4Cs, certification and the seller decide the price.</b> Carat, cut, clarity and colour set a diamond's value together (GIA), and an independent grading report, the seller's margin and the stone's finish all move the final price.</li>
                <li><b>Not Pakistani market prices.</b> These are overseas retail guides, shown in the dollars the sources use. We found no reliable published price per carat for diamonds in Pakistan, so none is shown. Local prices depend on the seller, certification, import costs and taxes. <a href="{{ route('page.contact') }}">Ask us for a quote</a> on a specific stone or piece.</li>
            </ul>

            <div class="rp-market">
                <h3>Market direction: {{ $guide['market']['period'] }}</h3>
                <p>According to Rapaport's RAPI asking-price index, in {{ $guide['market']['period'] }}
                    @foreach ($guide['market']['items'] as $item){{ $loop->first ? '' : ($loop->last ? ' and ' : ', ') }}the {{ $item['size'] }} index {{ $item['words'] }} {{ ltrim($item['change'], '+-') }}@endforeach.
                    This shows the direction of asking prices, not the price of a stone.</p>
            </div>

            <h3 class="rp-src-title">Sources</h3>
            <ul class="rp-sources">
                @foreach ($guide['sources'] as $src)
                    <li>
                        <a href="{{ $src['url'] }}" target="_blank" rel="noopener nofollow">{{ $src['name'] }}</a>
                        <span>{{ $src['dated'] }} · Currency: {{ $src['currency'] }} · Unit: {{ $src['unit'] }}</span>
                        <em>{{ $src['basis'] }}</em>
                    </li>
                @endforeach
            </ul>
            <p class="rp-foot">Trade benchmarks:
                @foreach ($guide['benchmarks'] as $b)<a href="{{ $b['url'] }}" target="_blank" rel="noopener nofollow">{{ $b['name'] }}</a> ({{ $b['note'] }}){{ $loop->last ? '.' : ' ' }}@endforeach
            </p>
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