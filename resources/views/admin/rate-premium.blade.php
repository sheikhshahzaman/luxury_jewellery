@extends('layouts.admin')

@section('title', 'Rate premium')

@php
    $money = fn ($n) => 'Rs '.number_format($n);
    $rawa = \App\Models\MetalRate::RAWA_KEY;
@endphp

@section('content')
<div class="adm-toolbar">
    <span style="color:var(--moss);font-size:13.5px;line-height:1.6">
        This is the <b>only place premium is added</b>. Each line shows the live rate exactly as the Live Rates board has it. Add a premium to it (a percentage or a fixed amount, plus or minus)
        and the <b>final rate</b> is what the Live Rates page, the gold and silver rate pages and every product use.
    </span>
    <span style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('rates.index') }}" target="_blank" class="btn-sm ghost">View rates page &#8599;</a>
        <a href="{{ route('admin.rates.index') }}" class="btn-sm ghost">Live rates board</a>
    </span>
</div>

@if (! $on)
    <div class="reject-note" style="margin-bottom:16px">Rate premium is not switched on yet. The website still uses the older premiums in Metal pricing. Saving this page switches it on.</div>
@endif

@if ($errors->any())
    <div class="reject-note" style="margin-bottom:16px">@foreach ($errors->all() as $e){{ $e }}<br>@endforeach</div>
@endif

<form class="adm-form" method="POST" action="{{ route('admin.rate-premium.update') }}" id="premiumForm">
    @csrf

    @foreach ($groups as $metal => $title)
        @continue(! isset($rows[$metal]) || $rows[$metal]->isEmpty())
        <div class="adm-panel">
            <h2>{{ $title }}</h2>
            <div class="adm-table-wrap" style="border:none">
                <table class="adm-table" style="min-width:760px">
                    <thead>
                        <tr><th>Size</th><th class="num">Live rate</th><th>Premium</th><th class="num">Premium adds</th><th class="num">Final rate (on the website)</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($rows[$metal] as $r)
                            @php $m = $stored[$r['key']] ?? null; @endphp
                            @continue(! $m)
                            @php
                                $type = old("premium.{$m->id}.type", $m->premium_type ?: 'percent');
                                $value = old("premium.{$m->id}.value", rtrim(rtrim(number_format((float) $m->premium_value, 6, '.', ''), '0'), '.') ?: '0');
                            @endphp
                            <tr data-row data-live="{{ $r['_live_buy'] }}">
                                <th scope="row" style="font-weight:500">{{ $r['size'] }}@if ($r['note'])<div class="muted" style="font-size:12px;font-weight:400">{{ $r['note'] }}</div>@endif</th>
                                <td class="num">{{ $money($r['_live_buy']) }}</td>
                                <td>
                                    <span style="display:inline-flex;gap:8px;align-items:center;flex-wrap:wrap">
                                        <select name="premium[{{ $m->id }}][type]" aria-label="Premium type for {{ $r['size'] }}" data-type style="width:auto">
                                            @foreach (\App\Services\RatePremium::TYPES as $k => $label)
                                                <option value="{{ $k }}" @selected($type === $k)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <input type="number" step="any" name="premium[{{ $m->id }}][value]" value="{{ $value }}" aria-label="Premium for {{ $r['size'] }}" data-value style="width:130px" required>
                                    </span>
                                    @error("premium.{$m->id}.value")<span class="field-error">{{ $message }}</span>@enderror
                                </td>
                                <td class="num" data-add>{{ $on ? $money($r['_premium']) : '–' }}</td>
                                <td class="num" data-final><b style="font-weight:500">{{ $on ? $money($r['buy']) : $money($r['_live_buy']) }}</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach

    <p class="muted" style="font-size:12.5px;line-height:1.7;margin:4px 0 16px">
        A percentage is added to that size's live rate. A fixed amount is added to the rate of that size (Rs 500 on the 1 tola line makes 1 tola Rs 500 dearer). Use a minus sign to lower a rate.
        The premium goes on the <b>buy</b> rate, the price customers pay; the sell rate is not changed. The preview updates as you type and nothing changes on the website until you save.
        A product takes its price from the line that matches its size (a 1 tola bar from the 1 tola line, a 10 gram bar from the 10 gram line, jewellery by the nearest smaller line).
        The Raw gold (Rawa) line follows the live 24K gold rate and gets its premium here like the others; it never prices products.
    </p>

    <button class="btn-sm" type="submit">Save premiums</button>
</form>

<script>
(function () {
    var fmt = function (n) { return 'Rs ' + Math.round(n).toLocaleString('en-US'); };
    document.querySelectorAll('[data-row]').forEach(function (tr) {
        var live = parseFloat(tr.dataset.live), type = tr.querySelector('[data-type]'), val = tr.querySelector('[data-value]');
        var add = tr.querySelector('[data-add]'), fin = tr.querySelector('[data-final] b');
        function update() {
            var v = parseFloat(val.value);
            if (isNaN(v)) { v = 0; }
            var amount = type.value === 'fixed' ? v : live * v / 100;
            var final = Math.max(0, Math.round(live + amount));
            add.textContent = (final - live < 0 ? '-' : '') + fmt(Math.abs(final - live));
            fin.textContent = fmt(final);
        }
        type.addEventListener('change', update);
        val.addEventListener('input', update);
        update();
    });
})();
</script>
@endsection