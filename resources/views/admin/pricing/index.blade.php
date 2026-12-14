@extends('layouts.admin')

@section('title', 'Metal Pricing & Premium')

@php
    $isBars = in_array($section, ['gold_bars', 'silver_bars'], true);
    $metal = str_starts_with($section, 'gold') ? 'gold' : 'silver';
    $money = fn ($n) => price_format(round($n));
    $sourceLabels = ['default' => 'Section premium', 'weight' => 'Weight premium', 'product' => "Product's own", 'none' => 'No premium', 'fixed' => 'Fixed price', 'error' => 'Cannot be priced'];
    $default = old('default', $config['default']);
    $ratesMode = \App\Services\RatePremium::active();
    $sourceLabels['rate'] = 'In the live rate';
@endphp

@section('content')
<div class="adm-toolbar">
    <span style="display:flex;gap:10px;flex-wrap:wrap">
        @foreach ($tabs as $slug => [$sec, $name])
            <a href="{{ route('admin.pricing.index', ['tab' => $slug]) }}" @class(['btn-sm', 'ghost' => $tab !== $slug])>{{ $name }}</a>
        @endforeach
    </span>
    <a href="{{ route('admin.rates.index') }}" class="btn-sm ghost">Live rates board</a>
</div>

<p class="muted" style="font-size:13.5px;margin:0 0 14px;line-height:1.65">
    @if ($section === 'gold_bars')
        Gold bars are priced from the <b>live 24K gold rate</b> for their weight, plus the premium below. Set one default for every bar, and a different premium for any weight.
        A single bar can also have its own premium, or none, on its product page. The packaging charge is separate (Settings → Offers &amp; packaging).
    @elseif ($section === 'silver_bars')
        Silver bars are priced from the <b>live silver rate</b> for their weight, plus the premium below. Set one default for every bar, and a different premium for any weight.
        A single bar can also have its own premium, or none, on its product page. These settings are completely separate from gold. The packaging charge is separate (Settings → Offers &amp; packaging).
    @elseif ($section === 'gold_jewellery')
        <b>The 24K rule:</b> for the karats ticked below, the customer pays the <b>live 24K gold rate for the piece's weight</b>. The purity does not lower the price, and no making,
        polish or wastage is added. You can add a premium on top. Other karats keep their usual pricing (rate × weight × purity, plus the product's own making and wastage).
        These settings are separate from the gold bar premiums.
    @else
        Each silver jewellery product is either <b>Fixed price</b> (the price you type, never changed by the silver rate) or <b>Live silver rate + premium</b>.
        Choose the mode on the product's page (Pricing method). The premium below is used by every live-rate piece unless the piece has its own.
    @endif
</p>

@if ($ratesMode)
    <div class="adm-panel" style="padding:16px 22px;margin-bottom:16px;border-left:3px solid var(--champagne,#c3a572)">
        <b style="font-weight:500">Premium is now set in one place: <a class="row-link" href="{{ route('admin.rate-premium.index') }}">Rate premium</a>.</b>
        Each size on the Live rates board has its own premium there, and the rate it gives is what products below are priced from, so nothing is added here.
        @if ($isBars) There is nothing left to set for bars on this page; the prices below are for checking. @endif
    </div>
@endif

@if ($rate)
    <div class="adm-panel" style="padding:16px 22px;margin-bottom:16px">
        <b style="font-weight:500">Rate in use:</b>
        {{ $metal === 'gold' ? '24K gold' : 'Silver' }} {{ $money($rate['per_gram'] * \App\Services\ProductPricing::gramsPerUnit('tola')) }} per tola
        ({{ $money($rate['per_gram']) }} per gram), from the Live rates board's "{{ $rate['label'] }}" price.
        Prices follow it automatically whenever the board changes.
    </div>
@else
    <div class="reject-note" style="margin-bottom:16px">The Live rates board has no {{ $metal }} price yet, so live-rate products can't be priced. Add one in <a class="row-link" href="{{ route('admin.rates.index') }}">Live rates</a>.</div>
@endif

@if ($errors->any())
    <div class="reject-note" style="margin-bottom:16px">@foreach ($errors->all() as $e){{ $e }}<br>@endforeach</div>
@endif

<form class="adm-form" id="pricingForm" method="POST" action="{{ route('admin.pricing.update', $tab) }}" data-preview-url="{{ route('admin.pricing.preview') }}">
    @csrf
    <input type="hidden" name="tab" value="{{ $tab }}">

    <div class="adm-panel">
        @unless ($ratesMode && $isBars)<h2>{{ $section === 'gold_jewellery' ? ($ratesMode ? 'The 24K rule' : 'The 24K rule and its premium') : ($isBars ? 'Premium' : ($ratesMode ? 'Silver jewellery options' : 'Premium for live-rate pieces')) }}</h2>@endunless
        @if ($ratesMode && $isBars)<h2>Bar premium</h2><p class="muted" style="font-size:13.5px;margin:0">Bars take their rate, premium included, from the matching size on <a class="row-link" href="{{ route('admin.rate-premium.index') }}">Rate premium</a>. Nothing is set on this page.</p>@endif

        @if ($section === 'gold_jewellery')
            @php
                $special = old('_token') ? (bool) old('special_enabled') : $config['special_enabled'];
                $karats = old('_token') ? (array) old('karats', []) : $config['karats'];
            @endphp
            <label class="switch-row">
                <input type="checkbox" name="special_enabled" value="1" @checked($special)>
                Use the 24K rule (live 24K rate × weight, no making, polish or wastage)
            </label>
            <div style="margin:10px 0 18px">
                <span class="muted" style="font-size:13px">Karats it covers:</span>
                @foreach (\App\Services\MetalPricing::KARATS as $k)
                    <label style="display:inline-flex;gap:6px;align-items:center;margin:0 14px 0 10px;font-size:14px"><input type="checkbox" name="karats[]" value="{{ $k }}" @checked(in_array($k, $karats, true))> {{ $k }}</label>
                @endforeach
            </div>
        @elseif ($section === 'silver_jewellery')
            @php $usePurity = old('_token') ? (bool) old('use_purity') : $config['use_purity']; @endphp
            <label class="switch-row" style="margin-bottom:14px">
                <input type="checkbox" name="use_purity" value="1" @checked($usePurity)>
                Apply purity (925 sterling silver is priced at 92.5% of pure silver). Untick to price every piece at the full silver rate.
            </label>
        @endif

        @unless ($ratesMode)
        <div class="field" style="max-width:640px">
            <label>{{ $isBars ? 'Default premium (every bar without its own weight premium)' : 'Default premium' }}</label>
            @include('admin.pricing._premium', ['prefix' => 'default', 'value' => $default])
            <span class="muted" style="font-size:12.5px;display:block;margin-top:6px">
                A percentage is added to the metal value. A fixed amount is added once per piece, or per gram / per tola of the piece's weight. Enter 0 for no premium.
            </span>
        </div>
        @endunless
    </div>

    @if ($isBars && ! $ratesMode)
        <div class="adm-panel">
            <h2>Premium for each weight</h2>
            <p class="muted" style="font-size:13px;margin:-6px 0 14px">Leave a weight on "Use default", or give it its own premium. The sizes come from your bar products.</p>
            @if (empty($tiers))
                <div class="muted">There are no live-rate {{ $metal }} bars to show yet.</div>
            @else
                <div class="adm-table-wrap" style="border:none">
                    <table class="adm-table" style="min-width:860px">
                        <thead><tr><th>Size</th><th>Bars</th><th>Premium</th><th class="num">Metal value</th><th class="num">Premium</th><th class="num">Final price</th></tr></thead>
                        <tbody>
                            @foreach ($tiers as $i => $tier)
                                @php
                                    $custom = old('weights.'.$i.'.mode', $tier['custom'] ? 'custom' : 'default') === 'custom';
                                    $tierValue = old('weights.'.$i, $tier['custom'] ?? $config['default']);
                                    $s = $tier['sample'];
                                @endphp
                                <tr>
                                    <td>{{ $tier['label'] }}<div class="muted" style="font-size:12px">{{ rtrim(rtrim(number_format($tier['grams'], 4), '0'), '.') }} g</div></td>
                                    <td>{{ $tier['count'] }}</td>
                                    <td>
                                        <input type="hidden" name="weights[{{ $i }}][key]" value="{{ $tier['key'] }}">
                                        <select name="weights[{{ $i }}][mode]" aria-label="Premium for {{ $tier['label'] }}" data-tier-mode style="margin-right:8px">
                                            <option value="default" @selected(! $custom)>Use default</option>
                                            <option value="custom" @selected($custom)>Its own premium</option>
                                        </select>
                                        <span data-tier-fields @if(! $custom) hidden @endif>@include('admin.pricing._premium', ['prefix' => 'weights['.$i.']', 'value' => $tierValue])</span>
                                    </td>
                                    <td class="num" data-pv="t{{ $tier['key'] }}-base">{{ $money($s['base']) }}</td>
                                    <td class="num" data-pv="t{{ $tier['key'] }}-premium">{{ $money($s['premium']) }}</td>
                                    <td class="num" data-pv="t{{ $tier['key'] }}-final"><b style="font-weight:500">{{ $money($s['final']) }}</b></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="muted" style="font-size:12.5px;margin-top:10px">The figures use the first bar of each size and today's rate. Final price = metal value + premium, rounded to the whole rupee once.</p>
            @endif
        </div>
    @endif

    <div class="adm-panel">
        <h2>
            @if ($section === 'gold_jewellery') Gold jewellery: price preview
            @elseif ($section === 'silver_jewellery') Silver jewellery: price preview
            @else {{ $label }}: every product
            @endif
        </h2>
        <p class="muted" style="font-size:13px;margin:-6px 0 14px">
            @php
                $bits = [$counts['live'].' live-rate '.\Illuminate\Support\Str::plural('product', $counts['live'])];
                if ($counts['fixed']) { $bits[] = $counts['fixed'].' fixed-price (never changed by the rate)'; }
                if ($counts['rule']) { $bits[] = $counts['rule'].' using the 24K rule'; }
                if ($counts['custom']) { $bits[] = $counts['custom'].' with their own premium'; }
                if ($counts['none']) { $bits[] = $counts['none'].' with no premium'; }
            @endphp
            {{ implode(', ', $bits) }}.
            The preview updates as you type and shows the base metal value, the premium and the final price before anything is saved.
        </p>
        @if ($counts['error'])
            <div class="reject-note" style="margin-bottom:12px">{{ $counts['error'] }} live-rate {{ \Illuminate\Support\Str::plural('product', $counts['error']) }} can't be priced: check the metal, purity and weight on {{ $counts['error'] === 1 ? 'it' : 'them' }}.</div>
        @endif
        <div class="adm-table-wrap" style="border:none">
            <table class="adm-table" style="min-width:900px">
                <thead><tr><th>Product</th><th>Weight</th><th>Pricing</th><th>Premium used</th><th class="num">Metal value</th><th class="num">Premium</th><th class="num">Final price</th></tr></thead>
                <tbody>
                    @forelse (array_slice($rows, 0, 80) as $r)
                        <tr @if(! $r['active']) style="opacity:.6" @endif>
                            <td><a class="row-link" href="{{ $r['edit'] }}">{{ $r['name'] }}</a>@if(! $r['active']) <span class="muted" style="font-size:12px">(hidden)</span>@endif</td>
                            <td>{{ $r['weight_text'] }}@if($r['purity']) <span class="muted" style="font-size:12px">· {{ $r['purity'] }}</span>@endif</td>
                            <td>{{ $r['live'] ? 'Live rate' : 'Fixed price' }}@if($r['rule']) <span class="muted" style="font-size:12px">· 24K rule</span>@endif</td>
                            <td data-pv="p{{ $r['id'] }}-source">@if ($r['live'] && $r['ok']){{ $sourceLabels[$r['source']] ?? '' }}@if($r['text']) <span class="muted" style="font-size:12px">· {{ $r['text'] }}</span>@endif @else <span class="muted">{{ $sourceLabels[$r['source']] ?? '' }}</span>@endif</td>
                            @if ($r['live'] && $r['ok'])
                                <td class="num" data-pv="p{{ $r['id'] }}-base">{{ $money($r['base']) }}</td>
                                <td class="num" data-pv="p{{ $r['id'] }}-premium">{{ $money($r['premium']) }}</td>
                                <td class="num" data-pv="p{{ $r['id'] }}-final"><b style="font-weight:500">{{ $money($r['final']) }}</b></td>
                            @else
                                <td class="num muted" data-pv="p{{ $r['id'] }}-base">–</td>
                                <td class="num muted" data-pv="p{{ $r['id'] }}-premium">–</td>
                                <td class="num" data-pv="p{{ $r['id'] }}-final">{{ $money($r['final']) }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted" style="padding:24px">There are no products in this section yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (count($rows) > 80)<p class="muted" style="font-size:12.5px;margin-top:10px">Showing the first 80 of {{ count($rows) }} products.</p>@endif
    </div>

    @unless ($ratesMode && $isBars)
    <button type="submit" class="btn-sm">Save {{ strtolower($label) }} pricing</button>
    <span class="muted" style="font-size:12.5px;margin-left:12px">Saving updates every live-rate price on the website straight away. Orders already placed keep their prices.</span>
    @endunless
</form>

<script>
(function () {
    const form = document.getElementById('pricingForm');
    if (!form) return;
    const money = n => 'Rs. ' + Math.round(n).toLocaleString('en-US');
    const set = (id, html) => { const el = document.querySelector('[data-pv="' + id + '"]'); if (el) el.innerHTML = html; };
    const labels = {default: 'Section premium', weight: 'Weight premium', product: "Product's own", none: 'No premium'};

    // Fixed premiums say what they are added per; percentages do not.
    const syncPremium = box => {
        const fixed = box.querySelector('[data-prem-type]').value === 'fixed';
        box.querySelector('[data-prem-unit]').hidden = !fixed;
    };
    form.querySelectorAll('[data-prem]').forEach(syncPremium);
    form.querySelectorAll('[data-tier-mode]').forEach(sel => sel.addEventListener('change', () => {
        sel.parentElement.querySelector('[data-tier-fields]').hidden = sel.value !== 'custom';
    }));

    let timer = null, token = 0;
    const refresh = () => {
        const mine = ++token;
        fetch(form.dataset.previewUrl, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (!data || mine !== token) return;
                data.tiers.forEach(t => {
                    if (!t.ok) return;
                    set('t' + t.key + '-base', money(t.base));
                    set('t' + t.key + '-premium', money(t.premium));
                    set('t' + t.key + '-final', '<b style="font-weight:500">' + money(t.final) + '</b>');
                });
                data.rows.forEach(r => {
                    if (!r.ok) return;
                    set('p' + r.id + '-base', money(r.base));
                    set('p' + r.id + '-premium', money(r.premium));
                    set('p' + r.id + '-final', '<b style="font-weight:500">' + money(r.final) + '</b>');
                    set('p' + r.id + '-source', (labels[r.source] || '') + (r.text ? ' <span class="muted" style="font-size:12px">· ' + r.text + '</span>' : ''));
                });
            })
            .catch(() => {});
    };
    form.addEventListener('input', e => {
        const box = e.target.closest('[data-prem]'); if (box) syncPremium(box);
        clearTimeout(timer); timer = setTimeout(refresh, 250);
    });
    form.addEventListener('change', e => {
        const box = e.target.closest('[data-prem]'); if (box) syncPremium(box);
        clearTimeout(timer); timer = setTimeout(refresh, 100);
    });
})();
</script>
<style>
    .prem{display:inline-flex;gap:8px;align-items:center;flex-wrap:wrap}
    .prem input[type=number]{width:150px}
    .adm-table td.num,.adm-table th.num{text-align:right;white-space:nowrap}
    .adm-table td select,.adm-table td input[type=number]{max-width:200px}
</style>
@endsection
