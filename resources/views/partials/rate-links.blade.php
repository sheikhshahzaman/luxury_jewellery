{{-- Internal links: $heading, $collections = [group, children], $extra = [[label, href], ...] --}}
<section class="rp-section rp-links" aria-labelledby="rp-links-title">
    <div class="container rp-narrow">
        <h2 class="display" id="rp-links-title">{{ $heading }}</h2>
        <div class="rp-chips">
            @if ($collections['group'])
                <a href="{{ $collections['group']->url }}" class="rp-chip is-main">{{ $collections['group']->name }}</a>
            @endif
            @foreach ($collections['children'] as $child)
                <a href="{{ $child->url }}" class="rp-chip">{{ $collections['group']->name }} · {{ $child->name }}</a>
            @endforeach
            @foreach ($extra ?? [] as [$label, $href])
                <a href="{{ $href }}" class="rp-chip">{{ $label }}</a>
            @endforeach
        </div>
    </div>
</section>