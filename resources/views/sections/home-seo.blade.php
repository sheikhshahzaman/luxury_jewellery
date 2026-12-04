{{-- Home content section + FAQs. Copy comes from App\Support\SeoCopy\Groups::site()['home'] (the same FAQs feed the FAQPage schema).
     The exact store address is linked to the Google Maps place wherever it appears in the text. --}}
@php
    $address = 'Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, Islamabad, Pakistan';
    $mapLink = trim((string) setting('map_link_url'));
    $mapLink = filter_var($mapLink, FILTER_VALIDATE_URL) ? $mapLink : 'https://www.google.com/maps/search/?api=1&query='.urlencode($address);
    $phone = setting('contact_phone');

    // Escape the text, then turn the exact address (with or without ", Pakistan") into a Maps link.
    $linkAddress = function (string $text) use ($address, $mapLink) {
        $html = e($text);
        $short = e(str_replace(', Pakistan', '', $address));
        $a = fn ($label) => '<a href="'.e($mapLink).'" target="_blank" rel="noopener">'.$label.'</a>';
        if (str_contains($html, e($address))) {
            return str_replace(e($address), $a(e($address)), $html);
        }

        return str_contains($html, $short) ? str_replace($short, $a($short), $html) : $html;
    };

    $types = ['Rings', 'Necklaces', 'Chains', 'Earrings', 'Bracelets', 'Bangles', 'Pendants', 'Sets', 'Nose pins', 'Anklets'];
    $facts = [
        ['22K · 21K · 18K', 'Gold jewellery', '<path d="M12 3 5 8l7 13 7-13-7-5Z"/><path d="M5 8h14M9.5 8 12 21 14.5 8"/>'],
        ['925', 'Sterling silver jewellery', '<circle cx="12" cy="12" r="8"/><path d="M8.5 12.5 11 15l4.5-5"/>'],
        ['1 g – 1 kg', 'Gold bars and silver bars', '<path d="M3 17h18l-2-6H5l-2 6Z"/><path d="M7 11l1-4h8l1 4"/>'],
        ['Live rate', 'Weight, purity and making charge shown', '<path d="M3 17 9 11l4 4 8-9"/><path d="M15 6h6v6"/>'],
    ];
    $groups = $seo['faq_groups'] ?? [];
    $arrow = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>';
@endphp

@if (! empty($seo['body']))
<section class="seo-content hs" aria-labelledby="hs-title">
    <div class="container">
        <div class="hs-top">
            <div class="hs-head reveal">
                <div class="eyebrow">{{ $seo['body_eyebrow'] ?? 'LAX Jewellers Islamabad' }}</div>
                <h2 class="display" id="hs-title">{{ $seo['body_title'] }}</h2>
                <p class="hs-lead">{{ $seo['body'][0] }}</p>
            </div>
            <aside class="hs-store reveal" aria-label="Visit LAX Jewellers">
                <span class="hs-store-tag">Visit the store</span>
                <div class="hs-store-name">LAX Jewellers</div>
                <a class="hs-store-addr" href="{{ $mapLink }}" target="_blank" rel="noopener">{{ $address }}</a>
                <div class="hs-store-links">
                    @if ($phone)<a href="tel:{{ preg_replace('/[^+\d]/', '', $phone) }}">{{ $phone }}</a>@endif
                    @if (setting('contact_email'))<a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a>@endif
                </div>
                <a class="btn btn-gold" href="{{ $mapLink }}" target="_blank" rel="noopener">Open in Google Maps {!! $arrow !!}</a>
            </aside>
        </div>

        <ul class="hs-facts">
            @foreach ($facts as [$figure, $label, $icon])
                <li class="reveal">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true">{!! $icon !!}</svg>
                    <b>{{ $figure }}</b>
                    <span>{{ $label }}</span>
                </li>
            @endforeach
        </ul>

        <div class="hs-cols">
            @foreach (array_slice($seo['body'], 1) as $i => $paragraph)
                <div class="hs-col reveal">
                    <span class="hs-num" aria-hidden="true">0{{ $i + 1 }}</span>
                    <p>{!! $linkAddress($paragraph) !!}</p>
                </div>
            @endforeach
        </div>

        <ul class="hs-types" aria-label="Jewellery types">
            @foreach ($types as $type)<li>{{ $type }}</li>@endforeach
        </ul>

        <div class="hs-ctas">
            <a class="btn btn-solid" href="{{ route('shop.category', ['parent' => 'gold-jewellery']) }}">Shop gold jewellery</a>
            <a class="btn btn-ghost" href="{{ route('shop.category', ['parent' => 'silver-jewellery']) }}">Shop silver jewellery</a>
            <a class="btn btn-ghost" href="{{ route('shop.category', ['parent' => 'gold-bars']) }}">Gold bars</a>
            <a class="btn btn-ghost" href="{{ route('shop.category', ['parent' => 'silver-bars']) }}">Silver bars</a>
            <a class="hs-link" href="{{ route('rates.index') }}">Live rates</a>
            <a class="hs-link" href="{{ route('page.offers') }}">Offers &amp; coupons</a>
        </div>
    </div>
</section>
@endif

@if (! empty($seo['faqs']))
<section class="seo-faq hf" id="faq" aria-labelledby="hf-title">
    <div class="container hf-grid">
        <div class="hf-intro reveal">
            <div class="eyebrow">FAQ</div>
            <h2 class="display" id="hf-title">{{ $seo['faq_title'] ?? 'Frequently asked questions' }}</h2>
            <div class="hf-note">Locations, purity, bars, rates and ordering. Everything customers ask us most, in one place.</div>
            <a class="btn btn-ghost" href="{{ route('page.contact') }}">Ask us something else {!! $arrow !!}</a>
        </div>
        <div class="hf-list">
            @php $offset = 0; @endphp
            @forelse ($groups as $groupName => $count)
                <div class="hf-group reveal">
                    <div class="hf-group-name">{{ $groupName }}</div>
                    @foreach (array_slice($seo['faqs'], $offset, $count) as [$question, $answer])
                        <details class="faq-item hf-item">
                            <summary><h3>{{ $question }}</h3><span class="hf-icon" aria-hidden="true"></span></summary>
                            <div class="hf-body"><div>{!! $linkAddress($answer) !!}</div></div>
                        </details>
                    @endforeach
                </div>
                @php $offset += $count; @endphp
            @empty
                @foreach ($seo['faqs'] as [$question, $answer])
                    <details class="faq-item hf-item">
                        <summary><h3>{{ $question }}</h3><span class="hf-icon" aria-hidden="true"></span></summary>
                        <div class="hf-body"><div>{!! $linkAddress($answer) !!}</div></div>
                    </details>
                @endforeach
            @endforelse
        </div>
    </div>
</section>
@endif
