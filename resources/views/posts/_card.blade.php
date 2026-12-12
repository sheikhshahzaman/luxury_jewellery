{{-- Article card. $post, $section; $feature = larger lead card. --}}
<article class="pc @if (! empty($feature)) pc-feature @endif reveal">
    <a class="pc-media" href="{{ $post->url }}" tabindex="-1" aria-hidden="true">
        @if ($post->image_url)
            <img src="{{ $post->image_url }}" alt="{{ $post->image_alt }}" loading="lazy" width="800" height="500">
        @else
            <span class="pc-blank"><img src="{{ asset('media/lax-monogram.png') }}" alt="" width="400" height="336" loading="lazy"></span>
        @endif
    </a>
    <div class="pc-body">
        <div class="pc-meta">
            @if ($post->category)<a class="pc-cat" href="{{ route($section['index'], ['category' => $post->category_slug]) }}">{{ $post->category }}</a>@endif
            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time>
        </div>
        <h3><a href="{{ $post->url }}">{{ $post->title }}</a></h3>
        @if ($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
        <a class="pc-more" href="{{ $post->url }}" aria-label="{{ ($locale ?? 'en') === 'ur' ? $post->title.' parhein' : 'Read '.$post->title }}">{{ ($locale ?? 'en') === 'ur' ? 'Guide parhein' : 'Read '.($section['type'] === 'news' ? 'story' : 'guide') }} <span aria-hidden="true">→</span></a>
    </div>
</article>