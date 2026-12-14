{{-- Rate table. $table from App\Services\RateTables, $first = label of the purity column. --}}
@php $rs = fn ($v) => 'Rs '.number_format($v); @endphp
@if ($table)
    <div class="rp-stamp">
        <span class="rp-stamp-label">Last updated</span>
        @if ($table['updated_at'])
            <time datetime="{{ $table['updated_at']->toIso8601String() }}">{{ $table['updated_at']->format('j F Y, g:i A') }} {{ $table['updated_at']->format('T') }}</time>
        @else
            <span>time not recorded</span>
        @endif
    </div>
    @if ($table['stale'])
        <p class="rp-stale" role="note">This rate was last saved more than {{ (int) config('rates.stale_after_hours', 24) }} hours ago and may not be current. See the <a href="{{ route('rates.index') }}">live rates page</a> for the latest.</p>
    @endif
    <div class="rp-table-wrap">
        @if (! empty($table['sizes']))
            <table class="rp-table rp-table-sizes">
                <caption class="sr-only">{{ $table['metal'] }} rate in Pakistani rupees by size</caption>
                <thead>
                    <tr><th scope="col">{{ $first }}</th><th scope="col">Rate</th></tr>
                </thead>
                <tbody>
                    @foreach ($table['sizes'] as $size)
                        <tr>
                            <th scope="row">{{ $size['label'] }}<small>{{ rtrim(rtrim(number_format($size['grams'], 4), '0'), '.') }} g</small></th>
                            <td data-label="Rate">{{ $rs($size['price']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <table class="rp-table">
                <caption class="sr-only">{{ $table['metal'] }} rate in Pakistani rupees by purity</caption>
                <thead>
                    <tr><th scope="col">{{ $first }}</th><th scope="col">Per tola</th><th scope="col">Per 10 grams</th><th scope="col">Per 1 gram</th></tr>
                </thead>
                <tbody>
                    @foreach ($table['rows'] as $row)
                        <tr @class(['is-base' => $row['factor'] >= 1])>
                            <th scope="row">{{ $row['label'] }}@if ($row['factor'] < 1)<small>{{ rtrim(rtrim(number_format($row['factor'] * 100, 1), '0'), '.') }}% of the base rate</small>@else<small>base rate</small>@endif</th>
                            <td data-label="Per tola">{{ $rs($row['tola']) }}</td>
                            <td data-label="Per 10 grams">{{ $rs($row['ten_gram']) }}</td>
                            <td data-label="Per 1 gram">{{ $rs($row['gram']) }}</td>
                        </tr>
                    @endforeach
                    @if (! empty($table['rawa']))
                        <tr class="is-rawa">
                            <th scope="row">Raw gold (Rawa) 24K<small>our Rawa rate</small></th>
                            <td data-label="Per tola">{{ $rs($table['rawa']['tola']) }}</td>
                            <td data-label="Per 10 grams">{{ $rs($table['rawa']['ten_gram']) }}</td>
                            <td data-label="Per 1 gram">{{ $rs($table['rawa']['gram']) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        @endif
    </div>    <p class="rp-foot">Pakistani rupees (PKR). One tola = {{ rtrim(rtrim(number_format($table['tola_grams'], 4), '0'), '.') }} grams. Rates are indicative and move with the market; your final price is confirmed when you order.</p>
@else
    <p class="rp-empty">The rate is not available right now. Please check the <a href="{{ route('rates.index') }}">live rates page</a> or <a href="{{ route('page.contact') }}">contact us</a>.</p>
@endif