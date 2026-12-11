{{-- Coupon box shared by the cart and checkout. $form: when set, the controls belong to that outside <form id> (checkout nests everything in its own form). --}}
@php $apply = isset($formId) ? 'form="'.$formId.'-apply"' : ''; $remove = isset($formId) ? 'form="'.$formId.'-remove"' : ''; @endphp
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
            <input type="text" name="code" placeholder="Coupon code" aria-label="Coupon code" {!! $apply !!} required>
            <button type="submit" {!! $apply !!}>Apply</button>
        </div>
    @else
        <form class="coupon-form" method="POST" action="{{ route('coupon.apply') }}">
            @csrf
            <input type="text" name="code" placeholder="Coupon code" required>
            <button type="submit">Apply</button>
        </form>
    @endif
@endif