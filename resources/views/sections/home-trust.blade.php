@php
    $trust = [
        ['Delivery Nationwide', 'Insured delivery across Pakistan.', '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/>'],
        ['Guaranteed Original Products', 'Every piece is genuine gold or silver.', '<path d="M12 3c2.5 2 5.5 3 8 3 0 7-3 11-8 15C7 17 4 13 4 6c2.5 0 5.5-1 8-3Z"/><path d="m9 12 2 2 4-4"/>'],
        ['Lab Test Report', 'Purity report available with your piece.', '<path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 2 3h10a2 2 0 0 0 2-3l-5-9V3"/><path d="M8 15h8"/>'],
        ['Secure Payment', payment_methods_summary(), '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/>'],
    ];
@endphp
<section class="ht" aria-label="Our promises">
    <div class="container">
        <div class="ht-grid">
            @foreach ($trust as [$title, $text, $icon])
                <div class="ht-item reveal">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true">{!! $icon !!}</svg>
                    <div><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
                </div>
            @endforeach
        </div>
        <p class="ht-note reveal">Gold and silver rates on this site are live market-based rates shown for information. The final price of a piece is confirmed when you order. Product photos are for illustration; finish and weight can vary slightly between pieces.</p>
    </div>
</section>
