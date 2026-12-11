@extends('layouts.app')

@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@section('og_type', 'article')
@section('og_image', $seo['image'] ?? asset('media/lax-monogram.png'))
@push('meta')
    <meta property="article:published_time" content="{{ $seo['published'] }}">
    <meta property="article:modified_time" content="{{ $seo['modified'] }}">
    @if ($post->category)<meta property="article:section" content="{{ $post->category }}">@endif
    <meta name="twitter:title" content="{{ $post->title }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
@endpush
@push('jsonld'){!! \App\Support\Seo::jsonLd($seo['schema']) !!}@endpush
@push('styles')
    <link rel="stylesheet" href="{{ asset_v('css/posts.css') }}">
@endpush

@section('content')
@php
    $share = rawurlencode($post->url);
    $shareText = rawurlencode($post->title);
@endphp
<article class="post">
    <header class="post-head">
        <div class="container post-narrow">
            <div class="crumbs"><a href="{{ route('home') }}">Home</a><span class="sep">✦</span><a href="{{ route($section['index']) }}">{{ $section['label'] }}</a></div>
            @if ($post->category)<a class="pc-cat" href="{{ route($section['index'], ['category' => $post->category_slug]) }}">{{ $post->category }}</a>@endif
            <h1 class="display">{{ $post->title }}</h1>
            @if ($post->excerpt)<p class="post-lead">{{ $post->excerpt }}</p>@endif
            <div class="post-byline">
                <span>By <b>{{ $post->author_name }}</b></span>
                <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time>
                <span>{{ $post->reading_minutes }} min read</span>
            </div>
        </div>
    </header>

    @if ($post->image_url)
        <div class="container post-wide">
            <figure class="post-figure"><img src="{{ $post->image_url }}" alt="{{ $post->image_alt ?: $post->title }}" width="1200" height="675" fetchpriority="high"></figure>
        </div>
    @endif

    <div class="container post-narrow">
        <div class="post-body">{!! $post->html !!}</div>

        <div class="post-share" aria-label="Share this article">
            <span>Share</span>
            <a href="https://wa.me/?text={{ $shareText }}%20{{ $share }}" target="_blank" rel="noopener">WhatsApp</a>
            <a href="https://www.facebook.com/sharer/sharer.php?u={{ $share }}" target="_blank" rel="noopener">Facebook</a>
            <a href="https://twitter.com/intent/tweet?url={{ $share }}&text={{ $shareText }}" target="_blank" rel="noopener">X</a>
        </div>

        <aside class="post-author" aria-label="About the author">
            <img src="{{ asset('media/lax-monogram.png') }}" alt="" width="400" height="336" loading="lazy">
            <div>
                <b>{{ $post->author_name }}</b>
                @if ($post->author_role)<span>{{ $post->author_role }}</span>@endif
                <p>{{ $section['type'] === 'blog' ? 'Guides written for customers of LAX Jewellers, F-7 Markaz, Islamabad. They are general information, not financial advice.' : 'Updates from LAX Jewellers, F-7 Markaz, Islamabad.' }}</p>
            </div>
        </aside>
    </div>

    <section class="post-next" aria-labelledby="next-title">
        <div class="container post-wide">
            <div class="posts-cta">
                <div>
                    <h2 class="display" id="next-title">{{ $section['type'] === 'blog' ? 'See today’s gold rate' : 'Explore our collections' }}</h2>
                    <p>{{ $section['type'] === 'blog' ? 'Check the 24K, 22K, 21K and 18K rates, or browse pieces with their purity and weight listed.' : 'Browse gold and silver jewellery, gold bars and silver bars at LAX Jewellers.' }}</p>
                </div>
                <div class="posts-cta-btns">
                    @if ($section['type'] === 'blog')<a href="{{ route('rate.gold') }}" class="btn btn-gold">Gold rate today</a>@endif
                    <a href="{{ route('shop.category', ['parent' => 'gold-jewellery']) }}" class="btn btn-light">Gold jewellery</a>
                    <a href="{{ route('shop.category', ['parent' => 'gold-bars']) }}" class="btn btn-light">Gold bars</a>
                </div>
            </div>

            @if ($related->isNotEmpty())
                <h2 class="display post-related-title">Related {{ $section['type'] === 'blog' ? 'articles' : 'news' }}</h2>
                <div class="pc-grid">
                    @foreach ($related as $item)
                        @include('posts._card', ['post' => $item, 'section' => $section])
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</article>
@endsection