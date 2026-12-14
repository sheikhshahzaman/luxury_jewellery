<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MetalRate;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\LiveRates;
use App\Services\Offers;
use App\Services\ProductPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Stock, premium and packaging for the ARY gold bars. The reference: the 1 tola ARY bar sells at Rs 408,000 when the live
 * 1 tola rate is Rs 406,633, so the common premium is 408,000 / 406,633 - 1 = 0.336175 %, the same % for every weight.
 */
class AryBarPricingTest extends TestCase
{
    use RefreshDatabase;

    /** slug => [weight in grams, packaging per piece] */
    protected const BARS = [
        'ary-gold-bar-1-gram' => [1, 3500], 'ary-gold-bar-25-grams' => [2.5, 3500], 'ary-gold-bar-5-grams' => [5, 3500], 'ary-gold-bar-10-grams' => [10, 3500],
        'ary-gold-bar-50-grams' => [50, 3500], 'ary-gold-bar-1-ounce' => [31.1034768, 3500], 'ary-gold-bar-half-tola' => [5.8319, 3500],
        'ary-gold-bar-1-tola' => [11.6638, 3500], 'ary-gold-bar-2-tola' => [23.3276, 3500], 'ary-gold-bar-5-tola' => [58.319, 3500],
        'ary-gold-bar-10-tola' => [116.638, 0], 'gold-bar-1-kg' => [1000, 0],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        $this->rate(406633);
    }

    protected function rate(float $tola): void
    {
        MetalRate::updateOrCreate(['key' => 'gold_1_tola'], ['metal' => 'gold', 'label' => '1 Tola', 'unit' => 'tola', 'quantity' => 1, 'buy' => $tola, 'sell' => $tola - 4000, 'is_active' => true]);
        LiveRates::forget();
        app(ProductPricing::class)->repriceAll();
    }

    protected function price(string $slug): float
    {
        return (float) Product::where('slug', $slug)->firstOrFail()->price;
    }

    /** What the Offers service charges for these lines (slug => qty). */
    protected function packaging(array $cart): array
    {
        $lines = collect($cart)->map(fn ($qty, $slug) => ['key' => $slug, 'product' => ($p = Product::where('slug', $slug)->firstOrFail()->load('category.parent')), 'qty' => $qty, 'line_total' => $p->price * $qty])->values();

        return app(Offers::class)->evaluate($lines)['packaging'];
    }

    public function test_every_ary_gold_bar_has_ten_in_stock_and_no_other_product_was_touched(): void
    {
        foreach (self::BARS as $slug => $spec) {
            $bar = Product::where('slug', $slug)->firstOrFail();
            $this->assertSame(10, $bar->stock, $slug);
            $this->assertSame('global', $bar->premium_mode, $slug);
            $this->assertStringNotContainsString('Out of stock', $this->get('/product/'.$slug)->assertOk()->getContent(), $slug);
        }
        $this->assertSame(12, Product::where('premium_mode', 'global')->whereHas('category.parent', fn ($q) => $q->where('slug', 'gold-bars'))->where('pricing_method', 'live')->count());
        $this->assertSame(0.336175, \App\Services\MetalPricing::get('gold_bars')['default']['value']);
        $this->assertSame([], \App\Services\MetalPricing::get('gold_bars')['weights']);
    }

    public function test_the_1_tola_bar_is_408000_at_the_reference_rate_and_every_weight_has_the_same_premium(): void
    {
        $this->assertEqualsWithDelta(408000, $this->price('ary-gold-bar-1-tola'), 0.5);

        $perGram = 406633 / 11.6638;
        foreach (self::BARS as $slug => [$grams]) {
            $gold = $perGram * $grams;
            $price = $this->price($slug);
            $premiumPct = ($price / $gold - 1) * 100;
            $this->assertEqualsWithDelta(0.336175, $premiumPct, 0.01, "$slug premium % is the same on every weight");
            $this->assertEqualsWithDelta($gold * 1.00336175, $price, 1.0, "$slug = live gold value + the percentage premium");
        }

        // It is a percentage: the rupee premium grows with the weight (not a fixed amount).
        $premium = fn (string $slug) => $this->price($slug) - $perGram * self::BARS[$slug][0];
        $this->assertEqualsWithDelta($premium('ary-gold-bar-1-tola') * 5, $premium('ary-gold-bar-5-tola'), 3);
        $this->assertEqualsWithDelta($premium('ary-gold-bar-1-tola') * 10, $premium('ary-gold-bar-10-tola'), 5);
    }

    public function test_packaging_is_3500_per_piece_except_on_the_10_tola_and_1_kg_bars_and_is_never_in_the_price(): void
    {
        foreach (self::BARS as $slug => [, $fee]) {
            $this->assertEquals($fee, Product::where('slug', $slug)->first()->packagingCharge(), $slug);
            $pack = $this->packaging([$slug => 1]);
            $this->assertEquals($fee, $pack['fee'], "$slug packaging for one piece");
            $this->assertEquals($fee, $pack['net'], $slug);
        }

        // The price itself carries no packaging: 1 tola is exactly the gold value + premium.
        $this->assertEqualsWithDelta(408000, $this->price('ary-gold-bar-1-tola'), 0.5);

        // Per piece, added once per piece (never twice).
        $this->assertEquals(7000, $this->packaging(['ary-gold-bar-1-tola' => 2])['fee']);
        $this->assertEquals(3500 + 3500, $this->packaging(['ary-gold-bar-1-gram' => 1, 'ary-gold-bar-5-tola' => 1])['fee']);
        // Zero-packaging bars add nothing to a mixed cart.
        $this->assertEquals(3500, $this->packaging(['ary-gold-bar-1-tola' => 1, 'ary-gold-bar-10-tola' => 1, 'gold-bar-1-kg' => 1])['fee']);
        $this->assertEquals(0, $this->packaging(['ary-gold-bar-10-tola' => 1, 'gold-bar-1-kg' => 2])['fee']);
    }

    public function test_an_order_charges_price_plus_packaging_once_and_keeps_its_figures_when_rates_change(): void
    {
        $customer = User::create(['name' => 'C', 'email' => 'c@t.com', 'password' => 'password', 'role' => 'customer']);
        $this->actingAs($customer);

        $this->post('/cart/add/ary-gold-bar-1-tola', ['qty' => 1]);
        $this->post('/cart/add/ary-gold-bar-10-tola', ['qty' => 1]);
        $this->post('/checkout', ['ship_name' => 'C', 'ship_phone' => '0300 1234567', 'ship_address' => 'Street', 'ship_city' => 'Lahore', 'ship_country' => 'Pakistan', 'payment_method' => 'cod']);
        $order = Order::latest('id')->firstOrFail();

        $this->assertEquals(3500, (float) $order->packaging_fee); // once: 1 tola yes, 10 tola none
        $this->assertEqualsWithDelta(408000 + $this->price('ary-gold-bar-10-tola'), (float) $order->subtotal, 1);
        $this->assertEqualsWithDelta((float) $order->subtotal - (float) $order->discount - (float) $order->offer_discount + 3500 + (float) $order->shipping_fee + (float) $order->tax + (float) $order->payment_fee, (float) $order->total, 1);
        $this->assertSame(9, Product::where('slug', 'ary-gold-bar-1-tola')->first()->stock);
        $this->assertSame(9, Product::where('slug', 'ary-gold-bar-10-tola')->first()->stock);

        // A new rate re-prices the bars but never an order already placed.
        $totalBefore = (float) $order->total;
        $this->rate(420000);
        $this->assertEquals($totalBefore, (float) $order->fresh()->total);
        $this->assertEquals(3500, (float) $order->fresh()->packaging_fee);
    }

    public function test_new_gold_rates_recalculate_all_the_ary_bars(): void
    {
        $this->rate(420000);
        $this->assertEqualsWithDelta(420000 * 1.00336175, $this->price('ary-gold-bar-1-tola'), 1);
        $this->assertEqualsWithDelta(420000 * 1.00336175 * 10, $this->price('ary-gold-bar-10-tola'), 5);
        $this->assertEqualsWithDelta(420000 / 11.6638 * 1000 * 1.00336175, $this->price('gold-bar-1-kg'), 50);

        $this->rate(380000);
        $this->assertEqualsWithDelta(380000 * 1.00336175 * 5, $this->price('ary-gold-bar-5-tola'), 3);
    }

    protected function gold(array $over = []): array
    {
        return ['default' => $over + ['type' => 'percent', 'value' => '0.336175', 'unit' => 'piece']];
    }

    public function test_the_gold_bar_premium_is_one_default_and_a_product_can_override_it(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'a@t.com', 'password' => 'password', 'role' => 'admin']);
        $this->actingAs($admin);
        $this->get('/admin/pricing?tab=gold-bars')->assertOk()->assertSee('Metal Pricing')->assertSee('Default premium');
        $this->get('/admin/settings')->assertOk()->assertDontSee('Common premium % on every ARY gold bar');

        // One change moves every bar by the same percentage.
        $this->post('/admin/pricing/gold-bars', $this->gold(['value' => '2.5']))->assertSessionHas('success');
        foreach (self::BARS as $slug => [$grams]) {
            $this->assertEqualsWithDelta(406633 / 11.6638 * $grams * 1.025, $this->price($slug), 2, $slug);
        }
        $this->post('/admin/pricing/gold-bars', $this->gold(['value' => '1001']))->assertSessionHasErrors();
        $this->post('/admin/pricing/gold-bars', $this->gold(['value' => '-1']))->assertSessionHasErrors('default.value');

        // A product's own premium beats the default, for that product only.
        $bar = Product::where('slug', 'ary-gold-bar-2-tola')->first();
        $base = ['name' => $bar->name, 'category_id' => $bar->category_id, 'metal' => 'Gold', 'purity' => '24K (999.0)', 'weight' => 2, 'weight_unit' => 'tola', 'pricing_method' => 'live', 'stock' => 10, 'is_active' => 1, 'packaging_fee' => '3500'];
        $this->put('/admin/products/'.$bar->slug, $base + ['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => '1.0'])->assertRedirect();
        $this->assertEqualsWithDelta(406633 * 2 * 1.01, $this->price('ary-gold-bar-2-tola'), 2);
        $this->assertEqualsWithDelta(406633 * 1.025, $this->price('ary-gold-bar-1-tola'), 2);

        // Back to following the default; packaging, stock, weight, purity and availability stay editable.
        $this->put('/admin/products/'.$bar->slug, ['stock' => 4, 'packaging_fee' => '5000', 'premium_mode' => 'global'] + $base)->assertRedirect();
        $bar->refresh();
        $this->assertSame(4, $bar->stock);
        $this->assertEquals(5000, $bar->packaging_fee);
        $this->assertSame('global', $bar->premium_mode);
        $this->assertEqualsWithDelta(406633 * 2 * 1.025, $this->price('ary-gold-bar-2-tola'), 2);
        $this->assertEquals(5000, $this->packaging(['ary-gold-bar-2-tola' => 1])['fee']);
        $this->post('/admin/products/'.$bar->slug.'/quick', ['stock' => 7])->assertSessionHas('success'); // visibility box left off
        $this->assertFalse($bar->fresh()->is_active);

        // Validation.
        foreach ([['packaging_fee' => '-5'], ['premium_value' => '-1'], ['premium_value' => 'abc'], ['premium_mode' => 'sometimes']] as $bad) {
            $this->put('/admin/products/'.$bar->slug, $bad + ['name' => $bar->name, 'category_id' => $bar->category_id, 'metal' => 'Gold', 'purity' => '24K', 'weight' => 2, 'weight_unit' => 'tola', 'pricing_method' => 'live', 'stock' => 4])->assertSessionHasErrors(array_key_first($bad));
        }
    }

    public function test_other_categories_keep_their_own_premium_packaging_and_prices(): void
    {
        $group = fn (string $g, string $s) => Category::where('slug', $s)->whereHas('parent', fn ($q) => $q->where('slug', $g))->firstOrFail();
        $ring = Product::create(['category_id' => $group('gold-jewellery', 'rings')->id, 'name' => 'Live Ring', 'slug' => 'live-ring', 'metal' => 'Gold', 'purity' => '22K', 'weight' => 5, 'weight_unit' => 'gram', 'pricing_method' => 'live', 'premium_mode' => 'custom', 'premium_value' => 3, 'making_percent' => 10, 'stock' => 5, 'is_active' => true, 'price' => 1]);
        $silver = Product::create(['category_id' => $group('silver-bars', '1-gram')->id, 'name' => 'Silver Bar', 'slug' => 'silver-bar-x', 'metal' => 'Silver', 'purity' => '999', 'weight' => 1, 'weight_unit' => 'gram', 'pricing_method' => 'fixed', 'stock' => 5, 'is_active' => true, 'price' => 9000]);
        $oldGoldBar = Product::create(['category_id' => $group('gold-bars', '1-gram')->id, 'name' => 'Some other gold bar', 'slug' => 'other-gold-bar', 'metal' => 'Gold', 'purity' => '24K', 'weight' => 1, 'weight_unit' => 'gram', 'pricing_method' => 'live', 'premium_mode' => 'custom', 'premium_value' => 4, 'stock' => 5, 'is_active' => true, 'price' => 1]);

        // Jewellery (22K, outside the 24K rule): its own making and premium, never the bar premium.
        $this->assertEqualsWithDelta(406633 / 11.6638 * 5 * (22 / 24) * 1.13, (float) $ring->fresh()->price, 3);
        $this->assertNull($ring->packagingCharge());
        $this->assertEquals(9000, (float) $silver->price);

        // A bar with its own premium keeps it, and the store-wide packaging charge.
        $this->assertEqualsWithDelta(406633 / 11.6638 * 1.04, (float) $oldGoldBar->fresh()->price, 1);
        $this->assertNull($oldGoldBar->packaging_fee);
        $this->assertEquals(3500, $oldGoldBar->packagingCharge());
        $this->assertEquals(3500, $this->packaging(['other-gold-bar' => 1])['fee']);
        $this->assertEquals(3500, $this->packaging(['silver-bar-x' => 1])['fee']);

        // Changing the gold bar premium leaves the ring, the bar with its own premium and the silver bar alone.
        $admin = User::create(['name' => 'Admin', 'email' => 'a@t.com', 'password' => 'password', 'role' => 'admin']);
        $ringBefore = (float) $ring->fresh()->price; $barBefore = (float) $oldGoldBar->fresh()->price;
        $this->actingAs($admin)->post('/admin/pricing/gold-bars', $this->gold(['value' => '3']))->assertSessionHas('success');
        $this->assertEquals($ringBefore, (float) $ring->fresh()->price);
        $this->assertEquals($barBefore, (float) $oldGoldBar->fresh()->price);
        $this->assertEquals(9000, (float) $silver->fresh()->price);
    }
    public function test_the_product_page_shows_stock_and_the_packaging_note_only_where_it_applies(): void
    {
        $this->get('/product/ary-gold-bar-1-tola')->assertOk()->assertDontSee('Out of stock')->assertSee('Rs. 408,000')->assertSee('3,500 packaging charge per piece');
        $this->get('/product/ary-gold-bar-10-tola')->assertOk()->assertDontSee('Out of stock')->assertDontSee('packaging charge per piece');
        $this->get('/product/gold-bar-1-kg')->assertOk()->assertDontSee('packaging charge per piece');
        $this->get('/gold-bars')->assertOk()->assertDontSee('Out of stock');
    }
}
