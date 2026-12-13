{{-- "By ... you agree to our ..." with links to the policy pages that are published (Admin > Pages & policies). --}}
@php
    $agreeLinks = \App\Models\Page::published()->whereIn('slug', ['terms-and-conditions', 'privacy-policy', 'return-and-refund-policy'])->get()->keyBy('slug');
    $agreeParts = collect(['terms-and-conditions' => 'Terms & Conditions', 'return-and-refund-policy' => 'Return & Refund Policy', 'privacy-policy' => 'Privacy Policy'])
        ->filter(fn ($label, $slug) => $agreeLinks->has($slug));
@endphp
@if ($agreeParts->isNotEmpty())
    <p class="policy-agree">{{ $action }} you agree to our
        @foreach ($agreeParts as $slug => $label)<a href="{{ $agreeLinks[$slug]->url }}" target="_blank" rel="noopener">{{ $label }}</a>{{ $loop->remaining > 1 ? ', ' : ($loop->remaining === 1 ? ' and ' : '') }}@endforeach.
    </p>
@endif