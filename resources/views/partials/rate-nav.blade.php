{{-- Tabs across the rate pages. $active = gold | silver | diamond | live --}}
<nav class="rp-tabs" aria-label="Rate pages">
    <a href="{{ route('rate.gold') }}" @class(['on' => ($active ?? '') === 'gold'])>Gold rate</a>
    <a href="{{ route('rate.silver') }}" @class(['on' => ($active ?? '') === 'silver'])>Silver rate</a>
    <a href="{{ route('rate.diamond') }}" @class(['on' => ($active ?? '') === 'diamond'])>Diamond rate</a>
    <a href="{{ route('rates.index') }}" @class(['on' => ($active ?? '') === 'live'])><span class="rp-live" aria-hidden="true"></span>Live rates</a>
</nav>