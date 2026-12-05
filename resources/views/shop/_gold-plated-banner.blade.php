{{-- Premium banner on the Gold-Plated Jewellery collection page (the group itself): image, short story, and links to its types. --}}
@if ($activeCategory && $activeCategory->isGroup() && $activeCategory->slug === 'gold-plated-jewellery')
    <section class="gpb" aria-label="About the Gold-Plated Jewellery collection">
        <div class="container">
            <div class="gpb-inner">
                <div class="gpb-copy">
                    <div class="eyebrow">Featured collection</div>
                    <h2 class="display">The look of gold, for every day and every occasion</h2>
                    <p>Each gold-plated piece has a thin layer of gold over another metal, with its price set per piece and shown on the page. Browse by type:</p>
                    <ul class="gpb-chips">
                        @foreach ($activeCategory->children()->active()->ordered()->get()->each->setRelation('parent', $activeCategory) as $child)
                            <li><a href="{{ $child->url }}">{{ $child->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div class="gpb-visual" aria-hidden="true">
                    <span class="gpb-arch"><img src="{{ $activeCategory->image_url }}" alt="" width="700" height="900"></span>
                </div>
            </div>
        </div>
    </section>
@endif