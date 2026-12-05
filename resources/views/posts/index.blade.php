@extends('layouts.app')

@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@push('jsonld'){!! \App\Support\Seo::jsonLd($seo['schema']) !!}@endpush
@push('styles')
    <link rel="stylesheet" href="{{ asset_v('css/posts.css') }}">
@endpush

@section('content')
<div class="page-strip posts-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a><span class="sep">✦</span>{{ $section['label'] }}@if ($active)<span class="sep">✦</span>{{ $active['name'] }}@endif</div>
        <p class="posts-eyebrow">{{ $section['eyebrow'] }}</p>
        <h1 class="display">{{ $active ? $active['name'] : $section['h1'] }}</h1>
        <p class="page-intro">{{ $section['intro'] }}</p>
    </div>
</div>

<div class="container posts-wrap">
    @if ($categories->isNotEmpty())
        <nav class="posts-cats" aria-label="{{ $section['label'] }} categories">
            <a href="{{ route($section['index']) }}" @class(['on' => ! $active])>All</a>
            @foreach ($categories as $cat)
                <a href="{{ route($section['index'], ['category' => $cat['slug']]) }}" @class(['on' => $active && $active['slug'] === $cat['slug']])>{{ $cat['name'] }} <span>{{ $cat['count'] }}</span></a>
            @endforeach
        </nav>
    @endif

    @if ($posts->isEmpty())
        <div class="empty">
            <span class="gem">✦</span>
            <h2>{{ $active ? 'Nothing in this category yet' : 'Nothing published yet' }}</h2>
            <p>{{ $section['empty'] }}</p>
            <a href="{{ route('home') }}#collections" class="btn btn-solid">Browse collections</a>
        </div>
    @else
        <div class="pc-grid">
            @foreach ($posts as $i => $post)
                @include('posts._card', ['post' => $post, 'section' => $section, 'feature' => $posts->currentPage() === 1 && ! $active && $i === 0 && $posts->count() > 2])
            @endforeach
        </div>
        {{ $posts->links('partials.pager') }}
    @endif

    @if ($section['type'] === 'blog')
        <aside class="posts-cta">
            <div>
                <h2 class="display">Check today's gold rate</h2>
                <p>See the 24K, 22K, 21K and 18K gold rates per tola, per 10 grams and per gram.</p>
            </div>
            <div class="posts-cta-btns">
                <a href="{{ route('rate.gold') }}" class="btn btn-gold">Gold rate today</a>
                <a href="{{ route('shop.category', ['parent' => 'gold-jewellery']) }}" class="btn btn-light">Shop gold jewellery</a>
            </div>
        </aside>
    @endif
</div>
@endsection