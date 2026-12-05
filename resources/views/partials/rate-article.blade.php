@if (! empty($seo['body']))
<section class="rp-section rp-article">
    <div class="container rp-narrow">
        <h2 class="display">{{ $seo['body_title'] }}</h2>
        @foreach ($seo['body'] as $paragraph)
            <p>{{ $paragraph }}</p>
        @endforeach
    </div>
</section>
@endif