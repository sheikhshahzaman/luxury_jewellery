{{-- The coupon section shared by the cart and checkout. Collapsed by default: one "Check Your Available Coupons" button opens the offers that match
     this cart (CartService::couponOffers()). $formId: when set the controls belong to outside <form id> elements (checkout nests everything in its own form). --}}
@php
    $apply = isset($formId) ? 'form="'.$formId.'-apply"' : '';
    $remove = isset($formId) ? 'form="'.$formId.'-remove"' : '';
    $offers = $coupon_offers ?? [];
@endphp
<div class="coupon-section" data-coupon-section>
    <button type="button" class="coupon-toggle" data-toggle="couponOffers" aria-expanded="false" aria-controls="couponOffers">
        <span class="coupon-toggle-label">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 9a2 2 0 0 0 0 4v3a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-3a2 2 0 0 1 0-4V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v3Z"/><path d="M13 5v2m0 4v2m0 4v2" stroke-dasharray="1 0"/></svg>
            Check Your Available Coupons
            @if (count($offers) > 0)<span class="coupon-count" aria-label="{{ count($offers) }} available">{{ count($offers) }}</span>@endif
        </span>
        <svg class="coupon-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </button>

    <div class="coupon-offers" id="couponOffers" hidden>
        @forelse ($offers as $offer)
            @php $c = $offer['coupon']; @endphp
            <div class="co-offer {{ $offer['qualifies'] ? 'is-eligible' : 'is-locked' }} {{ $offer['best'] ? 'is-best' : '' }}">
                <div class="co-offer-head">
                    <b class="co-offer-badge">{{ $c->badge() }}</b>
                    @if ($offer['best'])
                        <span class="co-offer-tag">Best saving</span>
                    @elseif ($offer['qualifies'])
                        <span class="co-offer-tag soft">You qualify</span>
                    @endif
                </div>
                <ul class="co-offer-terms">
                    @foreach ($c->termLines() as $term)
                        <li>{{ $term }}</li>
                    @endforeach
                </ul>
                @if ($offer['qualifies'])
                    <p class="co-offer-save">Saves {{ price_format($offer['benefit']) }} on this cart</p>
                @elseif ($offer['shortfall'])
                    <p class="co-offer-short">{{ $offer['shortfall'] }}</p>
                @endif
                <div class="co-offer-actions">
                    <code>{{ $c->code }}</code>
                    <button type="button" class="offer-copy" data-code="{{ $c->code }}">Copy</button>
                    @if ($offer['applied'])
                        <span class="co-offer-applied">Applied ✓</span>
                    @elseif ($offer['qualifies'])
                        @if (isset($formId))
                            <button type="submit" {!! $apply !!} name="offer_code" value="{{ $c->code }}" formnovalidate class="co-offer-apply">Apply coupon</button>
                        @else
                            <form method="POST" action="{{ route('coupon.apply') }}">
                                @csrf
                                <input type="hidden" name="offer_code" value="{{ $c->code }}">
                                <button type="submit" class="co-offer-apply">Apply coupon</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <p class="coupon-none">No coupons are currently available for your cart.</p>
        @endforelse
        @if (count($offers) > 0)
            <p class="coupon-fineprint">Only one discount applies to an order: the largest one you qualify for. <a href="{{ route('page.offers') }}">View all offers</a></p>
        @endif
    </div>

    @if ($coupon)
        <div class="coupon-on">
            <span>✦ {{ $coupon->code }} — {{ $coupon->summary }}</span>
            @if (isset($formId))
                <button type="submit" {!! $remove !!} aria-label="Remove coupon">×</button>
            @else
                <form method="POST" action="{{ route('coupon.remove') }}">
                    @csrf
                    <button type="submit" aria-label="Remove coupon">×</button>
                </form>
            @endif
        </div>
        @unless ($coupon_applied)
            <div class="free-ship-note">Not applied: your shopping discount is larger. Offers and coupons are not combined.</div>
        @endunless
    @else
        @if (isset($formId))
            <div class="coupon-form">
                <input type="text" name="code" placeholder="Coupon code" aria-label="Coupon code" autocomplete="off" {!! $apply !!} @error('code') aria-invalid="true" @enderror>
                <button type="submit" {!! $apply !!}>Apply</button>
            </div>
        @else
            <form class="coupon-form" method="POST" action="{{ route('coupon.apply') }}">
                @csrf
                <input type="text" name="code" placeholder="Coupon code" aria-label="Coupon code" autocomplete="off" @error('code') aria-invalid="true" @enderror>
                <button type="submit">Apply</button>
            </form>
        @endif
    @endif

    {{-- Result of applying or removing a coupon, right here --}}
    @include('partials.notice', ['zone' => 'coupon'])
    @error('code')
        <div class="notice notice-error" role="alert" data-notice data-scroll><span class="notice-text">{{ $message }}</span></div>
    @enderror
</div>