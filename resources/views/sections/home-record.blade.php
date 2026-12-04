@php
    $record = [
        ['100%', 'Authentic products'],
        ['Live', 'International rates'],
        ['Free', 'XRF purity testing'],
        ['Pan-Pakistan', 'Insured delivery'],
    ];
@endphp
<section class="hr" aria-labelledby="record-title">
    <div class="container">
        <div class="hr-head reveal">
            <div class="eyebrow">Our track record</div>
            <h2 class="display" id="record-title">Trusted for honest gold &amp; silver</h2>
        </div>
        <div class="hr-grid">
            @foreach ($record as [$value, $label])
                <div class="hr-item reveal"><b>{{ $value }}</b><span>{{ $label }}</span></div>
            @endforeach
        </div>
    </div>
</section>
