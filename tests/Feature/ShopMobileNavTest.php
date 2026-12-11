<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopMobileNavTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    protected function ring(string $name, int $price, string $group = 'gold-jewellery'): Product
    {
        $parent = Category::where('slug', $group)->firstOrFail();
        $rings = Category::where('parent_id', $parent->id)->where('slug', 'rings')->firstOrFail();

        return Product::create(['category_id' => $rings->id, 'name' => $name, 'slug' => str($name)->slug(), 'price' => $price, 'stock' => 5, 'is_active' => true]);
    }

    public function test_phone_bar_has_quick_chips_a_categories_drawer_and_a_filter_sort_drawer(): void
    {
        $html = $this->get('/gold-jewellery/rings')->assertOk()->getContent();

        $this->assertStringContainsString('data-m-shop', $html);
        $this->assertStringContainsString('css/shop-mobile.css', $html);
        $this->assertStringContainsString('js/shop-mobile.js', $html);

        // Quick row: metals and bars first, then this metal's types with the popular ones leading; the current one is marked.
        preg_match('/<nav class="m-chips".*?<\/nav>/s', $html, $nav);
        preg_match_all('/<a href="([^"]+)" class="([^"]*)">([^<]+)<\/a>/', $nav[0], $chips, PREG_SET_ORDER);
        $labels = array_column($chips, 3);
        $this->assertSame(['Gold', 'Silver', 'Gold-Plated', 'Gold Bars', 'Silver Bars', 'Rings', 'Necklaces', 'Earrings', 'Bracelets', 'Bangles'], array_slice($labels, 0, 10));
        $this->assertContains('Chains', $labels); // the rest of the categories follow, scrollable
        $rings = collect($chips)->firstWhere(3, 'Rings');
        $this->assertStringContainsString('on', $rings[2]);
        $this->assertSame(url('/gold-jewellery/rings'), $rings[1]);

        // Categories drawer: every group, expandable, with the sub-categories from the database.
        preg_match('/id="m-cats".*?<\/form>|id="m-cats".*?id="m-filters"/s', $html, $cats);
        $this->assertSame(5, substr_count($cats[0], '<details class="cat-group" name="m-cat-group"'));
        foreach (['Gold Jewellery', 'Silver Jewellery', 'Gold-Plated Jewellery', 'Gold Bars', 'Silver Bars', 'Anklets', 'Nose Pins', '1 Tola'] as $name) {
            $this->assertStringContainsString($name, $cats[0], $name);
        }
        $this->assertStringContainsString('href="'.url('/silver-jewellery/chains').'"', $cats[0]);

        // Filter & Sort drawer: price range, sorting, Apply and Clear. (There is no metal / purity filter on the shop.)
        preg_match('/id="m-filters".*?<\/form>/s', $html, $f);
        foreach (['name="min"', 'name="max"', 'Apply Filters', 'Clear Filters', 'Price: low to high', 'Price: high to low', 'Name A–Z'] as $needle) {
            $this->assertStringContainsString($needle, $f[0], $needle);
        }
        $this->assertSame(4, substr_count($f[0], 'name="sort"')); // newest, price low-high, price high-low, name
        $this->assertStringContainsString('action="'.url('/gold-jewellery/rings').'"', $f[0]);
    }

    public function test_drawer_keeps_current_filters_and_the_sidebar_and_sorting_still_work(): void
    {
        $this->ring('Cheap Ring', 1000);
        $this->ring('Mid Ring', 5000);
        $this->ring('Grand Ring', 9000);

        $html = $this->get('/gold-jewellery/rings?min=2000&max=8000&sort=price_desc')->assertOk()->getContent();
        $this->assertStringContainsString('Mid Ring', $html);
        $this->assertStringNotContainsString('Cheap Ring', $html);
        $this->assertStringNotContainsString('Grand Ring', $html);
        $this->assertStringContainsString('<span class="m-count">3</span>', $html); // min, max and sort are set

        preg_match('/id="m-filters".*?<\/form>/s', $html, $f);
        $this->assertStringContainsString('value="2000"', $f[0]);
        $this->assertStringContainsString('value="8000"', $f[0]);
        $this->assertMatchesRegularExpression('/name="sort" value="price_desc" checked/', $f[0]);

        // Sorting still orders the grid.
        $sorted = $this->get('/gold-jewellery/rings?sort=price_asc')->assertOk()->getContent();
        $this->assertLessThan(strpos($sorted, 'Mid Ring'), strpos($sorted, 'Cheap Ring'));
        $this->assertLessThan(strpos($sorted, 'Grand Ring'), strpos($sorted, 'Mid Ring'));

        // The desktop sidebar is still there, with its own category list and price form.
        $this->assertStringContainsString('<aside class="filters">', $html);
        $this->assertStringContainsString('name="cat-group"', $html);
    }

    public function test_search_keeps_the_query_and_clear_filters_resets_only_the_filters(): void
    {
        $this->ring('Searchable Ring', 3000);

        $html = $this->get('/search?q=Searchable&min=100&sort=name')->assertOk()->getContent();
        preg_match('/id="m-filters".*?<\/form>/s', $html, $f);
        $this->assertStringContainsString('<input type="hidden" name="q" value="Searchable">', $f[0]);
        $this->assertStringContainsString('action="'.route('search.index').'"', $f[0]);
        $this->assertStringContainsString('href="'.route('search.index').'?q=Searchable" class="btn btn-ghost">Clear Filters', $f[0]);
        $this->assertStringContainsString('Searchable Ring', $html);
    }
}
