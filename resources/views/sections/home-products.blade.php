{{-- One homepage product section. $section = [title, eyebrow, line, products, url, link]; $feature = larger lead card (rings). --}}
@if ($section['products']->isNotEmpty())
    <section class="hp @if (! empty($feature)) hp-feature @endif @if (! empty($alt)) hp-alt @endif" id="{{ $anchor ?? '' }}">
        <div class="container">
            <div class="hp-head reveal">
                <div>
                    <div class="eyebrow">{{ $section['eyebrow'] }}</div>
                    <h2 class="display">{{ $section['title'] }}</h2>
                    <p>{{ $section['line'] }}</p>
                </div>
                <a href="{{ $section['url'] }}" class="link-more">{{ $section['link'] }}</a>
            </div>
            <div class="hp-grid">
                @foreach ($section['products'] as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </div>
    </section>
@endif
