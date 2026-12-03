{{-- Article and FAQs written for a page (see App\Support\Seo). Both are optional. --}}
@if (! empty($seo['body']))
    <section class="seo-content">
        <div class="container seo-narrow">
            <h2 class="display">{{ $seo['body_title'] }}</h2>
            @foreach ($seo['body'] as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
            @if (! empty($seo['links']))
                <nav class="seo-links" aria-label="{{ $seo['links_label'] ?? 'Related pages' }}">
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
    <section class="seo-faq">
        <div class="container seo-narrow">
            <h2 class="display">{{ $seo['faq_title'] ?? 'Frequently asked questions' }}</h2>
            @foreach ($seo['faqs'] as [$question, $answer])
                <details class="faq-item">
                    <summary><h3>{{ $question }}</h3></summary>
                    <p>{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </section>
@endif
