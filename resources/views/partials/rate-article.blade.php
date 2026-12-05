@if (! empty($seo['body']))
@php
    // Intro paragraph(s) first, then one card per "## heading" section.
    $intro = []; $sections = [];
    foreach ($seo['body'] as $line) {
        if (str_starts_with($line, '## ')) { $sections[] = ['title' => substr($line, 3), 'text' => []]; }
        elseif ($sections) { $sections[array_key_last($sections)]['text'][] = $line; }
        else { $intro[] = $line; }
    }
@endphp
<section class="rp-section rp-article" aria-labelledby="rp-article-title">
    <div class="container">
        <header class="rp-article-head reveal">
            <span class="rp-eyebrow">Guide</span>
            <h2 class="display" id="rp-article-title">{{ $seo['body_title'] }}</h2>
            @foreach ($intro as $paragraph)<p class="rp-article-lead">{{ $paragraph }}</p>@endforeach
        </header>
        <div class="rp-cards">
            @foreach ($sections as $i => $s)
                <article class="rp-card reveal">
                    <span class="rp-card-no" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3>{{ $s['title'] }}</h3>
                    @foreach ($s['text'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif