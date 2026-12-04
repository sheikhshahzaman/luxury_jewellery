@php
    $contactUrl = route('page.contact');
    $offers = [
        ['Product Catalog', 'Browse certified gold and silver products with live ecommerce pricing.', route('shop.category', ['parent' => 'gold-jewellery']), 'Browse catalog',
            '<path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6"/>'],
        ['Sell Your Metals', 'Get the best buy-back rates in Islamabad. We evaluate your gold and silver transparently using live international spot prices.', $contactUrl, 'Get a quote',
            '<rect x="3" y="7" width="18" height="12" rx="2"/><circle cx="12" cy="13" r="2.5"/><path d="M7 7V5h10v2"/>'],
        ['Live Rates', 'Live rate with 100% accuracy and all currency.', route('rates.index'), 'See live rates',
            '<path d="M3 17 9 11l4 4 8-9"/><path d="M15 6h6v6"/>'],
        ['Custom Jewelry', 'From heirloom pieces to contemporary designs, our master craftsmen create bespoke jewelry for weddings, gifts, and special occasions.', $contactUrl, 'Start a design',
            '<path d="M12 3 5 8l7 13 7-13-7-5Z"/><path d="M5 8h14M9.5 8 12 21 14.5 8"/>'],
        ['Purity Testing', 'Free XRF purity testing for all gold and silver items. Know exactly what you own before buying or selling.', $contactUrl, 'Book a test',
            '<path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 2 3h10a2 2 0 0 0 2-3l-5-9V3"/><path d="M8 15h8"/>'],
        ['Secure Storage', 'Vault storage options available for large bullion holdings. Bank-grade security with insurance coverage included.', $contactUrl, 'Ask about storage',
            '<rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>'],
        ['Zakat Valuation', 'Get certified Zakat-compliant valuations for your gold and silver holdings based on current Nisab calculations.', $contactUrl, 'Request valuation',
            '<path d="M12 3a8 8 0 1 0 8 9 6 6 0 0 1-8-9Z"/>'],
    ];
@endphp
<section class="ho" id="services">
    <div class="container">
        <div class="hp-head reveal">
            <div>
                <div class="eyebrow">What we offer</div>
                <h2 class="display">Complete Bullion &amp; Jewelry Services</h2>
            </div>
        </div>
        <div class="ho-grid">
            @foreach ($offers as [$title, $text, $url, $cta, $icon])
                <a href="{{ $url }}" class="ho-card reveal">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true">{!! $icon !!}</svg>
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                    <span class="ho-cta">{{ $cta }} <i aria-hidden="true">→</i></span>
                </a>
            @endforeach
        </div>
    </div>
</section>
