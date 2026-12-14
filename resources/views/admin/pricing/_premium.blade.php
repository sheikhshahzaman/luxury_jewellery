{{-- One premium: type (percentage or fixed PKR), value, and (fixed only) the unit it is added per. $prefix names the fields (prefix[type] ...), or pass $names to name them yourself. $value is the current premium. --}}
@php
    $isFixed = ($value['type'] ?? 'percent') === 'fixed';
    $n = $names ?? ['type' => $prefix.'[type]', 'value' => $prefix.'[value]', 'unit' => $prefix.'[unit]'];
@endphp
<span class="prem" data-prem>
    <select name="{{ $n['type'] }}" aria-label="Premium type" data-prem-type>
        @foreach (\App\Services\MetalPricing::TYPES as $v => $l)
            <option value="{{ $v }}" @selected(($value['type'] ?? 'percent') === $v)>{{ $l }}</option>
        @endforeach
    </select>
    <input type="number" step="0.000001" min="0" name="{{ $n['value'] }}" value="{{ rtrim(rtrim(number_format((float) ($value['value'] ?? 0), 6, '.', ''), '0'), '.') ?: '0' }}" aria-label="Premium amount" data-prem-value>
    <select name="{{ $n['unit'] }}" aria-label="Fixed premium unit" data-prem-unit @if(! $isFixed) hidden @endif>
        @foreach (\App\Services\MetalPricing::UNITS as $v => $l)
            <option value="{{ $v }}" @selected(($value['unit'] ?? 'piece') === $v)>{{ $l }}</option>
        @endforeach
    </select>
</span>
