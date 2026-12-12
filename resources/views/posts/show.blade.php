@extends('layouts.app')

@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@section('og_type', 'article')
@section('html_lang', ($locale ?? 'en') === 'ur' ? 'ur-Latn' : 'en')
@section('og_image', $seo['image'] ?? asset('media/lax-monogram.png'))
@push('meta')
    {{-- The two language versions of a Gold Information article point at each other --}}
    @foreach ($alternates ?? [] as $hreflang => $altUrl)
        <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $altUrl }}">
    @endforeach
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
    $isUr = ($locale ?? 'en') === 'ur';
    // The words around the article. The site's own header, menu and footer stay as they are.
    $ui = $isUr ? [
        'section' => 'Gold ki Maloomat', 'by' => 'Likhne wale', 'read' => 'min parhne ka waqt', 'share' => 'Share karein',
        'about' => 'Mussanif ke bare mein',
        'blog_about' => 'Yeh guides LAX Jewellers, F-7 Markaz, Islamabad ke customers ke liye likhi gayi hain. Yeh aam maloomat hain, financial advice nahi.',
        'cta_title' => 'Aaj ka gold rate dekhein',
        'cta_text' => '24K, 22K, 21K aur 18K ke rates dekhein, ya woh pieces browse karein jin par purity aur weight likha hota hai.',
        'rate' => 'Aaj ka gold rate', 'jewellery' => 'Gold jewellery', 'bars' => 'Gold bars', 'related' => 'Mazeed guides',
        'lang_label' => 'Article ki zaban',
    ] : [
        'section' => $section['label'], 'by' => 'By', 'read' => 'min read', 'share' => 'Share',
        'about' => 'About the author',
        'blog_about' => 'Guides written for customers of LAX Jewellers, F-7 Markaz, Islamabad. They are general information, not financial advice.',
        'cta_title' => 'See today’s gold rate',
        'cta_text' => 'Check the 24K, 22K, 21K and 18K rates, or browse pieces with their purity and weight listed.',
        'rate' => 'Gold rate today', 'jewellery' => 'Gold jewellery', 'bars' => 'Gold bars', 'related' => 'Related articles',
        'lang_label' => 'Article language',
    ];
@endphp
<article class="post">
    <header class="post-head">
        <div class="container post-narrow">
            <div class="crumbs"><a href="{{ route('home') }}">Home</a><span class="sep">✦</span><a href="{{ route($section['index']) }}">{{ $ui['section'] }}</a></div>
            @if ($post->category)<a class="pc-cat" href="{{ route($section['index'], ['category' => $post->category_slug]) }}">{{ $post->category }}</a>@endif
            <h1 class="display">{{ $post->title }}</h1>
            @if ($post->excerpt)<p class="post-lead">{{ $post->excerpt }}</p>@endif
            <div class="post-byline">
                <span>{{ $ui['by'] }} <b>{{ $post->author_name }}</b></span>
                <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time>
                <span>{{ $post->reading_minutes }} {{ $ui['read'] }}</span>
            </div>
            @if (! empty($languages))
                {{-- English / Roman Urdu: each button opens the same article in that language --}}
                <nav class="lang-switch" aria-label="{{ $ui['lang_label'] }}">
                    <a href="{{ $languages['en'] }}" lang="en" hreflang="en" @if (! $isUr) class="on" aria-current="page" @endif>English</a>
                    @if ($languages['ur'])
                        <a href="{{ $languages['ur'] }}" lang="ur-Latn" hreflang="ur-Latn" @if ($isUr) class="on" aria-current="page" @endif>Roman Urdu</a>
                    @else
                        <span class="off" aria-disabled="true" title="The Roman Urdu version of this article is not available yet">Roman Urdu</span>
                    @endif
                </nav>
            @endif
        </div>
    </header>

    @if ($post->image_url)
        <div class="container post-wide">
            <figure class="post-figure"><img src="{{ $post->image_url }}" alt="{{ $post->image_alt ?: $post->title }}" width="1200" height="675" fetchpriority="high"></figure>
        </div>
    @endif

    <div class="container post-narrow">
        <div class="post-body">{!! $post->html !!}</div>

        <div class="post-share" aria-label="{{ $ui['share'] }}">
            <span>{{ $ui['share'] }}</span>
            <a href="https://wa.me/?text={{ $shareText }}%20{{ $share }}" target="_blank" rel="noopener">WhatsApp</a>
            <a href="https://www.facebook.com/sharer/sharer.php?u={{ $share }}" target="_blank" rel="noopener">Facebook</a>
            <a href="https://twitter.com/intent/tweet?url={{ $share }}&text={{ $shareText }}" target="_blank" rel="noopener">X</a>
        </div>

        <aside class="post-author" aria-label="{{ $ui['about'] }}">
            <img src="{{ asset('media/lax-monogram.png') }}" alt="" width="400" height="336" loading="lazy">
            <div>
                <b>{{ $post->author_name }}</b>
                @if ($post->author_role)<span>{{ $post->author_role }}</span>@endif
                <p>{{ $section['type'] === 'blog' ? $ui['blog_about'] : 'Updates from LAX Jewellers, F-7 Markaz, Islamabad.' }}</p>
            </div>
        </aside>
    </div>

    <section class="post-next" aria-labelledby="next-title">
        <div class="container post-wide">
            <div class="posts-cta">
                <div>
                    <h2 class="display" id="next-title">{{ $section['type'] === 'blog' ? $ui['cta_title'] : 'Explore our collections' }}</h2>
                    <p>{{ $section['type'] === 'blog' ? $ui['cta_text'] : 'Browse gold and silver jewellery, gold bars and silver bars at LAX Jewellers.' }}</p>
                </div>
                <div class="posts-cta-btns">
                    @if ($section['type'] === 'blog')<a href="{{ route('rate.gold') }}" class="btn btn-gold">{{ $ui['rate'] }}</a>@endif
                    <a href="{{ route('shop.category', ['parent' => 'gold-jewellery']) }}" class="btn btn-light">{{ $ui['jewellery'] }}</a>
                    <a href="{{ route('shop.category', ['parent' => 'gold-bars']) }}" class="btn btn-light">{{ $ui['bars'] }}</a>
                </div>
            </div>

            @if ($related->isNotEmpty())
                <h2 class="display post-related-title">{{ $section['type'] === 'blog' ? $ui['related'] : 'Related news' }}</h2>
                <div class="pc-grid">
                    @foreach ($related as $item)
                        @include('posts._card', ['post' => $item, 'section' => $section, 'locale' => $locale ?? 'en'])
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</article>
@endsection