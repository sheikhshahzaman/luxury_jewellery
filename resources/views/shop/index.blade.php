@extends('layouts.app')

@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical', $seo['canonical'])
@section('og_image', $seo['image'] ?? '')
@push('jsonld'){!! \App\Support\Seo::jsonLd($seo['schema']) !!}@endpush
@push('styles')
    <link rel="stylesheet" href="{{ asset_v('css/shop-mobile.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/gold-plated.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset_v('js/shop-mobile.js') }}" defer></script>
@endpush

@section('content')
@php
    // Filters and sorting submit back to the current page.
    $formAction = $activeCategory ? $activeCategory->url : route('search.index');
    $activeGroupId = $activeCategory?->parent_id ?? $activeCategory?->id;
@endphp
<div class="page-strip">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a>@if($activeCategory?->parent)<span class="sep">✦</span><a href="{{ $activeCategory->parent->url }}">{{ $activeCategory->parent->name }}</a>@endif<span class="sep">✦</span>{{ $activeCategory?->name ?? 'Search' }}</div>
        <h1 class="display">{{ $seo['h1'] }}</h1>
        @if (! empty($seo['intro']))
            <p class="page-intro">{{ $seo['intro'] }}</p>
        @endif
    </div>
</div>

@include('shop._gold-plated-banner')

<div class="container">
    <div class="shop-layout">
        <aside class="filters">
            <div class="filter-block">
                <h2>Category</h2>
                {{-- One group open at a time (exclusive accordion via the shared details name). --}}
                <div class="cat-accordion">
                    @foreach ($menu as $group)
                        <details class="cat-group" name="cat-group" @if($activeGroupId == $group->id) open @endif>
                            <summary>{{ $group->name }}</summary>
                            <div class="filter-list">
                                <a href="{{ $group->url }}" @class(['on' => $activeCategory?->id == $group->id])>All {{ Str::lower($group->name) }} <span>{{ $group->count }}</span></a>
                                @foreach ($group->children as $child)
                                    <a href="{{ $child->url }}" @class(['on' => $activeCategory?->id == $child->id])>{{ $child->name }} <span>{{ $child->count }}</span></a>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>
            {{-- Collapsible on phones/tablets (eluxee.js closes it there unless a price filter is set). --}}
            <details class="filter-block filter-price" open data-collapse-mobile @if(request()->hasAny(['min', 'max'])) data-keep-open @endif>
                <summary><h2>Price</h2></summary>
                <form method="GET" action="{{ $formAction }}">
                    @foreach (request()->except(['min', 'max', 'page']) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <div class="price-inputs">
                        <input type="number" name="min" min="0" placeholder="Min" value="{{ request('min') }}" aria-label="Minimum price">
                        <span style="color:var(--moss)">—</span>
                        <input type="number" name="max" min="0" placeholder="Max" value="{{ request('max') }}" aria-label="Maximum price">
                    </div>
                    <button type="submit" class="btn btn-ghost filter-apply">Apply</button>
                </form>
            </details>
            @if (request()->hasAny(['q', 'min', 'max', 'sort']))
                <a href="{{ $formAction }}" class="link-quiet">Clear all filters</a>
            @endif
        </aside>

        <div>
            @include('shop._mobile-nav')

            @if (request('q'))
                <div class="chip-row">
                    <span class="chip">Search: <b>“{{ request('q') }}”</b> <a href="{{ $formAction }}{{ ($rest = request()->except(['q', 'page'])) ? '?'.http_build_query($rest) : '' }}" aria-label="Clear search">×</a></span>
                </div>
            @endif

            <div class="shop-toolbar">
                <span class="results-count">{{ $products->total() }} {{ Str::plural('piece', $products->total()) }}</span>
                <form method="GET" action="{{ $formAction }}" class="sort-form">
                    @foreach (request()->except(['sort', 'page']) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <select name="sort" onchange="this.form.submit()" aria-label="Sort products">
                        <option value="" @selected(!request('sort'))>Sort: Newest</option>
                        <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: low to high</option>
                        <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: high to low</option>
                        <option value="name" @selected(request('sort') === 'name')>Name A–Z</option>
                        <option value="rating" @selected(request('sort') === 'rating')>Top rated</option>
                    </select>
                </form>
            </div>

            @if ($products->isEmpty())
                <div class="empty">
                    <span class="gem">✦</span>
                    <h3>No pieces found</h3>
                    <p>Try adjusting your filters or explore our other categories.</p>
                    <a href="{{ route('home') }}#collections" class="btn btn-solid">Browse categories</a>
                </div>
            @else
                <div class="shop-grid">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
                {{ $products->links('partials.pager') }}
            @endif
        </div>
    </div>
</div>

@include('partials.seo-content')
@endsection
