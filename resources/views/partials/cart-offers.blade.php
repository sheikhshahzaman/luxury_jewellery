{{-- Offers the current cart is eligible for (or close to), with a copy button and an Apply button. $coupon_offers from CartService::couponOffers(). --}}
@if (! empty($coupon_offers))
    <section class="cart-offers" aria-label="Offers for your cart">
        <h2 class="cart-offers-title"><span aria-hidden="true">✦</span> Special offers for your cart</h2>
        @foreach ($coupon_offers as $offer)
            @php $c = $offer['coupon']; @endphp
            <div class="cart-offer {{ $offer['qualifies'] ? 'is-eligible' : 'is-locked' }} {{ $offer['best'] ? 'is-best' : '' }}">
                @if ($offer['best'])
                    <span class="cart-offer-tag">Best saving: Rs. {{ number_format($offer['benefit']) }} off your order</span>
                @elseif ($offer['qualifies'])
                    <span class="cart-offer-tag soft">You qualify · saves {{ price_format($offer['benefit']) }}</span>
                @endif
                <p class="cart-offer-text"><strong>{{ $offer['qualifies'] ? 'Special Offer Available!' : 'Almost there!' }}</strong> {{ $offer['sentence'] }}</p>
                @if ($offer['shortfall'])
                    <p class="cart-offer-short">{{ $offer['shortfall'] }}</p>
                @endif
                <div class="cart-offer-actions">
                    <code>{{ $c->code }}</code>
                    <button type="button" class="offer-copy" data-code="{{ $c->code }}">Copy</button>
                    @if ($offer['applied'])
                        <span class="cart-offer-applied">Applied ✓</span>
                    @elseif ($offer['qualifies'])
                        <form method="POST" action="{{ route('coupon.apply') }}">
                            @csrf
                            <input type="hidden" name="code" value="{{ $c->code }}">
                            <button type="submit" class="cart-offer-apply">Apply coupon</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
        <a href="{{ route('page.offers') }}" class="cart-offers-link">View Offers &amp; Apply Coupon →</a>
        @if (count(array_filter($coupon_offers, fn ($o) => $o['qualifies'])) > 1)
            <p class="cart-offers-note">Only one discount applies to an order: the largest one you qualify for.</p>
        @endif
    </section>
@endif