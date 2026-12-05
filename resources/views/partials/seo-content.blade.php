{{-- Article and FAQs written for a page (see App\Support\Seo). Both are optional.
     Body: a lead paragraph, then one card per section. A line starting "## " is a card title; without any, titles are made from the page heading. --}}
@if (! empty($seo['body']))
    @php
        $lead = null; $cards = [];
        $headed = collect($seo['body'])->contains(fn ($l) => str_starts_with($l, '## '));
        foreach ($seo['body'] as $line) {
            if (str_starts_with($line, '## ')) { $cards[] = ['title' => substr($line, 3), 'text' => []]; }
            elseif ($cards && $headed) { $cards[array_key_last($cards)]['text'][] = $line; }
            elseif ($lead === null) { $lead = $line; }
            else { $cards[] = ['title' => null, 'text' => [$line]]; }
        }
        $subject = is_string($seo['h1'] ?? null) ? mb_strtolower($seo['h1']) : null;
        $auto = $subject ? ['About our '.$subject, 'Choosing '.$subject, 'Visit or order'] : [];
        foreach ($cards as $i => &$card) { $card['title'] ??= $auto[$i] ?? null; } unset($card);
    @endphp
    <section class="seo-content sx">
        <div class="container sx-wrap">
            <header class="sx-head">
                <span class="sx-eyebrow">Guide</span>
                <h2 class="display">{{ $seo['body_title'] }}</h2>
                @if ($lead)<p class="sx-lead">{{ $lead }}</p>@endif
            </header>
            @if ($cards)
                <div class="sx-cards @if (count($cards) === 1) is-one @endif">
                    @foreach ($cards as $i => $card)
                        <article class="sx-card">
                            <span class="sx-no" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            @if ($card['title'])<h3>{{ $card['title'] }}</h3>@endif
                            @foreach ($card['text'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
                        </article>
                    @endforeach
                </div>
            @endif
            @if (! empty($seo['links']))
                <nav class="seo-links sx-links" aria-label="{{ $seo['links_label'] ?? 'Related pages' }}">
                    <b>{{ $seo['links_label'] ?? 'Related' }}</b>
                    @foreach ($seo['links'] as [$label, $href])
                        <a href="{{ $href }}">{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
    </section>
@endif

@if (! empty($seo['faqs']))
    <section class="seo-faq sx-faq">
        <div class="container sx-wrap">
            <header class="sx-head">
                <span class="sx-eyebrow">FAQ</span>
                <h2 class="display">{{ $seo['faq_title'] ?? 'Frequently asked questions' }}</h2>
            </header>
            <div class="sx-faq-list">
                @foreach ($seo['faqs'] as [$question, $answer])
                    <details class="faq-item">
                        <summary><h3>{{ $question }}</h3></summary>
                        <p>{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endif