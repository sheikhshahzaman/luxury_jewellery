<div class="marquee" aria-hidden="true">
    <div class="marquee-track">
        @php
            $marqueeItems = ['Gold Jewellery', 'Silver Jewellery', 'Gold-Plated Jewellery', 'Gold Bars', 'Silver Bars', 'Diamond Jewellery', 'Live Rates', 'Purity & Weight Listed'];
        @endphp
        @for ($i = 0; $i < 2; $i++)
            <span>@foreach ($marqueeItems as $item){{ $item }} <i class="gem">✦</i> @endforeach</span>
        @endfor
    </div>
</div>
