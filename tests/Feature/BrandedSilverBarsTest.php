<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MetalRate;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\LiveRates;
use App\Services\ProductPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Silver Bars are the PSL, RGL and KBE collection: only the verified brand and weight combinations. */
class BrandedSilverBarsTest extends TestCase
{
    use RefreshDatabase;

    /** slug => [brand, size label, category slug, weight, unit] */
    protected const BARS = [
        'psl-1-tola-silver-bar' => ['PSL', '1 Tola', '1-tola', 1, 'tola'],
        'rgl-1-tola-silver-bar' => ['RGL', '1 Tola', '1-tola', 1, 'tola'],
        'kbe-1-tola-silver-bar' => ['KBE', '1 Tola', '1-tola', 1, 'tola'],
        'psl-5-tola-silver-bar' => ['PSL', '5 Tola', '5-tola', 5, 'tola'],
        'rgl-5-tola-silver-bar' => ['RGL', '5 Tola', '5-tola', 5, 'tola'],
        'psl-10-tola-silver-bar' => ['PSL', '10 Tola', '10-tola', 10, 'tola'],
        'rgl-10-tola-silver-bar' => ['RGL', '10 Tola', '10-tola', 10, 'tola'],
        'kbe-10-tola-silver-bar' => ['KBE', '10 Tola', '10-tola', 10, 'tola'],
        'psl-100-tola-silver-bar' => ['PSL', '100 Tola', '100-tola', 100, 'tola'],
        'kbe-100-tola-silver-bar' => ['KBE', '100 Tola', '100-tola', 100, 'tola'],
        'psl-1-kg-silver-bar' => ['PSL', '1 KG', '1-kg', 1, 'kg'],
        'rgl-1-kg-silver-bar' => ['RGL', '1 KG', '1-kg', 1, 'kg'],
        'kbe-1-kg-silver-bar' => ['KBE', '1 KG', '1-kg', 1, 'kg'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        $this->board(8000);
    }

    protected function board(float $silverTola): void
    {
        MetalRate::query()->delete();
        MetalRate::create(['key' => 'gold_1_tola', 'metal' => 'gold', 'label' => '1 Tola', 'unit' => 'tola', 'quantity' => 1, 'buy' => 400000, 'sell' => 396000, 'sort_order' => 0, 'is_active' => true]);
        MetalRate::create(['key' => 'silver_1_tola', 'metal' => 'silver', 'label' => '1 Tola', 'note' => 'Bar', 'unit' => 'tola', 'quantity' => 1, 'buy' => $silverTola, 'sell' => $silverTola - 100, 'sort_order' => 1, 'is_active' => true]);
        LiveRates::forget();
    }

    protected function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);
    }

    // ------------------------------------------------------------------
    // What is sold
    // ------------------------------------------------------------------

    public function test_exactly_the_thirteen_verified_brand_and_weight_bars_exist(): void
    {
        $this->assertSame(13, Product::whereNotNull('brand')->count());
        $this->assertEqualsCanonicalizing(['PSL', 'RGL', 'KBE'], Product::whereNotNull('brand')->distinct()->pluck('brand')->all());

        foreach (self::BARS as $slug => [$brand, $label, $categorySlug, $weight, $unit]) {
            $bar = Product::where('slug', $slug)->firstOrFail();
            $this->assertSame("{$brand} {$label} Silver Bar", $bar->name, $slug);
            $this->assertSame($brand, $bar->brand, $slug);
            $this->assertSame('Silver', $bar->metal, $slug);
            $this->assertSame('999.0', $bar->purity, $slug);
            $this->assertEquals($weight, (float) $bar->weight, $slug);
            $this->assertSame($unit, $bar->weight_unit, $slug);
            $this->assertSame($categorySlug, $bar->category->slug, $slug);
            $this->assertSame('silver-bars', $bar->category->parent->slug, $slug);
            $this->assertSame('live', $bar->pricing_method, $slug);
            $this->assertTrue($bar->is_active, $slug);
        }

        // One product per brand and weight: no duplicates.
        $this->assertSame(13, Product::whereNotNull('brand')->get()->map(fn ($p) => $p->brand.'|'.$p->weight.$p->weight_unit)->unique()->count());
    }

    public function test_unverified_combinations_are_not_listed(): void
    {
        // RGL's 1 oz is a coin, there is no RGL 100 tola, no KBE 5 tola and no PSL/RGL/KBE small gram bars, and no JB bar was verified.
        foreach (['rgl-100-tola-silver-bar', 'kbe-5-tola-silver-bar', 'rgl-1-ounce-silver-bar', 'jb-1-tola-silver-bar', 'psl-1-gram-silver-bar'] as $slug) {
            $this->assertNull(Product::where('slug', $slug)->first(), $slug);
        }
        $this->assertSame(0, Product::where('brand', 'JB')->count());
    }

    public function test_only_the_three_brands_are_active_in_silver_bars_and_older_listings_are_off_not_deleted(): void
    {
        $group = Category::where('slug', 'silver-bars')->whereNull('parent_id')->firstOrFail();
        $ids = $group->children()->pluck('id');

        $active = Product::whereIn('category_id', $ids)->where('is_active', true)->get();
        $this->assertCount(13, $active);
        $this->assertSame(0, $active->whereNull('brand')->count());

        // An older listing that is switched off stays in the database (nothing is deleted) but is never shown.
        $old = Product::create(['category_id' => $ids->first(), 'name' => 'Silver Bar 1 Tola with Assay Card', 'slug' => 'silver-bar-1-tola-with-assay-card', 'metal' => 'Silver', 'purity' => '999', 'weight' => 1, 'weight_unit' => 'tola', 'stock' => 4, 'is_active' => false, 'price' => 100]);
        $this->assertNotNull($old->fresh());
        $this->get('/silver-bars')->assertDontSee('with Assay Card');
        $this->get('/product/silver-bar-1-tola-with-assay-card')->assertNotFound();
        $this->assertSame(0, Product::whereIn('category_id', $ids)->whereNull('brand')->where('is_active', true)->count());
    }

    // ------------------------------------------------------------------
    // Pages
    // ------------------------------------------------------------------

    public function test_the_silver_bars_page_and_each_weight_section_list_the_right_bars(): void
    {
        $page = $this->get('/silver-bars')->assertOk();
        foreach (self::BARS as $slug => [$brand, $label]) {
            $page->assertSee("{$brand} {$label} Silver Bar");
        }

        // Each weight section lists exactly its own bars (names appear in cards; a bar is counted once per card link).
        foreach (['1-tola' => 3, '5-tola' => 2, '10-tola' => 3, '100-tola' => 2, '1-kg' => 3] as $section => $count) {
            $html = $this->get('/silver-bars/'.$section)->assertOk()->getContent();
            preg_match_all('#/product/((?:psl|rgl|kbe)-[0-9a-z-]+-silver-bar)#', $html, $m);
            $this->assertCount($count, array_unique($m[1]), $section);
        }
        $this->get('/silver-bars/1-tola')->assertSee('PSL 1 Tola Silver Bar')->assertSee('RGL 1 Tola Silver Bar')->assertSee('KBE 1 Tola Silver Bar')->assertDontSee('PSL 5 Tola Silver Bar');
        $this->get('/silver-bars/100-tola')->assertSee('PSL 100 Tola Silver Bar')->assertSee('KBE 100 Tola Silver Bar')->assertDontSee('RGL 100 Tola');

        // Sizes without a verified branded bar are hidden.
        foreach (['1-gram', '2-5-grams', '5-grams', '10-grams'] as $hidden) {
            $this->get('/silver-bars/'.$hidden)->assertNotFound();
        }
    }

    public function test_every_product_page_opens_with_its_brand_weight_and_own_image(): void
    {
        foreach (self::BARS as $slug => [$brand, $label]) {
            $bar = Product::where('slug', $slug)->firstOrFail();
            $this->get('/product/'.$slug)->assertOk()->assertSee("{$brand} {$label} Silver Bar")->assertSee('999.0')->assertSee($bar->image, false);

            $this->assertStringStartsWith('media/silver-bars/', $bar->image);
            $this->assertSame(str_replace(' ', '-', "{$brand}-{$label}-Silver-Bar").'.webp', basename($bar->image), $slug);
            $file = public_path($bar->image);
            $this->assertFileExists($file);
            $this->assertSame('image/webp', mime_content_type($file), $slug);
            $this->assertGreaterThan(8000, filesize($file), $slug);
            $size = getimagesize($file);
            $this->assertSame([1000, 1000], [$size[0], $size[1]], $slug);
        }
    }

    public function test_no_source_site_appears_in_product_data_images_or_pages(): void
    {
        $banned = ['millat', 'kber', 'goldsilverstudio', 'gold silver studio', 'islamabadbullion', 'islamabad bullion', 'almas', 'rglpk', 'pakistansilverlab', 'shopify'];

        foreach (Product::whereNotNull('brand')->get() as $bar) {
            $text = strtolower(implode(' ', [$bar->slug, $bar->sku, $bar->name, $bar->description, $bar->details, $bar->image, $bar->image_alt, $bar->brand]));
            foreach ($banned as $word) {
                $this->assertStringNotContainsString($word, $text, $bar->slug);
            }
            $page = strtolower($this->get('/product/'.$bar->slug)->getContent());
            foreach ($banned as $word) {
                $this->assertStringNotContainsString($word, $page, $bar->slug);
            }
        }
        foreach (glob(public_path('media/silver-bars/*')) as $file) {
            foreach ($banned as $word) {
                $this->assertStringNotContainsString($word, strtolower($file));
            }
        }
        $this->assertCount(13, glob(public_path('media/silver-bars/*.webp')));
    }

    // ------------------------------------------------------------------
    // Pricing
    // ------------------------------------------------------------------

    public function test_prices_follow_the_live_silver_rate_with_a_premium_for_each_weight(): void
    {
        // 2% for every silver bar, 3.5% for 1 tola bars and 5% for 10 tola bars.
        \App\Services\MetalPricing::save('silver_bars', ['default' => ['type' => 'percent', 'value' => 2], 'weights' => [
            \App\Services\MetalPricing::weightKey(ProductPricing::gramsPerUnit('tola')) => ['type' => 'percent', 'value' => 3.5],
            \App\Services\MetalPricing::weightKey(ProductPricing::gramsPerUnit('tola') * 10) => ['type' => 'percent', 'value' => 5],
        ]]);
        app(ProductPricing::class)->repriceAll();

        $gramsPerTola = ProductPricing::gramsPerUnit('tola');
        foreach (self::BARS as $slug => [$brand, $label, $category, $weight, $unit]) {
            $bar = Product::where('slug', $slug)->firstOrFail();
            $grams = $weight * ($unit === 'kg' ? 1000 : $gramsPerTola);
            $premium = match (true) { $unit === 'tola' && $weight == 1 => 3.5, $unit === 'tola' && $weight == 10 => 5, default => 2 };
            $this->assertEquals(round((8000 / $gramsPerTola) * $grams * (1 + $premium / 100)), (float) $bar->price, $slug);
        }

        // The rate moves: every bar moves with it, at its weight's premium.
        $this->board(9000);
        app(ProductPricing::class)->repriceAll();
        $this->assertEquals(round(9000 * 1.035), (float) Product::where('slug', 'psl-1-tola-silver-bar')->value('price'));
        $this->assertEquals(round(9000 * 10 * 1.05), (float) Product::where('slug', 'kbe-10-tola-silver-bar')->value('price'));
    }

    public function test_the_admin_sets_the_silver_bar_premiums_and_a_product_can_override_it(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/pricing?tab=silver-bars')->assertOk()->assertSee('Silver Bars')->assertSee('Premium for each weight');

        $this->post('/admin/pricing/silver-bars', [
            'default' => ['type' => 'percent', 'value' => '4'],
            'weights' => [['key' => \App\Services\MetalPricing::weightKey(ProductPricing::gramsPerUnit('tola')), 'mode' => 'custom', 'type' => 'fixed', 'value' => '250', 'unit' => 'piece']],
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertEquals(8250.0, (float) Product::where('slug', 'psl-1-tola-silver-bar')->value('price'));   // 8,000 + a fixed Rs. 250, once
        $this->assertEquals(8250.0, (float) Product::where('slug', 'kbe-1-tola-silver-bar')->value('price'));
        $this->assertEquals(round(8000 * 5 * 1.04), (float) Product::where('slug', 'rgl-5-tola-silver-bar')->value('price'));

        // One product can have its own premium.
        $bar = Product::where('slug', 'psl-1-tola-silver-bar')->firstOrFail();
        $bar->update(['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => 10]);
        $this->assertEquals(8800.0, (float) $bar->fresh()->price);
        $this->assertEquals(8250.0, (float) Product::where('slug', 'rgl-1-tola-silver-bar')->value('price')); // the others are unaffected

        // ...or none at all.
        $bar->update(['premium_mode' => 'none']);
        $this->assertEquals(8000.0, (float) $bar->fresh()->price);
    }
    public function test_packaging_follows_the_existing_bar_rule_and_gold_bars_are_untouched(): void
    {
        Product::where('slug', 'psl-1-tola-silver-bar')->update(['stock' => 5]);
        $customer = User::create(['name' => 'C', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $this->actingAs($customer);
        $this->post('/cart/add/psl-1-tola-silver-bar', ['qty' => 2]);

        $this->get('/cart')->assertOk()->assertSee('Packaging charge (2 bars × Rs. 3,500)');

        // Gold bars and gold pricing are not affected by the silver brand premiums.
        $this->assertSame(0, Product::where('brand', 'ARY')->count());
        $this->assertNull(Product::whereNotNull('brand')->where('metal', 'Gold')->first());
    }

    public function test_the_admin_can_edit_brand_stock_and_availability(): void
    {
        $this->actingAs($this->admin());
        $bar = Product::where('slug', 'rgl-5-tola-silver-bar')->firstOrFail();

        $this->get('/admin/products/'.$bar->slug.'/edit')->assertOk()->assertSee('name="brand"', false)->assertSee('name="premium_mode"', false);

        $this->put('/admin/products/'.$bar->slug, [
            'name' => $bar->name, 'category_id' => $bar->category_id, 'brand' => 'PSL', 'metal' => 'Silver', 'purity' => '999.0',
            'weight' => 5, 'weight_unit' => 'tola', 'pricing_method' => 'live', 'stock' => 7, 'is_active' => '1',
            'premium_mode' => 'global', 'description' => 'x', 'price' => 0,
        ])->assertSessionHasNoErrors();

        $bar = $bar->fresh();
        $this->assertSame('PSL', $bar->brand);
        $this->assertSame(7, $bar->stock);
    }

    public function test_stock_zero_bars_cannot_be_bought_until_stock_is_set(): void
    {
        $customer = User::create(['name' => 'C', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $this->actingAs($customer);
        $this->post('/cart/add/kbe-1-kg-silver-bar', ['qty' => 1])->assertSessionHas('error');

        Product::where('slug', 'kbe-1-kg-silver-bar')->update(['stock' => 3]);
        $this->post('/cart/add/kbe-1-kg-silver-bar', ['qty' => 1])->assertSessionMissing('error');
    }
}
