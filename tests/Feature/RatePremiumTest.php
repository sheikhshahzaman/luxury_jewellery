<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MetalRate;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\LiveRates;
use App\Services\MetalPricing;
use App\Services\ProductPricing;
use App\Services\RatePremium;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Admin -> Rate premium: the one place premium is added, on every size of the Live Rates board. */
class RatePremiumTest extends TestCase
{
    use RefreshDatabase;

    protected const TOLA = 11.6638;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        foreach (MetalPricing::SECTIONS as $section) {
            MetalPricing::save($section, MetalPricing::defaults($section));
        }
        Setting::set(MetalPricing::key('gold_jewellery'), json_encode(['default' => MetalPricing::zero(), 'special_enabled' => true, 'karats' => ['21K']]));
        $this->board();
    }

    /** Gold Rs 35,000 / 340,000 / 400,000 for 1 g / 10 g / 1 tola; silver Rs 8,000 per tola and 600,000 per kg. */
    protected function board(): void
    {
        MetalRate::query()->delete();
        foreach ([
            ['gold', '1 Gram', 'gram', 1, 35000], ['gold', '10 Gram', 'gram', 10, 340000], ['gold', '1 Tola', 'tola', 1, 400000],
            ['silver', '1 Tola', 'tola', 1, 8000], ['silver', '1 KG', 'kg', 1, 600000],
        ] as $i => [$metal, $label, $unit, $qty, $buy]) {
            MetalRate::create(['key' => "{$metal}_{$qty}_{$unit}", 'metal' => $metal, 'label' => $label, 'unit' => $unit, 'quantity' => $qty,
                'buy' => $buy, 'sell' => $buy - 1000, 'sort_order' => $i, 'is_active' => true]);
        }
        LiveRates::forget();
    }

    protected function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.com'], ['name' => 'Admin', 'password' => 'password', 'role' => 'admin']);
    }

    /** Save premiums by board key: ['gold_1_tola' => ['percent', 2]]. Sizes not named keep premium 0. */
    protected function premiums(array $by)
    {
        $payload = [];
        foreach (MetalRate::all() as $rate) {
            [$type, $value] = $by[$rate->key] ?? ['percent', 0];
            $payload[$rate->id] = ['type' => $type, 'value' => (string) $value];
        }

        return $this->actingAs($this->admin())->post('/admin/rate-premium', ['premium' => $payload]);
    }

    protected function buy(string $key): float
    {
        LiveRates::forget();

        return (float) app(LiveRates::class)->prices()->firstWhere('key', $key)['buy'];
    }

    protected function bar(string $size, float $weight, string $unit, array $over = []): Product
    {
        static $n = 0;
        $n++;
        $cat = Category::where('slug', $size)->whereHas('parent', fn ($q) => $q->where('slug', 'gold-bars'))->firstOrFail();

        return Product::create($over + [
            'category_id' => $cat->id, 'name' => "RP bar {$n}", 'slug' => "rp-bar-{$n}", 'stock' => 5, 'is_active' => true, 'metal' => 'Gold', 'purity' => '24K',
            'weight' => $weight, 'weight_unit' => $unit, 'pricing_method' => 'live', 'price' => 1,
        ]);
    }

    // ------------------------------------------------------------------

    public function test_only_an_admin_can_open_or_save_the_page(): void
    {
        $this->get('/admin/rate-premium')->assertRedirect();
        $this->post('/admin/rate-premium', ['premium' => []])->assertRedirect();

        $customer = User::create(['name' => 'C', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $this->actingAs($customer)->get('/admin/rate-premium')->assertForbidden();
        $this->actingAs($customer)->post('/admin/rate-premium', ['premium' => []])->assertForbidden();
        $this->assertFalse(RatePremium::active());
    }

    public function test_the_page_lists_every_size_with_its_live_rate_and_nothing_else_is_changed_until_it_is_saved(): void
    {
        $html = $this->actingAs($this->admin())->get('/admin/rate-premium')->assertOk()->getContent();
        foreach (['1 Gram', '10 Gram', '1 Tola', '1 KG', 'Rs 35,000', 'Rs 340,000', 'Rs 400,000', 'Rs 8,000', 'Rs 600,000', 'only place premium is added', 'not switched on'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
        $this->assertFalse(RatePremium::active());
        $this->assertEquals(400000.0, $this->buy('gold_1_tola'));
    }

    public function test_saving_switches_premium_on_and_the_live_rates_page_shows_the_final_rate(): void
    {
        $this->premiums(['gold_1_tola' => ['percent', 2], 'gold_1_gram' => ['fixed', 500], 'silver_1_kg' => ['percent', -1]])->assertSessionHasNoErrors();

        $this->assertTrue(RatePremium::active());
        $this->assertEquals(408000.0, $this->buy('gold_1_tola'));   // 400,000 + 2%
        $this->assertEquals(35500.0, $this->buy('gold_1_gram'));     // 35,000 + Rs 500 for that size
        $this->assertEquals(594000.0, $this->buy('silver_1_kg'));    // 600,000 - 1%
        $this->assertEquals(340000.0, $this->buy('gold_10_gram'));   // no premium: the plain live rate

        $live = $this->get('/rates')->assertOk()->getContent();
        $this->assertStringContainsString('Rs 408,000', $live);
        $this->assertStringContainsString('Rs 594,000', $live);

        // The sell rate is not touched, and the premium working is not published in the JSON.
        $row = collect($this->get('/rates/live')->assertOk()->json('prices'))->firstWhere('key', 'gold_1_tola');
        $this->assertEquals(408000, $row['buy']);
        $this->assertEquals(399000, $row['sell']);
        $this->assertArrayNotHasKey('_live_buy', $row);
        $this->assertArrayNotHasKey('_premium', $row);

        // The admin page shows the live rate, the premium and the final rate.
        $page = $this->actingAs($this->admin())->get('/admin/rate-premium')->assertOk()->getContent();
        $this->assertStringContainsString('Rs 400,000', $page);
        $this->assertStringContainsString('Rs 408,000', $page);
        $this->assertStringNotContainsString('not switched on', $page);
    }

    public function test_a_premium_that_would_make_a_rate_zero_or_a_bad_percentage_is_refused(): void
    {
        $this->premiums(['silver_1_tola' => ['fixed', -8000]])->assertSessionHasErrors();
        $this->premiums(['gold_1_tola' => ['percent', -100]])->assertSessionHasErrors();
        $this->premiums(['gold_1_tola' => ['percent', 1001]])->assertSessionHasErrors();
        $this->premiums(['gold_1_tola' => ['percent', 'abc']])->assertSessionHasErrors();
        $this->assertFalse(RatePremium::active());
        $this->assertEquals(0.0, (float) MetalRate::where('key', 'gold_1_tola')->value('premium_value'));
    }

    public function test_each_product_is_priced_from_the_row_of_its_size_so_it_matches_the_live_rates_page(): void
    {
        $this->premiums(['gold_1_tola' => ['percent', 2], 'gold_10_gram' => ['percent', 1], 'gold_1_gram' => ['fixed', 500]]);

        $tola = $this->bar('1-tola', 1, 'tola');
        $ten = $this->bar('10-grams', 10, 'gram');
        $one = $this->bar('1-gram', 1, 'gram');
        $five = $this->bar('5-tola', 5, 'tola');
        $small = $this->bar('2-5-grams', 2.5, 'gram');
        app(ProductPricing::class)->repriceAll();

        $this->assertEquals(408000, $tola->fresh()->price);              // the 1 tola row, exactly as on the Live Rates page
        $this->assertEquals(343400, $ten->fresh()->price);               // the 10 gram row: 340,000 + 1%
        $this->assertEquals(35500, $one->fresh()->price);                // the 1 gram row: 35,000 + Rs 500
        $this->assertEquals(round(408000 / self::TOLA * 5 * self::TOLA), $five->fresh()->price);   // above 1 tola: the tola row's rate per gram
        $this->assertEquals(round(35500 * 2.5), $small->fresh()->price); // between 1 and 10 grams: the 1 gram row's rate per gram
    }

    public function test_the_older_premiums_are_ignored_once_this_is_on_so_premium_is_never_added_twice(): void
    {
        $bar = $this->bar('1-tola', 1, 'tola', ['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => 7]);
        MetalPricing::save('gold_bars', ['default' => ['type' => 'percent', 'value' => 5, 'unit' => 'piece'], 'weights' => []] + MetalPricing::defaults('gold_bars'));
        app(ProductPricing::class)->repriceAll();
        $this->assertGreaterThan(400000, (float) $bar->fresh()->price);   // legacy: 5% / 7% are in the price

        $this->premiums(['gold_1_tola' => ['percent', 2]]);
        $this->assertEquals(408000, $bar->fresh()->price);                 // only the 2% from this page
        $b = app(ProductPricing::class)->breakdown($bar->fresh());
        $this->assertSame('rate', $b['premium_source']);
        $this->assertEquals(0.0, $b['premium']);
    }

    public function test_jewellery_and_silver_use_their_size_rows_too(): void
    {
        $this->premiums(['gold_1_gram' => ['percent', 1], 'silver_1_tola' => ['percent', 5], 'silver_1_kg' => ['percent', 3]]);

        $ring = Product::create(['category_id' => Category::where('slug', 'rings')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->firstOrFail()->id,
            'name' => 'RP ring', 'slug' => 'rp-ring', 'stock' => 1, 'is_active' => true, 'metal' => 'Gold', 'purity' => '21K', 'weight' => 5, 'weight_unit' => 'gram', 'pricing_method' => 'live', 'price' => 1]);
        $silver = Product::create(['category_id' => Category::where('slug', 'rings')->whereHas('parent', fn ($q) => $q->where('slug', 'silver-jewellery'))->firstOrFail()->id,
            'name' => 'RP silver ring', 'slug' => 'rp-silver-ring', 'stock' => 1, 'is_active' => true, 'metal' => 'Silver', 'purity' => '925', 'weight' => 20, 'weight_unit' => 'gram', 'pricing_method' => 'live', 'price' => 1]);
        MetalPricing::save('silver_jewellery', ['default' => ['type' => 'percent', 'value' => 60, 'unit' => 'piece'], 'use_purity' => false] + MetalPricing::defaults('silver_jewellery'));
        app(ProductPricing::class)->repriceAll();

        // 21K gold under the 24K rule: weight x the matching row's rate per gram (5 g -> the 1 gram row), no purity cut, no extra.
        $this->assertEquals(round(35350 * 5), $ring->fresh()->price);
        // Silver 20 g -> the 1 tola row (8,400 per tola); the old 60% mark-up no longer applies.
        $this->assertEquals(round(8400 / self::TOLA * 20), $silver->fresh()->price);
    }

    public function test_the_gold_and_silver_rate_pages_show_the_same_rates_as_the_live_rates_page(): void
    {
        $this->premiums(['gold_1_tola' => ['percent', 2], 'gold_10_gram' => ['percent', 1], 'silver_1_kg' => ['percent', 3], 'silver_1_tola' => ['percent', 5]]);

        $gold = $this->get('/gold-rate')->assertOk()->getContent();
        $this->assertStringContainsString('Rs 408,000', $gold);    // 24K per tola
        $this->assertStringContainsString('Rs 343,400', $gold);    // 24K per 10 grams

        $silver = $this->get('/silver-rate')->assertOk()->getContent();
        foreach (['Rs 8,400', 'Rs 618,000'] as $needle) {          // 1 tola, 1 kg
            $this->assertStringContainsString($needle, $silver);
        }
    }

    public function test_the_old_premium_screens_no_longer_take_premium_once_this_is_on(): void
    {
        $this->premiums([]);
        $admin = $this->actingAs($this->admin());

        $pricing = $admin->get('/admin/pricing?tab=gold-bars')->assertOk()->getContent();
        $this->assertStringContainsString('Premium is now set in one place', $pricing);
        $this->assertStringNotContainsString('Default premium', $pricing);
        $this->assertStringNotContainsString('Premium for each weight', $pricing);

        // The jewellery options still save, without a premium field, and keep the premium that was stored.
        $before = MetalPricing::get('gold_jewellery')['default'];
        $admin->post('/admin/pricing/gold-jewellery', ['special_enabled' => '1', 'karats' => ['21K', '22K']])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['21K', '22K'], MetalPricing::get('gold_jewellery')['karats']);
        $this->assertEquals($before, MetalPricing::get('gold_jewellery')['default']);

        $bar = $this->bar('1-tola', 1, 'tola');
        $form = $admin->get('/admin/products/'.$bar->slug.'/edit')->assertOk()->getContent();
        $this->assertStringNotContainsString('Premium (live rate)', $form);
        $this->assertStringContainsString('Premium is set in one place', $form);
    }

    public function test_while_it_is_off_nothing_changes_and_a_stored_row_premium_is_not_used(): void
    {
        MetalRate::where('key', 'gold_1_tola')->update(['premium_type' => 'percent', 'premium_value' => 50]);
        $this->assertFalse(RatePremium::active());
        $this->assertEquals(400000.0, $this->buy('gold_1_tola'));

        $bar = $this->bar('1-tola', 1, 'tola');
        $this->assertSame('rate' === (app(ProductPricing::class)->breakdown($bar)['premium_source'] ?? null), false);
    }

    public function test_the_rawa_row_gets_its_premium_here_but_never_prices_products(): void
    {
        MetalRate::create(['key' => MetalRate::RAWA_KEY, 'metal' => 'gold', 'label' => '1 Tola', 'note' => 'Raw gold (Rawa)', 'unit' => 'tola', 'quantity' => 1, 'buy' => 402500, 'sell' => 399000, 'sort_order' => 9, 'is_active' => true]);
        LiveRates::forget();

        $page = $this->actingAs($this->admin())->get('/admin/rate-premium')->assertOk()->getContent();
        $this->assertStringContainsString('data-live="402500"', $page);   // a premium line for the Rawa rate

        $this->premiums(['gold_1_tola' => ['percent', 2], MetalRate::RAWA_KEY => ['percent', -1]])->assertSessionHasNoErrors();
        $this->assertEquals(398475.0, $this->buy(MetalRate::RAWA_KEY));  // 402,500 - 1%
        $this->assertEquals(408000.0, $this->buy('gold_1_tola'));
        $this->assertEquals(408000.0, (float) app(LiveRates::class)->headline('gold')['buy']);   // Rawa is never the gold rate products use

        $gold = $this->get('/gold-rate')->assertOk()->getContent();
        $this->assertStringContainsString('Raw gold (Rawa) 24K', $gold);
        $this->assertStringContainsString('Rs 398,475', $gold);
        $this->assertStringContainsString('Rs 398,475', $this->get('/rates')->getContent());
    }

    public function test_the_rawa_migration_switches_it_on_following_the_live_24k_rate_and_leaves_an_edited_row_alone(): void
    {
        MetalRate::where('key', 'gold_1_tola')->update(['pricing' => 'auto', 'buy_margin' => 4.9, 'sell_margin' => 4.6]);
        $rawa = MetalRate::create(['key' => MetalRate::RAWA_KEY, 'metal' => 'gold', 'label' => '1 Tola', 'note' => 'Raw gold (Rawa)', 'unit' => 'tola', 'quantity' => 1, 'buy' => 1, 'sell' => 1, 'sort_order' => 9, 'is_active' => false]);
        $migration = require base_path('database/migrations/2026_12_28_000001_turn_on_rawa_rate.php');

        $migration->up();
        $rawa->refresh();
        $this->assertTrue($rawa->is_active);
        $this->assertSame('auto', $rawa->pricing);
        $this->assertEquals(4.9, $rawa->buy_margin);
        $this->assertEquals(400000, (float) $rawa->buy);

        // Already switched on (and edited by the owner): left exactly as it is.
        $rawa->update(['pricing' => 'manual', 'buy' => 402500]);
        $migration->up();
        $this->assertSame('manual', $rawa->fresh()->pricing);
        $this->assertEquals(402500, (float) $rawa->fresh()->buy);
    }
    public function test_orders_already_placed_keep_their_price_when_premiums_change(): void
    {
        $bar = $this->bar('1-tola', 1, 'tola');
        $this->premiums(['gold_1_tola' => ['percent', 2]]);
        $placed = (float) $bar->fresh()->price;

        $order = \App\Models\Order::create(['user_id' => $this->admin()->id, 'status' => 'pending', 'payment_status' => 'unpaid', 'payment_method' => 'cod', 'subtotal' => $placed, 'total' => $placed, 'ship_name' => 'x', 'ship_phone' => '1', 'ship_address' => 'a', 'ship_city' => 'c', 'ship_country' => 'PK']);
        $this->premiums(['gold_1_tola' => ['percent', 10]]);

        $this->assertEquals(440000, $bar->fresh()->price);
        $this->assertEquals($placed, (float) $order->fresh()->total);
    }

    public function test_pick_rate_chooses_the_largest_row_not_heavier_than_the_weight_and_skips_packaging_variants(): void
    {
        $rows = [
            ['grams' => 11.6638, 'per_gram' => 1, 'note' => '', 'key' => 'a'],
            ['grams' => 116.638, 'per_gram' => 2, 'note' => 'QR Packaging', 'key' => 'b'],
            ['grams' => 116.638, 'per_gram' => 3, 'note' => '999', 'key' => 'c'],
            ['grams' => 1000.0, 'per_gram' => 4, 'note' => '', 'key' => 'd'],
        ];
        $this->assertSame('a', ProductPricing::pickRate($rows, 5)['key']);          // below every row: the smallest
        $this->assertSame('a', ProductPricing::pickRate($rows, 11.6638)['key']);
        $this->assertSame('c', ProductPricing::pickRate($rows, 116.638)['key']);    // not the packaging variant
        $this->assertSame('c', ProductPricing::pickRate($rows, 500)['key']);
        $this->assertSame('d', ProductPricing::pickRate($rows, 1000)['key']);
        $this->assertNull(ProductPricing::pickRate([], 5));
    }
}