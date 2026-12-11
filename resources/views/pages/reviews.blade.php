@extends('layouts.app')

@php $seo = \App\Support\Seo::page('reviews'); @endphp
@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@push('jsonld'){!! \App\Support\Seo::jsonLd($seo['schema']) !!}@endpush
@push('styles')
    <link rel="stylesheet" href="{{ asset_v('css/reviews.css') }}">
@endpush

@section('content')
<div class="page-strip">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a><span class="sep">✦</span>Customer reviews</div>
        <h1 class="display">Customer reviews</h1>
    </div>
</div>

<div class="container cr-wrap">
    <div class="cr-head reveal">
        <div class="eyebrow">Kind words</div>
        <h2 class="display">What our customers say</h2>
        <p class="cr-lead">Real reviews from people who have shopped with LAX Jewellers in F-7 Markaz, Islamabad.</p>
        @if ($reviews->isNotEmpty())
            <div class="cr-summary" aria-label="Average rating {{ $average }} out of 5 from {{ $reviews->count() }} {{ Str::plural('review', $reviews->count()) }}">
                <span class="cr-score">{{ number_format($average, 1) }}</span>
                <span class="cr-stars" aria-hidden="true">@for ($s = 1; $s <= 5; $s++)<span @class(['on' => $s <= round($average)])>★</span>@endfor</span>
                <span class="cr-count">{{ $reviews->count() }} {{ Str::plural('review', $reviews->count()) }}</span>
            </div>
        @endif
    </div>

    @if ($reviews->isEmpty())
        <div class="empty">
            <span class="gem">✦</span>
            <h3>Reviews are on their way</h3>
            <p>We will share what our customers say here soon.</p>
            <a href="{{ route('home') }}#collections" class="btn btn-solid">Shop the collection</a>
        </div>
    @else
        <div class="cr-grid">
            @foreach ($reviews as $review)
                <article class="cr-card reveal">
                    <div class="cr-top">
                        @if ($review->photo_url)
                            <img class="cr-avatar" src="{{ $review->photo_url }}" alt="{{ $review->name }}" loading="lazy" width="52" height="52">
                        @else
                            <span class="cr-avatar cr-initials" aria-hidden="true">{{ $review->initials }}</span>
                        @endif
                        <div class="cr-who">
                            <b>{{ $review->name }}</b>
                            @if ($review->reviewed_on)
                                <time datetime="{{ $review->reviewed_on->format('Y-m-d') }}">{{ $review->reviewed_on->format('F j, Y') }}</time>
                            @endif
                        </div>
                    </div>
                    <div class="cr-stars" role="img" aria-label="Rated {{ $review->rating }} out of 5">
                        @for ($s = 1; $s <= 5; $s++)<span @class(['on' => $s <= $review->rating]) aria-hidden="true">★</span>@endfor
                    </div>
                    <p class="cr-text">{{ $review->body }}</p>
                    <div class="cr-source">
                        @if (strcasecmp($review->source, 'Google') === 0)
                            <svg width="16" height="16" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.7a14.5 14.5 0 0 1 0-9.4l-7.9-6.1a24 24 0 0 0 0 21.6l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.3 0 11.7-2.1 15.6-5.7l-7.6-5.9c-2.1 1.4-4.8 2.3-8 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
                        @endif
                        <span>Posted on {{ $review->source }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if ($googleUrl)
        <div class="cr-cta reveal">
            <p>Shopped with us? We would love to hear from you.</p>
            <a href="{{ $googleUrl }}" class="btn btn-solid" target="_blank" rel="noopener noreferrer">Write a review on Google</a>
        </div>
    @endif
</div>
@endsection