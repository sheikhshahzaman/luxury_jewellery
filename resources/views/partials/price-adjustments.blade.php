{{-- Discount, offer and packaging rows for the cart and checkout order summaries. --}}
@if ($discount > 0)
    <div class="sum-row"><span>Discount ({{ $coupon->code }})</span><b>−{{ price_format($discount) }}</b></div>
@endif
@foreach ($offers as $offer)
    <div class="sum-row"><span>{{ $offer['label'] }}</span><b>−{{ price_format($offer['amount']) }}</b></div>
@endforeach
@if ($packaging_fee > 0)
    <div class="sum-row"><span>{{ $packaging['label'] }}</span><b>{{ price_format($packaging_fee) }}</b></div>
    @if ($packaging_discount > 0)
        <div class="sum-row"><span>{{ $packaging['offer_label'] }}</span><b>−{{ price_format($packaging_discount) }}</b></div>
    @endif
@endif
