{{-- Home hero: three slides with their own layout and motion. No background photo: the stage is a CSS gradient,
     the motion is CSS (see public/css/home.css) and public/js/home.js only switches slides. --}}
@php
    $hGold = $rates['gold'] ?? null;
    $hSilver = $rates['silver'] ?? null;
    $heroPieces = collect(['rings', 'pendants', 'necklaces'])
        ->map(fn ($k) => $sections[$k]['products']->first())->filter()->values();
    $goldKids = optional($categories->firstWhere('slug', 'gold-jewellery'))->children?->keyBy('slug') ?? collect();
    $arrow = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>';
@endphp
<section class="hx" data-hero aria-roledescription="carousel" aria-label="LAX Jewellers highlights">
    <div class="hx-track">

        {{-- 1 · Brand: centred, the monogram rises, a gold line draws, the headline lifts word by word --}}
        <article class="hx-slide hx-brand is-active" data-hero-slide aria-roledescription="slide" aria-label="1 of 3">
            <div class="hx-glow" aria-hidden="true"></div>
            <span class="hx-spark s1" aria-hidden="true"></span><span class="hx-spark s2" aria-hidden="true"></span><span class="hx-spark s3" aria-hidden="true"></span>
            <div class="container hx-center">
                <img class="hx-mono" src="{{ asset('media/lax-monogram.png') }}" alt="" width="400" height="336" decoding="async">
                <div class="hx-rule" aria-hidden="true"></div>
                <div class="hx-eyebrow">F-7 Markaz, Islamabad • Certified Purity</div>
                <h1 class="hx-title"><span>Jewellery</span> <span>That</span> <span>Makes</span> <span>Every</span> <span><em>Moment</em></span> <span>Last</span></h1>
                <p class="hx-text">Shop certified gold, gold-plated and 925 sterling silver jewellery, diamonds, and bullion bars at Lax Jewellers—with zero making charges.</p>
                <div class="hx-ctas">
                    <a class="btn btn-gold" href="#collections">Explore Collections {!! $arrow !!}</a>
                    <a class="btn btn-light" href="{{ route('rates.index') }}">Check Live Rates</a>
                </div>
            </div>
        </article>

        {{-- 2 · All on one platform: split layout, three arches slide up and float --}}
        <article class="hx-slide hx-platform" data-hero-slide aria-roledescription="slide" aria-label="2 of 3" aria-hidden="true">
            <div class="container hx-split">
                <div class="hx-copy">
                    <div class="hx-eyebrow">One platform</div>
                    <h2 class="hx-title">Gold, silver and gold-plated jewellery, <em>one place.</em></h2>
                    <p class="hx-text">Gold, silver and gold-plated jewellery, gold and silver bars, and diamond pieces, together in one Islamabad store.</p>
                    <ul class="hx-tabs">
                        @foreach (['rings' => 'Rings', 'pendants' => 'Pendants', 'bangles' => 'Bangles'] as $slug => $label)
                            @if ($goldKids->has($slug))<li><a href="{{ $goldKids[$slug]->url }}">{{ $label }}</a></li>@endif
                        @endforeach
                        @if ($gpGroup = $categories->firstWhere('slug', 'gold-plated-jewellery'))<li><a href="{{ $gpGroup->url }}">Gold-plated</a></li>@endif
                    </ul>
                    <div class="hx-ctas">
                        <a class="btn btn-gold btn-big" href="#collections">Shop the collection {!! $arrow !!}</a>
                        <a class="btn btn-light btn-big" href="{{ route('rates.index') }}">Live rates</a>
                    </div>
                </div>
                <div class="hx-arches" aria-hidden="true">
                    @foreach ($heroPieces as $i => $piece)
                        <a class="hx-arch a{{ $i + 1 }}" href="{{ route('product.show', $piece) }}" tabindex="-1">
                            <img src="{{ $piece->image_url }}" alt="" loading="{{ $i ? 'lazy' : 'eager' }}" width="320" height="420">
                        </a>
                    @endforeach
                </div>
            </div>
        </article>

        {{-- 3 · Live rates: a rate board with a drawing chart line and counting numbers --}}
        <article class="hx-slide hx-rates" data-hero-slide aria-roledescription="slide" aria-label="3 of 3" aria-hidden="true">
            <div class="hx-grid" aria-hidden="true"></div>
            <div class="container hx-split">
                <div class="hx-copy">
                    <div class="hx-eyebrow"><span class="hx-live" aria-hidden="true"></span> Live now</div>
                    <h2 class="hx-title">Live gold &amp; silver rates, <em>to the paisa.</em></h2>
                    <p class="hx-text">Accurate, international rates on LAX Jewellers, updated continuously, with 100% accuracy.</p>
                    <div class="hx-ctas">
                        <a class="btn btn-gold" href="{{ route('rates.index') }}">See all rates {!! $arrow !!}</a>
                    </div>
                </div>
                <div class="hx-board">
                    @foreach ([['Au', 'Gold', $hGold, 'gold'], ['Ag', 'Silver', $hSilver, 'silver']] as [$sym, $name, $r, $tone])
                        @if ($r)
                            <a href="{{ route('rates.index') }}" class="hx-rate {{ $tone }}" data-ticker-row="{{ $r['key'] }}">
                                <span class="rt-sym {{ $tone === 'silver' ? 'ag' : '' }}" aria-hidden="true">{{ $sym }}</span>
                                <span class="hx-rate-name">{{ $name }} · {{ $r['size'] }}</span>
                                <b data-ticker-price data-count="{{ (int) $r['buy'] }}">Rs {{ number_format($r['buy']) }}</b>
                                <span class="rt-dir" aria-hidden="true"></span>
                                <svg class="hx-line" viewBox="0 0 200 48" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M0 38 C20 36 26 20 46 24 S78 40 100 28 S136 6 156 14 S186 8 200 4"/></svg>
                            </a>
                        @endif
                    @endforeach
                    <p class="hx-board-note">Rates per tola, shown in PKR.</p>
                </div>
            </div>
        </article>
    </div>

    <div class="hx-controls">
        <button type="button" class="hx-nav" data-hero-prev aria-label="Previous slide"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m15 6-6 6 6 6"/></svg></button>
        <div class="hx-dots" role="tablist" aria-label="Choose slide">
            @foreach (['Brand', 'All jewellery', 'Live rates'] as $i => $label)
                <button type="button" role="tab" data-hero-dot aria-label="{{ $label }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}"><i></i></button>
            @endforeach
        </div>
        <button type="button" class="hx-nav" data-hero-next aria-label="Next slide"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m9 6 6 6-6 6"/></svg></button>
    </div>
</section>
