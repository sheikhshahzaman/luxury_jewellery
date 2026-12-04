@php
    $aboutText = "Lax Jewellers is a new jewellery brand in Islamabad, based in F-7 Markaz. What sets us apart is simple: every piece is listed with its metal, purity, weight and making charge, so you know exactly what you pay for. Browse gold and silver jewellery, gold and silver bars and diamond pieces in one place, priced from live rates.";
@endphp
<section class="ha" id="about">
    <div class="container ha-grid">
        <div class="ha-visual reveal">
            <div class="ha-frame">
                <img src="{{ asset('media/lax-monogram.png') }}" alt="LAX Jewellers monogram" width="400" height="336" loading="lazy">
            </div>
        </div>
        <div class="ha-copy reveal">
            <div class="eyebrow">About</div>
            <h2 class="display">Lax Jewellers</h2>
            <p>{{ $aboutText }}</p>
            <ul class="ha-points">
                <li><span class="gem">✦</span> Purity &amp; weight listed</li>
                <li><span class="gem">✦</span> Charges shown openly</li>
                <li><span class="gem">✦</span> Live gold &amp; silver rates</li>
            </ul>
            <a href="{{ route('page.about') }}" class="btn btn-ghost">Read our story
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </a>
        </div>
    </div>
</section>
