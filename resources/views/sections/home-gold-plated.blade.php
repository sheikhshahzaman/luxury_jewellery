{{-- Featured: Gold-Plated Jewellery. A promotional banner that always shows, then its newest pieces when there are any. --}}
@php
    $gp = $goldPlatedFeature['group'] ?? null;
    $gpUrl = $gp?->url ?? route('home');
    $gpPieces = $sections['gold-plated']['products'] ?? collect();
@endphp
@if ($gp)
<section class="gpf" id="gold-plated" aria-labelledby="gpf-title">
    <div class="container">
        <div class="gpf-banner reveal">
            <div class="gpf-copy">
                <div class="eyebrow">Featured collection</div>
                <h2 class="display" id="gpf-title">Gold-Plated Jewellery</h2>
                <p class="gpf-lead">The look of gold, made for every day and every occasion.</p>
                <p>Rings, bracelets, bangles, necklaces, chains, earrings, pendants and sets, each with a thin layer of gold over another metal and its price shown on the page.</p>
                <ul class="gpf-chips" aria-label="Gold-plated jewellery types">
                    @foreach ($goldPlatedFeature['children'] as $child)
                        <li><a href="{{ $child->url }}">{{ $child->name }}</a></li>
                    @endforeach
                </ul>
                <a href="{{ $gpUrl }}" class="btn btn-gold">Shop gold-plated jewellery
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
            </div>
            <a class="gpf-visual" href="{{ $gpUrl }}" tabindex="-1" aria-hidden="true">
                <span class="gpf-arch"><img src="{{ $gp->image_url }}" alt="" loading="lazy" width="700" height="900"></span>
                <span class="gpf-spark s1"></span><span class="gpf-spark s2"></span>
            </a>
        </div>

        @if ($gpPieces->isNotEmpty())
            <div class="gpf-grid hp-grid">
                @foreach ($gpPieces as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            <div class="gpf-more"><a href="{{ $gpUrl }}" class="link-more">View all gold-plated jewellery</a></div>
        @endif
    </div>
</section>
@endif