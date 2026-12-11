<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\SampleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RestoresOriginalSilverBars;
use Tests\TestCase;

class SampleCatalogTest extends TestCase
{
    use RefreshDatabase;
    use RestoresOriginalSilverBars;

    protected function setUp(): void
    {
        parent::setUp();
        $this->restoreOriginalSilverBars();
        Setting::flushCache();
        Product::where('slug', 'like', 'ary-gold-bar-%')->orWhere('slug', 'gold-bar-1-kg')->delete(); // the real ARY bars are tested in AryGoldBarsTest
        $this->seed(SampleCatalogSeeder::class);
    }

    public function test_every_category_has_four_or_five_products_with_full_details(): void
    {
        // The sample catalogue covers the original four menu groups; Gold-Plated Jewellery is filled in by the admin.
        $subCategories = Category::whereNotNull('parent_id')->whereHas('parent', fn ($q) => $q->where('slug', '!=', 'gold-plated-jewellery'))->whereNotIn('slug', ['50-grams', '1-ounce', 'half-tola', '2-tola', '5-tola'])->withCount('products')->get();
        $this->assertCount(34, $subCategories); // 10 + 10 jewellery types (incl. nose pins, anklets), 7 + 7 bar sizes (the five ARY-only gold sizes are filled by the real ARY bars)

        foreach ($subCategories as $category) {
            $this->assertGreaterThanOrEqual(4, $category->products_count, $category->full_name);
            $this->assertLessThanOrEqual(5, $category->products_count, $category->full_name);
        }

        foreach (Product::all() as $product) {
            $this->assertContains($product->metal, ['Gold', 'Silver'], $product->name);
            $this->assertNotEmpty($product->purity, $product->name);
            $this->assertGreaterThan(0, (float) $product->weight, $product->name);
            $this->assertNotEmpty($product->description, $product->name);
            $this->assertStringStartsWith('https://images.unsplash.com/', $product->image, $product->name);
            $this->assertGreaterThan(0, $product->price, $product->name);
            $this->assertNotNull($product->category->parent_id, $product->name);
        }
    }

    public function test_metal_matches_the_category_group(): void
    {
        foreach (Product::with('category.parent')->get() as $product) {
            $expected = str_starts_with($product->category->parent->slug, 'gold') ? 'Gold' : 'Silver';
            $this->assertSame($expected, $product->metal, $product->name);
        }

        $this->assertSame(0, Product::where('metal', 'Silver')->where('purity', '!=', '925')->whereHas('category.parent', fn ($q) => $q->where('slug', 'silver-jewellery'))->count());
        $this->assertSame(0, Product::whereHas('category.parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->whereNotIn('purity', ['22K', '21K', '18K'])->count());
    }

    public function test_every_category_page_lists_its_products(): void
    {
        foreach (Category::whereNotNull('parent_id')->whereHas('parent', fn ($q) => $q->where('slug', '!=', 'gold-plated-jewellery'))->whereNotIn('slug', ['50-grams', '1-ounce', 'half-tola', '2-tola', '5-tola'])->with('parent')->get() as $category) {
            $first = $category->products()->orderBy('id')->firstOrFail();
            $this->get($category->url)->assertOk()->assertSee($first->name);
        }

        foreach (Category::whereNull('parent_id')->get() as $group) {
            $this->get($group->url)->assertOk();
        }
    }

    public function test_ary_bars_exist_for_every_size_and_are_labelled_as_samples(): void
    {
        foreach (['gold-bars' => 'Gold', 'silver-bars' => 'Silver'] as $group => $metal) {
            foreach (Category::where('slug', $group)->firstOrFail()->children->whereNotIn('slug', ['50-grams', '1-ounce', 'half-tola', '2-tola', '5-tola']) as $size) {
                $ary = $size->products()->where('name', "ARY {$metal} Bar {$size->name}")->firstOrFail();
                $this->assertSame('Sample', $ary->tag);
                $this->assertMatchesRegularExpression('/(placeholder|not official)/i', $ary->description.$ary->details);
                $this->assertStringContainsString('not an official ARY product image', $ary->description);
            }
        }

        $this->assertSame(14, Product::where('name', 'like', 'ARY %')->count());
        // Bars carry their size in the unit it is sold in; grams follow from the unit.
        $tola = Product::where('name', 'ARY Gold Bar 1 Tola')->firstOrFail();
        $this->assertSame('tola', $tola->weight_unit);
        $this->assertEqualsWithDelta(1, (float) $tola->weight, 0.0001);
        $this->assertEqualsWithDelta(11.6638, $tola->weight_grams, 0.0001);
        $this->assertEqualsWithDelta(116.638, Product::where('name', 'ARY Gold Bar 10 Tola')->firstOrFail()->weight_grams, 0.001);
        $this->assertEqualsWithDelta(1000, Product::where('name', 'ARY Gold Bar 1 KG')->firstOrFail()->weight_grams, 0.001);
    }

    public function test_product_page_shows_metal_purity_and_weight(): void
    {
        $this->get(route('product.show', Product::where('name', 'ARY Gold Bar 1 Tola')->firstOrFail()))
            ->assertOk()
            ->assertSee('Gold Bars › 1 Tola')
            ->assertSee('24K (999.9)')
            ->assertSee('1 tola');

        $this->get(route('product.show', Product::where('name', 'like', '925 Sterling Silver%')->firstOrFail()))
            ->assertOk()->assertSee('Silver')->assertSee('925');
    }

    public function test_prices_are_shown_in_pkr(): void
    {
        $ring = Product::where('name', '22K Gold Classic Band Ring')->firstOrFail();
        $this->assertSame('Rs. '.number_format($ring->current_price), price_format($ring->current_price));
        $this->assertSame('Rs. 1,500', price_format(1500));
        $this->assertSame('Rs. 1,500.50', price_format(1500.5));

        $card = $this->get('/gold-jewellery/rings')->assertOk()->assertSee(price_format($ring->current_price))->getContent();
        $page = $this->get(route('product.show', $ring))->assertOk()->assertSee('data-symbol="Rs."', false)->getContent();
        foreach ([$card, $page, $this->get('/')->getContent(), $this->get('/silver-bars/1-kg')->getContent()] as $html) {
            $this->assertDoesNotMatchRegularExpression('/\$\s?\d/', $html);
        }

        // Sample PKR prices are in a believable range: gold ~Rs. 100k+, silver jewellery ~Rs. 1k-30k.
        $this->assertGreaterThan(50000, (float) Product::where('name', '22K Gold Classic Band Ring')->value('price'));
        $this->assertLessThan(30000, (float) Product::where('name', 'like', '925 Sterling Silver Classic Band%')->value('price'));
        $this->assertGreaterThan(30000, (float) Product::where('name', 'ARY Gold Bar 1 Gram')->value('price'));
    }

    public function test_symbol_setting_still_controls_the_currency(): void
    {
        Setting::set('currency_symbol', '$');
        $this->assertSame('$1,500', price_format(1500));

        Setting::set('currency_symbol', 'Rs.');
        $this->assertSame('Rs. 1,500', price_format(1500));
    }

    public function test_old_demo_products_are_removed_and_new_ones_kept(): void
    {
        $names = ['Aurelia Band Duo', 'Solene Solitaire', 'Ivy Gemstone Set', 'Muse Twin Rings', 'Elara Sculpt Pair',
            'Vermeil Heritage Set', 'Signet of Hours', 'Cascade Pendant', 'Petite Orbit Studs', 'Linea Chain Cuff',
            'Gilded Hour Choker', 'Atelier Pearl Drops', 'Meridian Bangle', 'Lumen Stacking Ring', 'Sable Rope Chain',
            'Crescent Ear Cuffs', 'Odessa Tennis Bracelet', 'Nova Trio Band', 'Voile Lariat', 'Ember Huggie Hoops'];
        $rings = Category::where('slug', 'rings')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->firstOrFail();
        foreach ($names as $name) {
            Product::create(['category_id' => $rings->id, 'name' => $name, 'slug' => str($name)->slug(), 'price' => 100, 'stock' => 1, 'is_active' => true]);
        }
        $own = Product::create(['category_id' => $rings->id, 'name' => 'Our Own Ring', 'slug' => 'our-own-ring', 'price' => 100, 'stock' => 1, 'is_active' => true]);
        $before = Product::count();

        (include database_path('migrations/2026_12_05_000002_remove_old_demo_products.php'))->up();

        $this->assertSame($before - 20, Product::count());
        foreach ($names as $name) {
            $this->assertDatabaseMissing('products', ['name' => $name]);
        }
        $this->assertDatabaseHas('products', ['id' => $own->id]);
        $this->assertSame(0, Product::whereNotNull('sku')->where('sku', 'like', 'ELX-%')->count());
        $this->get('/gold-jewellery/rings')->assertOk()->assertDontSee('Aurelia Band Duo')->assertSee('Our Own Ring');
    }

    public function test_pkr_migration_only_changes_untouched_demo_settings(): void
    {
        Setting::set('currency_symbol', '$');
        Setting::set('shipping_fee', '15');
        Setting::set('free_shipping_min', '999'); // set by the admin: must stay
        \App\Models\Coupon::create(['code' => 'GILDED50', 'type' => 'fixed', 'value' => 50, 'min_order' => 500, 'is_active' => true]);

        (include database_path('migrations/2026_12_05_000001_switch_store_to_pkr.php'))->up();
        Setting::flushCache();

        $this->assertSame('Rs.', setting('currency_symbol'));
        $this->assertSame('500', setting('shipping_fee'));
        $this->assertSame('999', setting('free_shipping_min'));
        $this->assertDatabaseHas('coupons', ['code' => 'GILDED50', 'value' => 5000, 'min_order' => 50000]);
    }

    public function test_mangalsutra_stays_removed(): void
    {
        $this->assertDatabaseMissing('categories', ['slug' => 'mangalsutra']);
        $this->get('/gold-jewellery/mangalsutra')->assertNotFound();
        $this->get('/silver-jewellery/mangalsutra')->assertNotFound();

        $html = $this->get('/gold-jewellery')->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/mangalsutra/i', $html);
        $this->assertStringNotContainsString('?category=', $html);
    }

    public function test_admin_product_form_saves_metal_purity_and_weight(): void
    {
        $admin = \App\Models\User::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);
        $category = Category::where('slug', '1-tola')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-bars'))->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin/products/create')->assertOk()->assertSee('name="metal"', false)->assertSee('name="purity"', false)->assertSee('name="weight"', false);

        $this->post('/admin/products', [
            'name' => 'Test Gold Bar', 'category_id' => $category->id, 'price' => 450000, 'stock' => 3, 'is_active' => 1,
            'metal' => 'Gold', 'purity' => '24K (999.9)', 'weight' => '11.664',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $product = Product::where('name', 'Test Gold Bar')->firstOrFail();
        $this->assertSame('Gold', $product->metal);
        $this->assertSame('24K (999.9)', $product->purity);
        $this->assertEqualsWithDelta(11.664, (float) $product->weight, 0.0001);

        $this->get("/admin/products/{$product->slug}/edit")->assertOk()->assertSee('24K (999.9)')->assertSee('11.664');
        $this->get('/admin/products?q=Test+Gold+Bar')->assertOk()->assertSee('Rs. 450,000')->assertSee('Gold Bars › 1 Tola');

        // The category filter uses the category id, so "Rings" under Gold and Silver stay separate.
        $goldRings = Category::where('slug', 'rings')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->firstOrFail();
        $this->get('/admin/products?category_id='.$goldRings->id)->assertOk()
            ->assertSee('22K Gold Classic Band Ring')->assertDontSee('925 Sterling Silver Classic Band Ring');
        $this->get(route('product.show', $product))->assertOk()->assertSee('Gold Bars › 1 Tola')->assertSee('24K (999.9)')->assertSee('11.664 g')->assertSee('Rs. 450,000');

        $this->put("/admin/products/{$product->slug}", [
            'name' => 'Test Gold Bar', 'category_id' => $category->id, 'price' => 450000, 'stock' => 3, 'is_active' => 1,
            'metal' => 'Silver', 'purity' => '999', 'weight' => '',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Silver', $product->fresh()->metal);
        $this->assertNull($product->fresh()->weight);

        $this->post('/admin/products', ['name' => 'Bad', 'price' => 1, 'stock' => 1, 'metal' => 'Copper'])->assertSessionHasErrors('metal');
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $count = Product::count();
        $this->seed(SampleCatalogSeeder::class);

        $this->assertSame($count, Product::count());
    }
}
