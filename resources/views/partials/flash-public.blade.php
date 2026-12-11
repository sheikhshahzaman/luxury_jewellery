{{-- Messages that belong to no particular spot: a quiet banner at the top of the page content (never a floating pop-up in the corner). --}}
@if (! session('flash_zone') && (session('success') || session('error') || session('info')))
    <div class="container page-notice-wrap">
        @foreach (['error' => 'alert', 'success' => 'status', 'info' => 'status'] as $type => $role)
            @if (session($type))
                <div class="notice notice-{{ $type }} page-notice" role="{{ $role }}" data-notice @if ($type === 'success') data-autohide @endif>
                    <span class="notice-text">{{ session($type) }}</span>
                </div>
            @endif
        @endforeach
    </div>
@endif