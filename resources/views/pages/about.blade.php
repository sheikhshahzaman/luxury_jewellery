@extends('layouts.app')

@php
    $seo = \App\Support\Seo::page('about');
    $arrow = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>';
    $mapLink = trim((string) setting('map_link_url'));
    $mapLink = filter_var($mapLink, FILTER_VALIDATE_URL) ? $mapLink : route('page.contact');
@endphp
@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@push('jsonld'){!! \App\Support\Seo::jsonLd($seo['schema']) !!}@endpush
@push('styles')
    <link rel="stylesheet" href="{{ asset_v('css/story.css') }}">
@endpush

@section('content')
<div class="st">

    {{-- 1 · Opening --}}
    <section class="st-hero" aria-labelledby="st-title">
        <span class="st-spark s1" aria-hidden="true"></span><span class="st-spark s2" aria-hidden="true"></span>
        <div class="container st-hero-grid">
            <div class="st-hero-copy">
                <div class="crumbs"><a href="{{ route('home') }}">Home</a><span class="sep">✦</span>Our story</div>
                <p class="st-kicker">Our Story</p>
                <h1 class="display" id="st-title">A New Way to Experience Gold and Silver</h1>
                <div class="st-rule" aria-hidden="true"></div>
                <p class="st-lead">At LAX Jewellers, our story began with a simple belief: buying jewellery should be about the beauty of the piece and the value of the gold, not unnecessary extra charges.</p>
            </div>
            <div class="st-arches" aria-hidden="true">
                @foreach (['gold-ring' => 'a1', 'gold-bangle' => 'a2', 'silver-necklace' => 'a3'] as $key => $cls)
                    @if (! empty($photos[$key]))
                        <div class="st-arch {{ $cls }}"><img src="{{ $photos[$key] }}" alt="" width="320" height="440" @if ($cls !== 'a1') loading="lazy" @endif></div>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    {{-- 2 · Honesty and the mission --}}
    <section class="st-mission" aria-labelledby="st-mission-title">
        <div class="container st-mission-grid">
            <div class="st-honest reveal">
                <span class="st-num" aria-hidden="true">01</span>
                <p>We started LAX with a vision to bring honesty, transparency, and trust back to jewellery shopping. We believe customers deserve to know exactly what they are paying for, without confusing pricing or unexpected costs.</p>
            </div>
            <aside class="st-promise reveal">
                <div class="st-promise-tag" id="st-mission-title">Our mission</div>
                <div class="st-promise-mark" aria-hidden="true"><span></span><span></span></div>
                <p>That is why we are committed to offering gold jewellery without polish and making charges, helping customers enjoy the beauty of gold with greater value and confidence.</p>
                <ul class="st-promise-points" aria-label="Our commitment">
                    <li>Without polish charges</li>
                    <li>Without making charges</li>
                </ul>
            </aside>
        </div>
    </section>

    {{-- 3 · More than jewellery, and the collection --}}
    <section class="st-more" aria-labelledby="st-more-title">
        <div class="container">
            <div class="st-more-head reveal">
                <div class="eyebrow">Gold · Silver · Diamonds</div>
                <h2 class="display" id="st-more-title">More Than Just Jewellery</h2>
            </div>
            <div class="st-more-grid">
                <p class="st-pull reveal">For us, jewellery is more than gold and silver. It represents love, memories, celebrations, achievements, and traditions that connect generations.</p>
                <p class="st-more-text reveal">Whether you are choosing a special gift, celebrating an important moment, or investing in precious metals, we want every experience with LAX Jewellers to feel simple, personal, and trustworthy.</p>
            </div>
            <p class="st-collection-line reveal">Our collection brings together carefully selected gold jewellery, 925 sterling silver jewellery, diamonds, gold bars, and silver bars.</p>
            <div class="st-tiles">
                @foreach ($tiles as [$label, $url, $image])
                    <a href="{{ $url }}" class="st-tile reveal">
                        <span class="st-tile-img"><img src="{{ $image ?: 'https://placehold.co/600x780?text='.urlencode($label) }}" alt="{{ $label }}" loading="lazy" width="600" height="780"></span>
                        <span class="st-tile-name">{{ $label }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4 · Vision --}}
    <section class="st-vision" aria-labelledby="st-vision-title">
        <span class="st-vision-mark" aria-hidden="true">PAKISTAN</span>
        <div class="container st-vision-inner">
            <div class="st-vision-head reveal">
                <div class="eyebrow">Looking ahead</div>
                <h2 class="display" id="st-vision-title">Our Vision for Pakistan</h2>
                <div class="st-vision-line" aria-hidden="true"></div>
            </div>
            <div class="st-vision-cols">
                <p class="st-vision-big reveal">We have a bigger vision than opening a jewellery store. We want to build a Pakistani jewellery brand that people can trust for quality, transparent pricing, and a better shopping experience.</p>
                <p class="st-vision-text reveal">Our ambition is to become one of Pakistan's most recognised jewellery brands by putting our customers first and building lasting relationships through honesty and value.</p>
            </div>
            <div class="st-vision-place reveal">
                <img src="{{ asset('media/lax-monogram.png') }}" alt="" width="400" height="336" loading="lazy">
                <p>Based in F-7 Markaz, Islamabad, LAX Jewellers welcomes everyone who believes that true luxury should come with trust.</p>
                <a href="{{ $mapLink }}" class="st-place-link" @if ($mapLink !== route('page.contact')) target="_blank" rel="noopener" @endif>Find us on the map {!! $arrow !!}</a>
            </div>
        </div>
    </section>

    {{-- 5 · Closing --}}
    <section class="st-final" aria-labelledby="st-final-title">
        <div class="container st-final-inner reveal">
            <div class="st-final-ornament" aria-hidden="true"><i></i><b>✦</b><i></i></div>
            <h2 class="display" id="st-final-title">The Beauty of Gold. The Grace of Silver.</h2>
            <p class="st-final-text">Every piece has a story. We are here to help you make yours special.</p>
            <p class="st-welcome">Welcome to LAX Jewellers.</p>
            <div class="st-final-ctas">
                <a href="{{ route('home') }}#collections" class="btn btn-gold">Explore Our Jewellery Collections {!! $arrow !!}</a>
                <a href="{{ route('shop.category', ['parent' => 'gold-jewellery']) }}" class="btn btn-ghost">Shop Gold Jewellery</a>
                <a href="{{ route('shop.category', ['parent' => 'silver-jewellery']) }}" class="btn btn-ghost">Shop Silver Jewellery</a>
            </div>
        </div>
    </section>
</div>
@endsection
