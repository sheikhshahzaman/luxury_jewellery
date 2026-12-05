{{-- Bars showcase for the rate pages. $bars = BarShowcase::for(...), $metal = 'gold' | 'silver', $heading, $lead. Real products only; Buy Now opens the product. --}}
@php $products = $bars['products']; $group = $bars['group']; @endphp
@if ($group && $products->isNotEmpty())
@push('jsonld'){!! \App\Support\Seo::jsonLd([[
    '@type' => 'ItemList', 'name' => $heading, 'url' => url()->current().'#'.$metal.'-bars',
    'itemListElement' => $products->values()->map(fn ($p, $i) => array_filter([
        '@type' => 'ListItem', 'position' => $i + 1, 'name' => $p->name, 'url' => route('product.show', $p), 'image' => $p->image_url,
    ]))->all(),
]]) !!}@endpush
<section class="rp-section rp-bars" id="{{ $metal }}-bars" aria-labelledby="rp-bars-{{ $metal }}">
    <div class="container">
        <div class="rp-bars-head">
            <div>
                <h2 class="display" id="rp-bars-{{ $metal }}">{{ $heading }}</h2>
                <p>{{ $lead }}</p>
            </div>
            <a href="{{ $group->url }}" class="link-more">View all {{ $metal }} bars</a>
        </div>
        <div class="rp-bars-grid">
            @foreach ($products as $product)
                <article class="rp-bar">
                    <a class="rp-bar-media" href="{{ route('product.show', $product) }}" tabindex="-1" aria-hidden="true">
                        <img src="{{ $product->image_url }}" alt="" loading="lazy" width="600" height="600">
                    </a>
                    <div class="rp-bar-body">
                        <h3><a href="{{ route('product.show', $product) }}">{{ $product->name }}</a></h3>
                        @if ($product->weight_label)<span class="rp-bar-meta">{{ $product->weight_label }}@if ($product->purity) · {{ $product->purity }}@endif</span>@endif
                        <div class="rp-bar-price">
                            {{ price_format($product->current_price) }}
                            @if ($product->has_discount)<s>{{ price_format($product->price) }}</s>@endif
                        </div>
                        <a href="{{ route('product.show', $product) }}" class="btn btn-gold rp-bar-buy" aria-label="Buy now: {{ $product->name }}">Buy Now</a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif