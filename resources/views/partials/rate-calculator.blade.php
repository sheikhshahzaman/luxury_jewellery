{{-- Gold Rate Calculator: the per-tola and per-gram figures for each purity come from the same RateTables rows as the
     table beside it (so the same live board and the same purity maths); public/js/rate-calc.js only swaps which one shows.
     Without JavaScript it simply shows 24K. --}}
@php
    $rs = fn ($v) => 'Rs '.number_format($v);
    $rows = collect($table['rows']);
    $first = $rows->firstWhere('key', '24K') ?? $rows->first();
    $pct = fn ($row) => rtrim(rtrim(number_format($row['factor'] * 100, 1), '0'), '.');
@endphp
<div class="rp-calc" data-rate-calc>
    <div class="rp-calc-label" id="rp-calc-label">Choose gold purity</div>
    <div class="rp-calc-btns" role="radiogroup" aria-labelledby="rp-calc-label">
        @foreach ($rows as $row)
            <button type="button" role="radio" class="rp-calc-btn" aria-checked="{{ $row['key'] === $first['key'] ? 'true' : 'false' }}" tabindex="{{ $row['key'] === $first['key'] ? '0' : '-1' }}"
                    data-key="{{ $row['key'] }}" data-label="{{ $row['label'] }}" data-pct="{{ $pct($row) }}" data-tola="{{ $row['tola'] }}" data-gram="{{ $row['gram'] }}">{{ $row['key'] }}</button>
        @endforeach
    </div>

    <div class="rp-calc-out" aria-live="polite">
        <div class="rp-calc-tile">
            <span>Gold rate per tola</span>
            <b data-calc-tola>{{ $rs($first['tola']) }}</b>
        </div>
        <div class="rp-calc-tile">
            <span>Gold rate per gram</span>
            <b data-calc-gram>{{ $rs($first['gram']) }}</b>
        </div>
    </div>
    <p class="rp-calc-note"><span data-calc-label>{{ $first['label'] }}</span> · <span data-calc-pct>{{ $pct($first) }}</span>% of the 24K rate. Same rates as the table, in Pakistani rupees.</p>
</div>