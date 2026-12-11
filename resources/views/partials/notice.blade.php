{{-- A message shown where it matters. A controller sets session('flash_zone') to the name of the place (coupon, buy, bubble, cartpage, checkout, contact, newsletter);
     the page prints it here, inside that place. Messages with no zone are shown by partials.flash-public. --}}
@if (! empty($zone) && session('flash_zone') === $zone)
    @foreach (['error' => 'alert', 'success' => 'status', 'info' => 'status'] as $type => $role)
        @if (session($type))
            <div class="notice notice-{{ $type }} {{ $class ?? '' }}" role="{{ $role }}" data-notice data-zone="{{ $zone }}"
                 @if ($type === 'success' || ($class ?? '') === 'notice-bubble') data-autohide @endif
                 @if (empty($noscroll) && ($class ?? '') !== 'notice-bubble') data-scroll @endif>
                <span class="notice-text">{{ session($type) }}</span>
                @if ($zone === 'bubble' && $type === 'success' && session('flash_link'))
                    <a href="{{ session('flash_link') }}" class="notice-link">View cart</a>
                @endif
            </div>
        @endif
    @endforeach
@endif