<section class="products hp" id="shop">
    <div class="container">
        <div class="hp-head reveal">
            <div>
                <div class="eyebrow">{{ setting('bestsellers_eyebrow', 'Top selling') }}</div>
                <h2 class="display">{{ setting('bestsellers_title', 'Best-selling products') }}</h2>
                <p>These products have sold out recently. They are our top sellers.</p>
            </div>
            <a href="{{ route('shop.category', ['parent' => 'gold-jewellery']) }}" class="link-more">View all products</a>
        </div>
        <div class="hp-grid hp-grid-3">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </div>
</section>
