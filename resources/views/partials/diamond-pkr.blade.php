{{-- Diamond price guide in rupees. $pkr = App\Services\DiamondPkr::table() (null = no USD/PKR rate, no rupee figures are shown). --}}
@php $rs = fn ($v) => 'Rs '.number_format($v); @endphp
@if ($pkr)
    <div class="rp-table-wrap">
        <table class="rp-table rp-table-guide">
            <caption class="sr-only">Indicative natural round diamond price in Pakistani rupees by carat weight</caption>
            <thead>
                <tr><th scope="col">Carat</th><th scope="col">Price per carat<small>PKR, from low to high grades</small></th><th scope="col">Price of the stone<small>PKR, from low to high grades</small></th></tr>
            </thead>
            <tbody>
                @foreach ($pkr['rows'] as $row)
                    <tr>
                        <th scope="row">{{ $row['carat'] }} ct</th>
                        <td data-label="Per carat">≈ {{ $rs($row['per_ct'][0]) }} – {{ $rs($row['per_ct'][1]) }}</td>
                        <td data-label="Stone">≈ {{ $rs($row['total'][0]) }} – {{ $rs($row['total'][1]) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <ul class="rp-pkr-meta">
        <li><b>How these are worked out.</b> They are the US dollar ranges published by <a href="{{ $pkr['guide']['url'] }}" target="_blank" rel="noopener nofollow">{{ $pkr['guide']['name'] }}</a> ({{ $pkr['guide']['dated'] }}), multiplied by today's USD/PKR rate and rounded to the nearest Rs 1,000. Nothing else is added.</li>
        <li><b>Rate used.</b> 1 USD = Rs {{ number_format($pkr['rate'], 2) }}@if ($pkr['rate_at']), updated {{ $pkr['rate_at']->format('j F Y, g:i A') }} PKT @endif @if ($pkr['rate_source'])(source: {{ $pkr['rate_source'] }})@endif. Price guide researched on {{ $pkr['researched_on'] }}.</li>
        <li><b>Limits.</b> This is an <b>indicative range, not a live price and not a LAX Jewellers or Pakistani market price.</b> Import costs, taxes, the seller's margin and the grading report are not included, and each range runs from a lower-grade to a top-grade stone. We found no reliable published diamond price list in rupees, so none is shown.</li>
    </ul>
@else
    <p class="rp-empty">The dollar to rupee rate is not available right now, so rupee figures are not shown. See the <a href="{{ route('rate.diamond') }}#price-guide">diamond price guide</a> for the published dollar ranges.</p>
@endif