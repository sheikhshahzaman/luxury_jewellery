{{-- Phone/tablet shopping bar: quick category chips, a Categories drawer and a Filter & Sort drawer.
     Hidden on desktop, where the sidebar is used. Uses the same menu tree, URLs and query parameters as the sidebar. --}}
@php
    $jewelleryGroup = $menu->firstWhere('id', $activeGroupId);
    // Quick chips: the two jewellery metals, the bars, then the types of the metal being browsed (popular ones first).
    $chipGroup = $jewelleryGroup && in_array($jewelleryGroup->slug, ['gold-jewellery', 'silver-jewellery', 'gold-plated-jewellery', 'gold-bars', 'silver-bars'], true)
        ? $jewelleryGroup : $menu->firstWhere('slug', 'gold-jewellery');
    $popular = ['rings', 'necklaces', 'earrings', 'bracelets', 'bangles'];
    $kids = $chipGroup ? $chipGroup->children->sortBy(fn ($c) => ($i = array_search($c->slug, $popular, true)) === false ? 100 + $c->sort_order : $i)->values() : collect();
    $short = fn ($g) => preg_replace('/\s+jewell?ery$/i', '', $g->name);
    $filterCount = collect(['min', 'max', 'sort'])->filter(fn ($k) => request()->filled($k))->count();
    $sorts = ['' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name A–Z', 'rating' => 'Top rated'];
@endphp
<div class="m-shop" data-m-shop>
    <nav class="m-chips" aria-label="Popular categories">
        @foreach ($menu->whereIn('slug', ['gold-jewellery', 'silver-jewellery', 'gold-plated-jewellery']) as $g)
            <a href="{{ $g->url }}" @class(['on' => $activeCategory?->id == $g->id])>{{ $short($g) }}</a>
        @endforeach
        @foreach ($menu->whereIn('slug', ['gold-bars', 'silver-bars']) as $g)
            <a href="{{ $g->url }}" @class(['on' => $activeCategory?->id == $g->id])>{{ $g->name }}</a>
        @endforeach
        @foreach ($kids as $child)
            <a href="{{ $child->url }}" @class(['on' => $activeCategory?->id == $child->id, 'sub' => true])>{{ $child->name }}</a>
        @endforeach
    </nav>

    <div class="m-bar" data-m-bar>
        <button type="button" class="m-btn" data-m-open="cats" aria-haspopup="dialog">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 6h16M4 12h10M4 18h6"/></svg>
            Categories
        </button>
        <button type="button" class="m-btn" data-m-open="filters" aria-haspopup="dialog">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>
            Filter &amp; Sort
            @if ($filterCount)<span class="m-count">{{ $filterCount }}</span>@endif
        </button>
    </div>

    {{-- Categories drawer: every group expands to its sub-categories (one open at a time). --}}
    <div class="m-drawer" id="m-cats" data-m-drawer="cats" role="dialog" aria-modal="true" aria-labelledby="m-cats-title" hidden>
        <div class="m-sheet">
            <header class="m-sheet-head"><h2 id="m-cats-title">Browse categories</h2><button type="button" class="m-close" data-m-close aria-label="Close">×</button></header>
            <div class="m-sheet-body">
                <div class="cat-accordion">
                    @foreach ($menu as $group)
                        <details class="cat-group" name="m-cat-group" @if($activeGroupId == $group->id) open @endif>
                            <summary>{{ $group->name }}</summary>
                            <div class="filter-list">
                                <a href="{{ $group->url }}" @class(['on' => $activeCategory?->id == $group->id])>All {{ Str::lower($group->name) }} <span>{{ $group->count }}</span></a>
                                @foreach ($group->children as $child)
                                    <a href="{{ $child->url }}" @class(['on' => $activeCategory?->id == $child->id])>{{ $child->name }} <span>{{ $child->count }}</span></a>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Filter & Sort drawer: one GET form to the same page, with the same min / max / sort parameters as the sidebar. --}}
    <div class="m-drawer" id="m-filters" data-m-drawer="filters" role="dialog" aria-modal="true" aria-labelledby="m-filters-title" hidden>
        <form class="m-sheet" method="GET" action="{{ $formAction }}">
            @foreach (request()->except(['min', 'max', 'sort', 'page']) as $key => $value)
                @unless (is_array($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endunless
            @endforeach
            <header class="m-sheet-head"><h2 id="m-filters-title">Filter &amp; sort</h2><button type="button" class="m-close" data-m-close aria-label="Close">×</button></header>
            <div class="m-sheet-body">
                <section class="m-sec">
                    <h3>Category</h3>
                    <div class="m-current">
                        <span>{{ $activeCategory?->full_name ?? 'All pieces' }}</span>
                        <button type="button" data-m-switch="cats">Change</button>
                    </div>
                </section>
                <section class="m-sec">
                    <h3>Price range (Rs.)</h3>
                    <div class="price-inputs">
                        <input type="number" name="min" min="0" inputmode="numeric" placeholder="Min" value="{{ request('min') }}" aria-label="Minimum price">
                        <span>—</span>
                        <input type="number" name="max" min="0" inputmode="numeric" placeholder="Max" value="{{ request('max') }}" aria-label="Maximum price">
                    </div>
                </section>
                <section class="m-sec">
                    <h3>Sort by</h3>
                    <div class="m-sorts">
                        @foreach ($sorts as $value => $label)
                            <label><input type="radio" name="sort" value="{{ $value }}" @checked((string) request('sort', '') === (string) $value)><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </section>
            </div>
            <footer class="m-sheet-foot">
                <a href="{{ $formAction }}{{ ($keep = request()->only(['q'])) ? '?'.http_build_query($keep) : '' }}" class="btn btn-ghost">Clear Filters</a>
                <button type="submit" class="btn btn-solid">Apply Filters</button>
            </footer>
        </form>
    </div>
</div>