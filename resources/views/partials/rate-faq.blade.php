@if (! empty($seo['faqs']))
<section class="rp-section rp-faq" aria-labelledby="rp-faq-title">
    <div class="container rp-narrow">
        <h2 class="display" id="rp-faq-title">Frequently asked questions</h2>
        @foreach ($seo['faqs'] as [$question, $answer])
            <details class="faq-item rp-item">
                <summary><h3>{{ $question }}</h3><span class="rp-icon" aria-hidden="true"></span></summary>
                <div class="rp-answer">{{ $answer }}</div>
            </details>
        @endforeach
    </div>
</section>
@endif