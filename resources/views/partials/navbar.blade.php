<header class="nav-wrap">
    <div class="container">
        <nav class="nav">
            <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Open menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <a href="{{ route('home') }}" class="brand" aria-label="{{ setting('store_name', 'Lax Jewellers') }} — home">
                @include('partials.brand')
            </a>
            <ul class="nav-links">
                <li><a href="{{ route('home') }}" @class(['active' => request()->routeIs('home')])>Home</a></li>
                @foreach ($navTree as $group)
                    @php $navLabel = preg_replace('/\s+jewell?ery$/i', '', $group->name); @endphp
                    {{-- The name is a link to the collection page; the chevron beside it opens and closes the submenu. --}}
                    <li class="nav-dropdown nav-split" data-dropdown>
                        <a href="{{ $group->url }}" @class(['nav-group-link', 'active' => request()->route('parent') === $group->slug])>{{ $navLabel }}</a>
                        <button type="button" class="nav-drop-btn nav-drop-caret" aria-expanded="false" aria-controls="menu-{{ $group->slug }}" aria-label="Show {{ $group->name }} categories">
                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div class="nav-menu nav-menu-text" id="menu-{{ $group->slug }}">
                            @foreach ($group->children as $child)
                                <a href="{{ $child->url }}" @class(['on' => request()->route('parent') === $group->slug && request()->route('child') === $child->slug])>{{ $child->name }}</a>
                            @endforeach
                            <a href="{{ $group->url }}" class="nm-all">All {{ Str::lower($group->name) }}</a>
                            @if ($group->slug === 'gold-jewellery')<a href="{{ route('rate.gold') }}">Gold rate today</a>@elseif ($group->slug === 'silver-jewellery')<a href="{{ route('rate.silver') }}">Silver rate today</a>@endif
                        </div>
                    </li>
                @endforeach
                {{-- Live rates stays a normal link; the chevron beside it opens the three rate pages. --}}
                <li class="nav-dropdown nav-split" data-dropdown>
                    <a href="{{ route('rates.index') }}" @class(['nav-rates', 'active' => request()->routeIs('rates.*', 'rate.*')])><span class="nav-live" aria-hidden="true"></span>Live rates</a>
                    <button type="button" class="nav-drop-btn nav-drop-caret" aria-expanded="false" aria-controls="menu-rates" aria-label="Gold, silver and diamond rates">
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="nav-menu nav-menu-text" id="menu-rates">
                        <a href="{{ route('rate.gold') }}" @class(['on' => request()->routeIs('rate.gold')])>Gold Rate</a>
                        <a href="{{ route('rate.silver') }}" @class(['on' => request()->routeIs('rate.silver')])>Silver Rate</a>
                        <a href="{{ route('rate.diamond') }}" @class(['on' => request()->routeIs('rate.diamond')])>Diamond Rate</a>
                    </div>
                </li>
                <li><a href="{{ route('page.offers') }}" @class(['active' => request()->routeIs('page.offers')])>Offers</a></li>
                <li><a href="{{ route('page.about') }}" @class(['active' => request()->routeIs('page.about')])>Our Story</a></li>
                <li><a href="{{ route('page.contact') }}" @class(['active' => request()->routeIs('page.contact')])>Contact</a></li>
            </ul>

            <div class="nav-actions">
                <button class="icon-btn" id="searchToggle" aria-label="Search">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </button>
                @auth
                    <a class="icon-btn account-icon" href="{{ route('account.wishlist') }}" aria-label="Wishlist">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 20s-7-4.5-9-9c-1.2-2.8.6-6 3.7-6C8.8 5 10.5 6.4 12 8c1.5-1.6 3.2-3 5.3-3 3.1 0 4.9 3.2 3.7 6-2 4.5-9 9-9 9Z"/></svg>
                    </a>
                    <a class="icon-btn account-icon" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.dashboard') }}" aria-label="Account">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.6-3.4 4.6-5 8-5s6.4 1.6 8 5"/></svg>
                    </a>
                @else
                    <a class="icon-btn account-icon" href="{{ route('login') }}" aria-label="Sign in">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.6-3.4 4.6-5 8-5s6.4 1.6 8 5"/></svg>
                    </a>
                @endauth
                <a class="icon-btn" href="{{ route('cart.index') }}" aria-label="Cart">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8a3 3 0 0 1 6 0"/></svg>
                    <span class="cart-count" id="cartCount">{{ cart_count() }}</span>
                </a>
                {{-- Add to cart / wishlist answers appear here, under the cart icon, when the button was not on a product page. --}}
                @include('partials.notice', ['zone' => 'bubble', 'class' => 'notice-bubble'])
            </div>
        </nav>
    </div>
    <div class="search-bar" id="searchBar">
        <form class="container search-form" action="{{ route('search.index') }}" method="GET" autocomplete="off">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="q" id="searchInput" value="{{ request('q') }}" placeholder="Search rings, necklaces, earrings…" aria-label="Search products"
                   data-suggest-url="{{ route('search.suggest') }}">
            <button type="submit" class="search-go">Search</button>
            <div class="search-suggest" id="searchSuggest" role="listbox" aria-label="Suggestions"></div>
        </form>
    </div>
    <div class="mobile-menu" id="mobileMenu">
        <a href="{{ route('home') }}">Home</a>
        @foreach ($navTree as $group)
            @php $navLabel = preg_replace('/\s+jewell?ery$/i', '', $group->name); @endphp
            <div class="mobile-cats mobile-split" data-mobile-split @if(request()->route('parent') === $group->slug) data-open @endif>
                <div class="ms-row">
                    <a href="{{ $group->url }}">{{ $navLabel }}</a>
                    <button type="button" class="ms-toggle" aria-expanded="false" aria-controls="mobile-{{ $group->slug }}" aria-label="Show {{ $group->name }} categories"></button>
                </div>
                <div class="ms-sub" id="mobile-{{ $group->slug }}" hidden>
                    @foreach ($group->children as $child)
                        <a href="{{ $child->url }}">{{ $child->name }}</a>
                    @endforeach
                    <a href="{{ $group->url }}">All {{ Str::lower($group->name) }}</a>
                    @if ($group->slug === 'gold-jewellery')<a href="{{ route('rate.gold') }}">Gold rate today</a>@elseif ($group->slug === 'silver-jewellery')<a href="{{ route('rate.silver') }}">Silver rate today</a>@endif
                </div>
            </div>
        @endforeach
        <div class="mobile-cats mobile-split" data-mobile-split @if(request()->routeIs('rate.*')) data-open @endif>
            <div class="ms-row">
                <a href="{{ route('rates.index') }}">Live gold &amp; silver rates</a>
                <button type="button" class="ms-toggle" aria-expanded="false" aria-controls="mobileRates" aria-label="Show gold, silver and diamond rate pages"></button>
            </div>
            <div class="ms-sub" id="mobileRates" hidden>
                <a href="{{ route('rate.gold') }}">Gold Rate</a>
                <a href="{{ route('rate.silver') }}">Silver Rate</a>
                <a href="{{ route('rate.diamond') }}">Diamond Rate</a>
            </div>
        </div>
        <a href="{{ route('page.offers') }}">Offers</a>
        <a href="{{ route('blog.index') }}">Gold Information</a>
        <a href="{{ route('news.index') }}">News</a>
        <a href="{{ route('page.about') }}">Our Story</a>
        <a href="{{ route('page.contact') }}">Contact</a>
        @auth
            <a href="{{ route('account.dashboard') }}">My Account</a>
            <a href="{{ route('account.wishlist') }}">Wishlist</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}">Admin Panel</a>
            @endif
        @else
            <a href="{{ route('login') }}">Sign in</a>
            <a href="{{ route('register') }}">Create account</a>
        @endauth
    </div>
</header>
