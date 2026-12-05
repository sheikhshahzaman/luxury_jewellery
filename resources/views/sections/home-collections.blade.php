{{-- The collections. Row 1: the three jewellery collections (Gold-Plated featured); row 2: bars, Diamond and Platinum.
     Each card links to its category page (Diamond and Platinum open the store search). --}}
@php $rows = collect($collections)->groupBy('row'); @endphp
<section class="hc" id="collections">
    <div class="container">
        <div class="hp-head reveal">
            <div>
                <div class="eyebrow">Our collections</div>
                <h2 class="display">Choose what you love</h2>
                <p>Gold, silver and gold-plated jewellery, gold and silver bars, and diamond jewellery, all in one place.</p>
            </div>
        </div>
        @foreach (['jewellery' => 'hc-grid hc-grid-3', 'more' => 'hc-grid hc-grid-4'] as $row => $class)
            <div class="{{ $class }}">
                @foreach ($rows[$row] ?? [] as $c)
                    <a href="{{ $c['url'] }}" class="hc-card reveal @if (! empty($c['featured'])) is-featured @endif">
                        @if (! empty($c['featured']))<span class="hc-ribbon">Featured collection</span>@endif
                        <div class="hc-img">
                            <img src="{{ $c['image'] ?: 'https://placehold.co/700x900?text='.urlencode($c['title']) }}" alt="{{ $c['title'] }} collection" loading="lazy" width="700" height="900">
                        </div>
                        <div class="hc-meta">
                            <h3>{{ $c['title'] }}</h3>
                            <span>{{ is_null($c['count']) ? $c['note'] : ($c['count'] > 0 ? $c['count'].' '.Str::plural('piece', $c['count']) : 'Coming soon') }}</span>
                        </div>
                        <span class="hc-arrow" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 17 17 7M9 7h8v8"/></svg></span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </div>
</section>