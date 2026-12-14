<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MetalRate;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\LiveRates;
use App\Services\ProductPricing;
use Database\Seeders\SampleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RestoresOriginalSilverBars;
use Tests\TestCase;

class ProductPricingTest extends TestCase
{
    use RefreshDatabase;
    use RestoresOriginalSilverBars;

    protected const TOLA = 11.6638; // config('rates.grams_per_tola')

    protected function setUp(): void
    {
        parent::setUp();
        $this->restoreOriginalSilverBars();
        Setting::flushCache();
        Product::where('slug', 'like', 'ary-gold-bar-%')->orWhere('slug', 'gold-bar-1-kg')->delete(); // the real ARY bars are tested in AryGoldBarsTest
    }

    /** Put prices on the rates board (the "buy" column is the customer's price). */
    protected function setRates(float $goldTola = 400000, float $silverTola = 8000): void
    {
        MetalRate::query()->delete();
        MetalRate::create(['key' => 'gold_1_tola', 'metal' => 'gold', 'label' => '1 Tola', 'unit' => 'tola', 'quantity' => 1, 'buy' => $goldTola, 'sell' => $goldTola - 4000, 'sort_order' => 0, 'is_active' => true]);
        MetalRate::create(['key' => 'silver_1_tola', 'metal' => 'silver', 'label' => '1 Tola', 'note' => 'Bar', 'unit' => 'tola', 'quantity' => 1, 'buy' => $silverTola, 'sell' => $silverTola - 100, 'sort_order' => 1, 'is_active' => true]);
        LiveRates::forget();
    }

    protected function live(array $attributes = []): Product
    {
        static $n = 0;
        $n++;

        return Product::create($attributes + [
            'name' => "Live Piece {$n}", 'slug' => "live-piece-{$n}", 'stock' => 5, 'is_active' => true,
            'metal' => 'Gold', 'purity' => '24K', 'weight' => 1, 'weight_unit' => 'tola',
            'pricing_method' => 'live', 'making_percent' => 0, 'wastage_percent' => 0, 'premium_percent' => 0,
        ]);
    }

    protected function admin(): User
    {
        return User::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);
    }

    // ------------------------------------------------------------------
    // The calculation
    // ------------------------------------------------------------------

    public function test_gold_live_rate_with_twenty_percent_making_and_wastage(): void
    {
        $this->setRates(goldTola: 400000);

        // 1 tola of 24K gold at Rs. 400,000 + 20% (making + wastage) = Rs. 480,000
        $product = $this->live(['making_percent' => 12, 'wastage_percent' => 8]);
        $this->assertEquals(480000, $product->price);

        $breakdown = app(ProductPricing::class)->breakdown($product);
        $this->assertEqualsWithDelta(400000, $breakdown['base'], 0.01);
        $this->assertEqualsWithDelta(80000, $breakdown['extra'], 0.01);
        $this->assertEqualsWithDelta(48000, $breakdown['making'], 0.01);
        $this->assertEqualsWithDelta(32000, $breakdown['wastage'], 0.01);
        $this->assertSame(480000.0, $breakdown['final']);
    }

    public function test_zero_percent_leaves_the_base_metal_price(): void
    {
        $this->setRates(goldTola: 400000);

        $this->assertEquals(400000, $this->live()->price); // 0 making, 0 wastage, 0 premium
        $this->assertEquals(480000, $this->live(['making_percent' => 20])->price);
    }

    public function test_making_wastage_and_premium_are_separate_and_add_together(): void
    {
        $this->setRates(goldTola: 400000);

        $this->assertEquals(432000, $this->live(['making_percent' => 8])->price);
        $this->assertEquals(416000, $this->live(['wastage_percent' => 4])->price);
        $this->assertEquals(408000, $this->live(['premium_mode' => 'custom', 'premium_value' => 2])->price);
        $this->assertEquals(456000, $this->live(['making_percent' => 8, 'wastage_percent' => 4, 'premium_mode' => 'custom', 'premium_value' => 2])->price); // 14% in total
    }

    public function test_silver_live_rate(): void
    {
        $this->setRates(silverTola: 8000);

        // 1 tola of pure (999) silver = the board price; 20% making = +1,600
        $bar = $this->live(['metal' => 'Silver', 'purity' => '999', 'making_percent' => 20]);
        $this->assertEquals(9600, $bar->price);

        // 925 sterling: 10 g × (8000 ÷ 11.6638) × 0.925, plus 40% making and 20% wastage
        $ring = $this->live(['metal' => 'Silver', 'purity' => '925', 'weight' => 10, 'weight_unit' => 'gram', 'making_percent' => 40, 'wastage_percent' => 20]);
        $this->assertEquals(round(8000 / self::TOLA * 10 * 0.925 * 1.6), $ring->price);
    }

    public function test_weight_units_convert_to_grams(): void
    {
        $this->assertSame(1.0, ProductPricing::gramsPerUnit('gram'));
        $this->assertEqualsWithDelta(self::TOLA, ProductPricing::gramsPerUnit('tola'), 0.00001);
        $this->assertSame(1000.0, ProductPricing::gramsPerUnit('kg'));
        $this->assertEqualsWithDelta(31.1035, ProductPricing::gramsPerUnit('oz'), 0.00001);
        $this->assertEqualsWithDelta(116.638, ProductPricing::weightInGrams(10, 'tola'), 0.001);

        // The same weight in different units gives the same price.
        $this->setRates(goldTola: 400000);
        $perGram = 400000 / self::TOLA;
        $inGrams = $this->live(['weight' => 100, 'weight_unit' => 'gram']);
        $inKg = $this->live(['weight' => 0.1, 'weight_unit' => 'kg']);
        $inTola = $this->live(['weight' => 100 / self::TOLA, 'weight_unit' => 'tola']);
        $this->assertEquals(round($perGram * 100), $inGrams->price);
        $this->assertEquals($inGrams->price, $inKg->price);
        // weights are kept to 3 decimals (8.574 tola), which is worth about Rs. 200 here
        $this->assertEqualsWithDelta((float) $inGrams->price, (float) $inTola->price, 250);
        $this->assertEqualsWithDelta(100.0, $inKg->weight_grams, 0.0001);
    }

    public function test_purity_factor_for_gold_and_silver(): void
    {
        foreach (['24K' => 1.0, '22K' => 22 / 24, '21K' => 21 / 24, '18K' => 18 / 24, '24K (999.9)' => 1.0, '22k' => 22 / 24, '916' => 0.916] as $purity => $factor) {
            $this->assertEqualsWithDelta($factor, ProductPricing::purityFactor('Gold', $purity), 0.00001, "Gold {$purity}");
        }
        foreach (['925' => 0.925, '925 Sterling Silver' => 0.925, '999' => 1.0, '999.9' => 1.0, '800' => 0.8] as $purity => $factor) {
            $this->assertEqualsWithDelta($factor, ProductPricing::purityFactor('Silver', $purity), 0.00001, "Silver {$purity}");
        }
        foreach ([[ 'Gold', ''], ['Gold', 'pure'], ['Gold', '30K'], ['Silver', '22K'], ['Silver', null]] as [$metal, $purity]) {
            $this->assertNull(ProductPricing::purityFactor($metal, $purity), "{$metal} {$purity}");
        }
    }

    public function test_gold_purity_changes_the_price(): void
    {
        $this->setRates(goldTola: 400000);

        $this->assertEquals(400000, $this->live(['purity' => '24K'])->price);
        $this->assertEquals(366667, $this->live(['purity' => '22K'])->price);
        $this->assertEquals(350000, $this->live(['purity' => '21K'])->price);
        $this->assertEquals(300000, $this->live(['purity' => '18K'])->price);
        $this->assertEquals(330000, $this->live(['purity' => '22K', 'making_percent' => 0, 'wastage_percent' => 0, 'weight' => 0.9, 'weight_unit' => 'tola'])->price); // 0.9 × 22/24 × 400,000
    }

    public function test_bars_use_the_rate_and_weight_with_an_optional_premium(): void
    {
        $this->setRates(goldTola: 400000, silverTola: 8000);
        $perGram = 400000 / self::TOLA;

        // 10 g gold bar, no extra charge = the base calculated price
        $plain = $this->live(['purity' => '24K (999.9)', 'weight' => 10, 'weight_unit' => 'gram']);
        $this->assertEquals(round($perGram * 10), $plain->price);

        // the same bar with a 2% premium
        $premium = $this->live(['purity' => '24K (999.9)', 'weight' => 10, 'weight_unit' => 'gram', 'premium_mode' => 'custom', 'premium_value' => 2]);
        $this->assertEquals(round($perGram * 10 * 1.02), $premium->price);

        // 1 kg silver bar
        $silver = $this->live(['metal' => 'Silver', 'purity' => '999', 'weight' => 1, 'weight_unit' => 'kg']);
        $this->assertEquals(round(8000 / self::TOLA * 1000), $silver->price);
    }

    // ------------------------------------------------------------------
    // Fixed vs live
    // ------------------------------------------------------------------

    public function test_fixed_price_products_never_follow_the_rates(): void
    {
        $this->setRates(goldTola: 400000);
        $fixed = Product::create([
            'name' => 'Fixed Ring', 'slug' => 'fixed-ring', 'price' => 123456, 'sale_price' => 100000, 'stock' => 1, 'is_active' => true,
            'metal' => 'Gold', 'purity' => '22K', 'weight' => 5, 'weight_unit' => 'gram', 'making_percent' => 50,
        ]);
        $live = $this->live();

        $this->assertSame('fixed', $fixed->fresh()->pricing_method);
        $this->assertEquals(123456, $fixed->price);
        $this->assertEquals(400000, $live->price);

        // The board changes: only the live product moves.
        $this->setRates(goldTola: 500000);
        $this->assertSame(1, app(ProductPricing::class)->repriceAll());

        $this->assertEquals(123456, $fixed->fresh()->price);
        $this->assertEquals(100000, $fixed->fresh()->sale_price);
        $this->assertEquals(500000, $live->fresh()->price);
    }

    public function test_live_product_has_no_sale_price(): void
    {
        $this->setRates();
        $product = $this->live(['sale_price' => 1]);

        $this->assertNull($product->fresh()->sale_price);
        $this->assertFalse($product->fresh()->has_discount);
    }

    public function test_existing_products_stay_fixed_after_the_migration_defaults(): void
    {
        $product = Product::create(['name' => 'Old Piece', 'slug' => 'old-piece', 'price' => 999, 'stock' => 1]);
        $fresh = $product->fresh();

        $this->assertSame('fixed', $fresh->pricing_method);
        $this->assertSame('gram', $fresh->weight_unit);
        $this->assertEquals(0, $fresh->making_percent);
        $this->assertEquals(999, $fresh->price);
        $this->assertFalse($fresh->usesLivePricing());
    }

    public function test_price_is_kept_when_it_cannot_be_calculated(): void
    {
        $this->setRates();
        $product = $this->live();
        $this->assertEquals(400000, $product->price);

        MetalRate::query()->delete();
        LiveRates::forget();
        $this->assertSame(0, app(ProductPricing::class)->repriceAll());
        $this->assertEquals(400000, $product->fresh()->price); // no rate: last price stays

        $product->update(['purity' => 'unknown']);
        $this->assertEquals(400000, $product->fresh()->price);
    }

    public function test_saving_the_rates_board_in_admin_reprices_live_products(): void
    {
        $this->setRates(goldTola: 400000);
        $live = $this->live(['making_percent' => 20]);
        $this->assertEquals(480000, $live->price);
        $rate = MetalRate::where('key', 'gold_1_tola')->firstOrFail();

        $this->actingAs($this->admin())->post('/admin/rates', [
            'rows' => [$rate->id => [
                'metal' => 'gold', 'label' => '1 Tola', 'unit' => 'tola', 'quantity' => 1,
                'buy' => 500000, 'sell' => 496000, 'sort_order' => 0, 'is_active' => 1,
            ]],
            'rates_shuffle_pkr_min' => 10, 'rates_shuffle_pkr_max' => 20, 'rates_shuffle_seconds' => 3,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertEquals(600000, $live->fresh()->price);
    }

    public function test_artisan_command_reprices_live_products(): void
    {
        $this->setRates(goldTola: 400000);
        $live = $this->live();
        MetalRate::where('key', 'gold_1_tola')->update(['buy' => 410000]);
        LiveRates::forget();

        $this->artisan('products:reprice')->expectsOutputToContain('1 live-rate product prices updated')->assertSuccessful();
        $this->assertEquals(410000, $live->fresh()->price);
    }

    public function test_live_rates_api_and_page_still_work(): void
    {
        $this->setRates();
        $this->live();

        $this->get('/rates')->assertOk();
        $json = $this->get('/rates/live')->assertOk()->json();
        $this->assertSame(['spot', 'prices', 'poll_seconds', 'display'], array_keys($json));
        $this->assertSame('gold_1_tola', $json['prices'][0]['key']);
        $this->assertEquals(400000, $json['prices'][0]['buy']);
    }

    public function test_sample_catalog_prices_follow_the_board(): void
    {
        $this->setRates(goldTola: 400000, silverTola: 8000);
        $this->seed(SampleCatalogSeeder::class);
        $pricing = app(ProductPricing::class);

        $live = Product::where('pricing_method', 'live')->get();
        $this->assertGreaterThan(100, $live->count());
        foreach ($live as $product) {
            $this->assertEquals($pricing->priceFor($product), (float) $product->price, $product->name);
            $this->assertNull($product->sale_price, $product->name);
        }

        // some stay fixed, with their typed price and sale price
        $fixed = Product::where('pricing_method', 'fixed')->get();
        $this->assertGreaterThan(5, $fixed->count());
        $this->assertNotNull($fixed->first()->sale_price);

        // an ARY 1 tola gold bar: 24K, 1 tola, 6% + 0 premium... checked against the formula
        $ary = Product::where('name', 'ARY Gold Bar 1 Tola')->firstOrFail();
        $this->assertEquals(round(400000 * 1.02), (float) $ary->price); // tola bars carry the 2% premium
        $this->assertEquals(6.0, (float) Product::where('name', 'ARY Gold Bar 1 Gram')->value('premium_value'));
    }

    // ------------------------------------------------------------------
    // Nose pins and anklets
    // ------------------------------------------------------------------

    public function test_nose_pins_and_anklets_work_like_the_other_jewellery_categories(): void
    {
        $this->seed(SampleCatalogSeeder::class);

        foreach (['gold-jewellery' => 'Gold', 'silver-jewellery' => 'Silver'] as $group => $metal) {
            foreach (['nose-pins' => 'Nose Pins', 'anklets' => 'Anklets'] as $slug => $name) {
                $category = Category::where('slug', $slug)->whereHas('parent', fn ($q) => $q->where('slug', $group))->firstOrFail();
                $this->assertSame($name, $category->name);
                $this->assertSame(url("/{$group}/{$slug}"), $category->url);

                $count = $category->products()->count();
                $this->assertGreaterThanOrEqual(4, $count);
                $this->assertLessThanOrEqual(5, $count);

                $first = $category->products()->orderBy('id')->firstOrFail();
                $this->assertSame($metal, $first->metal);
                $this->get("/{$group}/{$slug}")->assertOk()->assertSee($first->name)->assertSee($name);
                $this->get(route('product.show', $first))->assertOk()->assertSee("{$name}");
            }
        }

        // listed in the dropdowns, the shop sidebar (accordion) and the group pages
        $html = $this->get('/gold-jewellery/rings')->assertOk()->getContent();
        foreach (['/gold-jewellery/nose-pins', '/gold-jewellery/anklets', '/silver-jewellery/nose-pins', '/silver-jewellery/anklets'] as $path) {
            $this->assertStringContainsString('href="'.url($path).'"', $html, $path);
        }
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'href="'.url('/gold-jewellery/nose-pins').'"')); // header dropdown + sidebar
        $this->get('/gold-jewellery')->assertOk();
        $this->get('/silver-jewellery')->assertOk();
        $this->get('/gold-jewellery/mangalsutra')->assertNotFound();

        // footer "Shop" column links to the four groups, which hold them
        $this->get('/')->assertOk()->assertSee(url('/gold-jewellery'), false)->assertSee(url('/silver-jewellery'), false);
    }

    public function test_nose_pins_and_anklets_are_in_the_admin_category_choices(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/products/create')->assertOk()
            ->assertSee('Gold Jewellery › Nose Pins')->assertSee('Gold Jewellery › Anklets')
            ->assertSee('Silver Jewellery › Nose Pins')->assertSee('Silver Jewellery › Anklets');

        $this->get('/admin/categories')->assertOk()->assertSee('Silver Jewellery › Anklets');
    }

    public function test_restore_migration_recreates_missing_categories_without_touching_others(): void
    {
        $rings = Category::where('slug', 'rings')->count();
        Category::whereIn('slug', ['nose-pins', 'anklets'])->delete();
        $this->assertDatabaseMissing('categories', ['slug' => 'anklets']);

        (include database_path('migrations/2026_12_06_000001_restore_nose_pins_and_anklets.php'))->up();
        (include database_path('migrations/2026_12_06_000001_restore_nose_pins_and_anklets.php'))->up(); // twice: no duplicates

        $this->assertSame(2, Category::where('slug', 'nose-pins')->count());
        $this->assertSame(2, Category::where('slug', 'anklets')->count());
        $this->assertSame($rings, Category::where('slug', 'rings')->count());
    }

    // ------------------------------------------------------------------
    // Admin → Products
    // ------------------------------------------------------------------

    public function test_admin_form_has_the_pricing_fields(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/products/create')->assertOk()
            ->assertSee('name="metal"', false)->assertSee('name="purity"', false)
            ->assertSee('name="weight"', false)->assertSee('name="weight_unit"', false)
            ->assertSee('name="pricing_method"', false)->assertSee('name="making_percent"', false)
            ->assertSee('name="wastage_percent"', false)->assertSee('name="premium_mode"', false)->assertSee('name="premium_value"', false)
            ->assertSee('Fixed price')->assertSee('Live rate')->assertSee('Troy oz');
    }

    public function test_admin_creates_a_live_rate_product(): void
    {
        $this->setRates(goldTola: 400000);
        $category = Category::where('slug', '1-tola')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-bars'))->firstOrFail();
        $this->actingAs($this->admin());

        $this->post('/admin/products', [
            'name' => 'Live Gold Bar', 'category_id' => $category->id, 'stock' => 3, 'is_active' => 1,
            'metal' => 'Gold', 'purity' => '24K (999.9)', 'weight' => '1', 'weight_unit' => 'tola',
            'pricing_method' => 'live', 'making_percent' => '0', 'wastage_percent' => '0', 'premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => '2',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $product = Product::where('name', 'Live Gold Bar')->firstOrFail();
        $this->assertSame('live', $product->pricing_method);
        $this->assertSame('tola', $product->weight_unit);
        $this->assertEquals(408000, $product->price);
        $this->assertEquals(2, $product->premium_value);

        // The edit page shows how the price is worked out; the store shows the calculated price.
        $this->get("/admin/products/{$product->slug}/edit")->assertOk()
            ->assertSee('How the live price is worked out')->assertSee('Final price: Rs. 408,000');
        $this->get('/admin/products?q=Live+Gold+Bar')->assertOk()->assertSee('Rs. 408,000')->assertSee('Live rate');
        $this->get(route('product.show', $product))->assertOk()->assertSee('Rs. 408,000')->assertSee('1 tola');
        $this->get('/gold-bars/1-tola')->assertOk()->assertSee('Live Gold Bar')->assertSee('Rs. 408,000');
    }

    public function test_admin_can_switch_a_product_between_fixed_and_live(): void
    {
        $this->setRates(goldTola: 400000);
        $this->actingAs($this->admin());
        $product = Product::create([
            'name' => 'Switch Ring', 'slug' => 'switch-ring', 'price' => 50000, 'stock' => 1, 'is_active' => true,
            'metal' => 'Gold', 'purity' => '22K', 'weight' => 5, 'weight_unit' => 'gram',
        ]);
        $base = [
            'name' => 'Switch Ring', 'stock' => 1, 'is_active' => 1, 'metal' => 'Gold', 'purity' => '22K', 'weight' => '5', 'weight_unit' => 'gram',
        ];

        // fixed → live (8% making)
        $this->put("/admin/products/{$product->slug}", $base + ['pricing_method' => 'live', 'making_percent' => '8'])->assertSessionHasNoErrors();
        $expected = round(400000 / self::TOLA * 5 * (22 / 24) * 1.08);
        $this->assertEquals($expected, $product->fresh()->price);

        // live → fixed keeps the typed price from then on
        $this->put("/admin/products/{$product->slug}", $base + ['pricing_method' => 'fixed', 'price' => '77777'])->assertSessionHasNoErrors();
        $this->setRates(goldTola: 900000);
        app(ProductPricing::class)->repriceAll();
        $this->assertSame('fixed', $product->fresh()->pricing_method);
        $this->assertEquals(77777, $product->fresh()->price);
    }

    public function test_admin_pricing_validation(): void
    {
        $this->actingAs($this->admin());
        $base = ['name' => 'Bad Live', 'stock' => 1];

        // fixed products still need a price
        $this->post('/admin/products', $base)->assertSessionHasErrors('price');
        $this->post('/admin/products', $base + ['price' => 100, 'pricing_method' => 'fixed'])->assertSessionHasNoErrors();

        // live needs metal, purity and weight
        $this->post('/admin/products', $base + ['pricing_method' => 'live'])->assertSessionHasErrors(['metal', 'purity', 'weight']);

        // ... and a rate on the board
        $live = $base + ['pricing_method' => 'live', 'metal' => 'Gold', 'purity' => '22K', 'weight' => 5];
        $this->post('/admin/products', $live)->assertSessionHasErrors('pricing_method');

        $this->setRates();
        $this->post('/admin/products', array_merge($live, ['purity' => 'pure gold']))->assertSessionHasErrors('purity');
        $this->post('/admin/products', $live + ['sale_price' => 10])->assertSessionHasErrors('sale_price');
        $this->post('/admin/products', $live + ['making_percent' => -1])->assertSessionHasErrors('making_percent');
        $this->post('/admin/products', $live + ['weight_unit' => 'pound'])->assertSessionHasErrors('weight_unit');
        $this->post('/admin/products', array_merge($live, ['pricing_method' => 'other']))->assertSessionHasErrors('pricing_method');
        $this->post('/admin/products', $live)->assertSessionHasNoErrors();
    }
}
