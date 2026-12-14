<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MetalRate;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use App\Services\LiveRates;
use App\Services\MetalPricing;
use App\Services\ProductPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Metal Pricing & Premium Management: gold bars, silver bars, gold jewellery (the 24K rule) and silver jewellery. */
class MetalPricingTest extends TestCase
{
    use RefreshDatabase;

    protected const TOLA = 11.6638;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        // Start from a clean slate: no premium anywhere, so each test sets exactly what it checks.
        foreach (MetalPricing::SECTIONS as $section) {
            MetalPricing::save($section, MetalPricing::defaults($section));
        }
        Setting::set(MetalPricing::key('gold_jewellery'), json_encode(['default' => MetalPricing::zero(), 'special_enabled' => true, 'karats' => ['21K']]));
        $this->rates(34000 * self::TOLA, 8000);   // gold: Rs. 34,000 per gram
    }

    protected function rates(float $goldTola, float $silverTola): void
    {
        MetalRate::query()->delete();
        MetalRate::create(['key' => 'gold_1_tola', 'metal' => 'gold', 'label' => '1 Tola', 'unit' => 'tola', 'quantity' => 1, 'buy' => $goldTola, 'sell' => $goldTola - 4000, 'sort_order' => 0, 'is_active' => true]);
        MetalRate::create(['key' => 'silver_1_tola', 'metal' => 'silver', 'label' => '1 Tola', 'unit' => 'tola', 'quantity' => 1, 'buy' => $silverTola, 'sell' => $silverTola - 100, 'sort_order' => 1, 'is_active' => true]);
        LiveRates::forget();
        app(ProductPricing::class)->repriceAll();
    }

    protected function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.com'], ['name' => 'Admin', 'password' => 'password', 'role' => 'admin']);
    }

    protected function category(string $group, string $slug): Category
    {
        return Category::where('slug', $slug)->whereHas('parent', fn ($q) => $q->where('slug', $group))->firstOrFail();
    }

    /** A live-rate product in one of the groups. */
    protected function product(string $group, string $size, array $over = []): Product
    {
        static $n = 0;
        $n++;
        $metal = str_starts_with($group, 'gold') ? 'Gold' : 'Silver';

        return Product::create($over + [
            'category_id' => $this->category($group, $size)->id, 'name' => "Priced {$n}", 'slug' => "priced-{$n}", 'stock' => 5, 'is_active' => true,
            'metal' => $metal, 'purity' => $metal === 'Gold' ? '24K' : '999', 'weight' => 1, 'weight_unit' => 'gram', 'pricing_method' => 'live', 'price' => 1,
        ]);
    }

    protected function bar(string $size, float $weight, string $unit, array $over = []): Product
    {
        return $this->product('gold-bars', $size, ['weight' => $weight, 'weight_unit' => $unit] + $over);
    }

    protected function save(string $tab, array $data)
    {
        return $this->actingAs($this->admin())->post('/admin/pricing/'.$tab, $data);
    }

    // ------------------------------------------------------------------
    // 1. Gold bars
    // ------------------------------------------------------------------

    public function test_a_percentage_premium_is_added_to_the_live_24k_rate(): void
    {
        $bar = $this->bar('1-gram', 1, 'gram');
        $this->assertEquals(34000, $bar->price);

        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '5']])->assertSessionHasNoErrors();
        $this->assertEquals(35700, $bar->fresh()->price);   // Rs. 34,000 + 5%
    }

    public function test_a_fixed_premium_is_added_once_per_piece_per_gram_or_per_tola(): void
    {
        $one = $this->bar('1-gram', 1, 'gram');
        $ten = $this->bar('10-grams', 10, 'gram');

        $this->save('gold-bars', ['default' => ['type' => 'fixed', 'value' => '500', 'unit' => 'piece']]);
        $this->assertEquals(34500, $one->fresh()->price);
        $this->assertEquals(340500, $ten->fresh()->price);   // Rs. 500 for the piece, not per gram

        $this->save('gold-bars', ['default' => ['type' => 'fixed', 'value' => '50', 'unit' => 'gram']]);
        $this->assertEquals(34050, $one->fresh()->price);
        $this->assertEquals(340500, $ten->fresh()->price);   // 340,000 + 10 g x Rs. 50

        $this->save('gold-bars', ['default' => ['type' => 'fixed', 'value' => '1000', 'unit' => 'tola']]);
        $this->assertEqualsWithDelta(34000 + 1000 / self::TOLA, (float) $one->fresh()->price, 0.5);
        $this->assertEqualsWithDelta(340000 + 1000 * 10 / self::TOLA, (float) $ten->fresh()->price, 0.5);
    }

    public function test_every_bar_weight_can_have_its_own_premium(): void
    {
        $tiers = [   // [weight, unit, size category, percent]
            [1, 'gram', '1-gram', 5], [2.5, 'gram', '2-5-grams', 4], [5, 'gram', '5-grams', 3.5], [10, 'gram', '10-grams', 3],
            [1, 'tola', '1-tola', 2], [5, 'tola', '5-tola', 1.5], [10, 'tola', '10-tola', 1], [1, 'kg', '1-kg', 0.5],
        ];
        $bars = [];
        foreach ($tiers as [$weight, $unit, $size, $percent]) {
            $bars[$size] = $this->bar($size, $weight, $unit);
        }

        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '9'], 'weights' => collect($tiers)->map(fn ($t) => [
            'key' => MetalPricing::weightKey(ProductPricing::weightInGrams($t[0], $t[1])), 'mode' => 'custom', 'type' => 'percent', 'value' => (string) $t[3], 'unit' => 'piece',
        ])->all()])->assertSessionHasNoErrors();

        foreach ($tiers as [$weight, $unit, $size, $percent]) {
            $grams = ProductPricing::weightInGrams($weight, $unit);
            $this->assertEquals(round(34000 * $grams * (1 + $percent / 100)), (float) $bars[$size]->fresh()->price, "$size at $percent%");
        }
        // A weight left on "use default" follows the default.
        $other = $this->bar('50-grams', 50, 'gram');
        $this->assertEquals(round(34000 * 50 * 1.09), (float) $other->fresh()->price);
    }

    public function test_a_product_can_follow_the_section_have_its_own_premium_or_none(): void
    {
        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '5']]);
        $bar = $this->bar('1-gram', 1, 'gram');
        $this->assertEquals(35700, $bar->price);
        $this->assertSame('global', $bar->fresh()->premium_mode);

        $bar->fresh()->update(['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => 2]);
        $this->assertEquals(34680, $bar->fresh()->price);

        $bar->fresh()->update(['premium_mode' => 'custom', 'premium_type' => 'fixed', 'premium_value' => 1200, 'premium_unit' => 'piece']);
        $this->assertEquals(35200, $bar->fresh()->price);

        $bar->fresh()->update(['premium_mode' => 'none']);
        $this->assertEquals(34000, $bar->fresh()->price);

        $bar->fresh()->update(['premium_mode' => 'global']);
        $this->assertEquals(35700, $bar->fresh()->price);
    }

    // ------------------------------------------------------------------
    // 2. Silver bars, and gold / silver stay separate
    // ------------------------------------------------------------------

    public function test_silver_bars_have_their_own_premiums_separate_from_gold(): void
    {
        $gold = $this->bar('1-gram', 1, 'gram');
        $silver = $this->product('silver-bars', '1-tola', ['weight' => 1, 'weight_unit' => 'tola', 'brand' => 'PSL']);
        $this->assertEquals(8000, $silver->price);

        $this->save('silver-bars', ['default' => ['type' => 'percent', 'value' => '5']]);
        $this->assertEquals(8400, $silver->fresh()->price);
        $this->assertEquals(34000, $gold->fresh()->price, 'a silver premium does not touch gold');

        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '2']]);
        $this->assertEquals(34680, $gold->fresh()->price);
        $this->assertEquals(8400, $silver->fresh()->price, 'a gold premium does not touch silver');

        // Silver weights and fixed premiums work the same way.
        $this->save('silver-bars', ['default' => ['type' => 'percent', 'value' => '5'], 'weights' => [
            ['key' => MetalPricing::weightKey(self::TOLA), 'mode' => 'custom', 'type' => 'fixed', 'value' => '300', 'unit' => 'piece'],
        ]]);
        $this->assertEquals(8300, $silver->fresh()->price);
    }

    // ------------------------------------------------------------------
    // 3. Gold jewellery: the 24K rule
    // ------------------------------------------------------------------

    public function test_21k_gold_jewellery_pays_the_live_24k_rate_with_no_making_polish_or_wastage(): void
    {
        $this->rates(400000, 8000);
        $ring = $this->product('gold-jewellery', 'rings', ['purity' => '21K', 'weight' => 1, 'weight_unit' => 'tola', 'making_percent' => 8, 'wastage_percent' => 4]);

        $this->assertEquals(400000, $ring->price, '21K, 1 tola = the 24K rate, not reduced to 21/24 and with no making or wastage');
    }

    public function test_the_24k_rule_can_have_a_percentage_or_fixed_premium_and_can_be_switched_off(): void
    {
        $this->rates(400000, 8000);
        $ring = $this->product('gold-jewellery', 'rings', ['purity' => '21K', 'weight' => 1, 'weight_unit' => 'tola', 'making_percent' => 8, 'wastage_percent' => 4]);

        $this->save('gold-jewellery', ['special_enabled' => '1', 'karats' => ['21K'], 'default' => ['type' => 'percent', 'value' => '2']]);
        $this->assertEquals(408000, $ring->fresh()->price);

        $this->save('gold-jewellery', ['special_enabled' => '1', 'karats' => ['21K'], 'default' => ['type' => 'fixed', 'value' => '5000', 'unit' => 'piece']]);
        $this->assertEquals(405000, $ring->fresh()->price);

        // The premium is on top of the 24K-based price, not of anything reduced.
        $half = $this->product('gold-jewellery', 'rings', ['purity' => '21K', 'weight' => 0.5, 'weight_unit' => 'tola']);
        $this->assertEquals(200000 + 5000, (float) $half->price);

        // Switched off: the usual 21K pricing returns (purity factor, making and wastage).
        $this->save('gold-jewellery', ['karats' => ['21K'], 'default' => ['type' => 'percent', 'value' => '0']]);   // special_enabled not sent = off
        $this->assertEqualsWithDelta(400000 * (21 / 24) * 1.12, (float) $ring->fresh()->price, 1);
        $this->assertFalse(MetalPricing::get('gold_jewellery')['special_enabled']);
    }

    public function test_the_rule_only_covers_the_karats_chosen_and_never_uses_the_bar_premium(): void
    {
        $this->rates(400000, 8000);
        $twentyTwo = $this->product('gold-jewellery', 'rings', ['purity' => '22K', 'weight' => 1, 'weight_unit' => 'tola', 'making_percent' => 8, 'wastage_percent' => 4]);
        $twentyOne = $this->product('gold-jewellery', 'rings', ['purity' => '21K', 'weight' => 1, 'weight_unit' => 'tola']);

        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '10']]);   // a big bar premium
        $this->assertEquals(400000, $twentyOne->fresh()->price, 'the bar premium is not used by jewellery');
        $this->assertEqualsWithDelta(400000 * (22 / 24) * 1.12, (float) $twentyTwo->fresh()->price, 1, '22K keeps its purity-based pricing');

        // Add 22K to the rule.
        $this->save('gold-jewellery', ['special_enabled' => '1', 'karats' => ['21K', '22K'], 'default' => ['type' => 'percent', 'value' => '0']]);
        $this->assertEquals(400000, $twentyTwo->fresh()->price);

        // A product can have its own premium, or none, under the rule.
        $this->save('gold-jewellery', ['special_enabled' => '1', 'karats' => ['21K'], 'default' => ['type' => 'percent', 'value' => '3']]);
        $this->assertEquals(412000, $twentyOne->fresh()->price);
        $twentyOne->fresh()->update(['premium_mode' => 'none']);   // (a fresh copy, as the admin form edits one)
        $this->assertEquals(400000, $twentyOne->fresh()->price);
        $twentyOne->fresh()->update(['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => 1]);
        $this->assertEquals(404000, $twentyOne->fresh()->price);

        // The jewellery premium is not used by the bars.
        $bar = $this->bar('1-gram', 1, 'gram');
        $this->assertEquals(round(400000 / self::TOLA * 1.10), (float) $bar->price);
    }

    public function test_fixed_price_gold_jewellery_never_follows_the_rule_or_the_rate(): void
    {
        $this->rates(400000, 8000);
        $fixed = $this->product('gold-jewellery', 'rings', ['purity' => '21K', 'pricing_method' => 'fixed', 'price' => 123456, 'weight' => 1, 'weight_unit' => 'tola']);

        $this->rates(500000, 8000);
        $this->save('gold-jewellery', ['special_enabled' => '1', 'karats' => ['21K'], 'default' => ['type' => 'percent', 'value' => '5']]);
        $this->assertEquals(123456, $fixed->fresh()->price);
    }

    // ------------------------------------------------------------------
    // 4. Silver jewellery
    // ------------------------------------------------------------------

    public function test_fixed_price_silver_jewellery_does_not_move_with_the_silver_rate(): void
    {
        $ring = $this->product('silver-jewellery', 'rings', ['pricing_method' => 'fixed', 'price' => 12500, 'purity' => '925', 'weight' => 10]);

        $this->rates(34000 * self::TOLA, 9500);
        $this->save('silver-jewellery', ['default' => ['type' => 'percent', 'value' => '40'], 'use_purity' => '1']);
        $this->assertEquals(12500, $ring->fresh()->price);

        $ring->fresh()->update(['price' => 13000]);   // the admin changes it whenever needed
        $this->assertEquals(13000, $ring->fresh()->price);
    }

    public function test_live_silver_jewellery_is_the_silver_rate_for_its_weight_plus_a_premium(): void
    {
        $this->rates(34000 * self::TOLA, 8000);
        $perGram = 8000 / self::TOLA;
        $ring = $this->product('silver-jewellery', 'rings', ['purity' => '925', 'weight' => 10, 'weight_unit' => 'gram', 'making_percent' => 40, 'wastage_percent' => 20]);

        // No premium: 10 g x the silver rate x 0.925 (sterling), and the old making / wastage fields are not added.
        $this->assertEquals(round($perGram * 10 * 0.925), (float) $ring->price);

        $this->save('silver-jewellery', ['default' => ['type' => 'percent', 'value' => '60'], 'use_purity' => '1']);
        $this->assertEquals(round($perGram * 10 * 0.925 * 1.6), (float) $ring->fresh()->price);

        $this->save('silver-jewellery', ['default' => ['type' => 'fixed', 'value' => '1500', 'unit' => 'piece'], 'use_purity' => '1']);
        $this->assertEquals(round($perGram * 10 * 0.925 + 1500), (float) $ring->fresh()->price);

        // Purity can be switched off, so the piece is priced at the full silver rate.
        $this->save('silver-jewellery', ['default' => ['type' => 'percent', 'value' => '0']]);
        $this->assertEquals(round($perGram * 10), (float) $ring->fresh()->price);

        // The rate moves: a live piece follows it, a fixed one does not.
        $fixed = $this->product('silver-jewellery', 'rings', ['pricing_method' => 'fixed', 'price' => 7000, 'purity' => '925', 'weight' => 10]);
        $this->rates(34000 * self::TOLA, 10000);
        $this->assertEquals(round(10000 / self::TOLA * 10), (float) $ring->fresh()->price);
        $this->assertEquals(7000, $fixed->fresh()->price);
    }

    // ------------------------------------------------------------------
    // 5. Calculation rules
    // ------------------------------------------------------------------

    public function test_a_premium_is_never_added_twice(): void
    {
        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '5']]);
        $bar = $this->bar('1-gram', 1, 'gram');

        foreach (range(1, 4) as $i) {
            $bar->fresh()->update(['stock' => $i]);                  // saving the product again
            app(ProductPricing::class)->repriceAll();       // and re-pricing everything again
            $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '5']]);   // and re-saving the same settings
        }

        $this->assertEquals(35700, $bar->fresh()->price);
        $b = app(ProductPricing::class)->breakdown($bar->fresh());
        $this->assertEqualsWithDelta(34000, $b['base'], 0.001);
        $this->assertEqualsWithDelta(1700, $b['premium'], 0.001);
        $this->assertEquals(35700, $b['final']);
    }

    public function test_the_final_price_is_rounded_once_for_awkward_weights(): void
    {
        $this->rates(406633, 8000);
        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '0.336175']]);

        foreach ([['1-ounce', 1, 'oz', 31.1035], ['half-tola', 0.5, 'tola', 5.8319], ['2-5-grams', 2.5, 'gram', 2.5], ['1-tola', 1, 'tola', 11.6638]] as [$size, $weight, $unit, $grams]) {
            $bar = $this->bar($size, $weight, $unit);
            $expected = round(406633 / self::TOLA * $grams * (1 + 0.336175 / 100));
            $this->assertEqualsWithDelta($expected, (float) $bar->price, 0.5001, $size);
            $this->assertSame((float) round($bar->price), (float) $bar->price, 'a whole rupee');
        }
        $this->assertEqualsWithDelta(408000, (float) Product::where('weight_unit', 'tola')->where('weight', 1)->value('price'), 0.5);   // the 1 tola reference price
    }

    // ------------------------------------------------------------------
    // 6. Cart, checkout and orders
    // ------------------------------------------------------------------

    public function test_cart_checkout_and_orders_use_the_same_price_and_old_orders_never_change(): void
    {
        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '5']]);
        $bar = $this->bar('1-gram', 1, 'gram', ['slug' => 'priced-bar-x', 'packaging_fee' => 0]);
        $this->rates(400000, 8000);
        $ring = $this->product('gold-jewellery', 'rings', ['slug' => 'priced-ring-x', 'purity' => '21K', 'weight' => 1, 'weight_unit' => 'tola']);

        $customer = User::create(['name' => 'C', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $this->actingAs($customer);
        $this->post('/cart/add/priced-bar-x', ['qty' => 2]);
        $this->post('/cart/add/priced-ring-x', ['qty' => 1]);

        $barPrice = (float) $bar->fresh()->price;
        $this->assertEquals(round(400000 / self::TOLA * 1.05), $barPrice);
        $this->assertEquals(400000, (float) $ring->fresh()->price);

        $summary = app(CartService::class)->summary();
        $this->assertEquals($barPrice * 2 + 400000, $summary['subtotal']);
        $this->get('/cart')->assertOk()->assertSee(price_format($barPrice))->assertSee(price_format(400000));
        $this->get('/product/priced-ring-x')->assertOk()->assertSee(price_format(400000));

        // Place the order, then change the premium and the rate: the order keeps what was charged.
        \App\Models\BankAccount::create(['type' => 'bank', 'bank_name' => 'Test Bank', 'account_name' => 'Store', 'account_number' => '123']);
        $this->post('/checkout', ['ship_name' => 'C', 'ship_phone' => '0300 1234567', 'ship_address' => 'Street 1', 'ship_city' => 'Lahore', 'ship_country' => 'Pakistan', 'payment_method' => 'cod'])->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $item = $order->items->firstWhere('product_name', $bar->name);
        $this->assertEquals($barPrice, (float) $item->price);

        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '20']]);
        $this->rates(500000, 8000);
        $this->assertNotEquals($barPrice, (float) $bar->fresh()->price, 'the shop price moved');
        $this->assertEquals($barPrice, (float) $order->fresh()->items->firstWhere('product_name', $bar->name)->price, 'the order did not');
        $this->assertEquals((float) $order->total, (float) $order->fresh()->total);
    }

    // ------------------------------------------------------------------
    // 7. The dashboard
    // ------------------------------------------------------------------

    public function test_the_dashboard_has_a_tab_per_section_and_shows_the_workings(): void
    {
        $this->bar('1-gram', 1, 'gram');
        $this->actingAs($this->admin());

        $this->get('/admin')->assertOk()->assertSee('Metal pricing');
        foreach (['gold-bars' => 'Premium for each weight', 'silver-bars' => 'Premium for each weight', 'gold-jewellery' => 'The 24K rule', 'silver-jewellery' => 'Live silver rate'] as $tab => $text) {
            $this->get('/admin/pricing?tab='.$tab)->assertOk()->assertSee('Metal Pricing &amp; Premium', false)->assertSee($text)->assertSee('Default premium');
        }
        $html = $this->get('/admin/pricing?tab=gold-bars')->getContent();
        $this->assertStringContainsString('Rate in use:', $html);
        $this->assertStringContainsString('Metal value', $html);
        $this->assertStringContainsString('Final price', $html);
        $this->get('/admin/pricing?tab=nonsense')->assertOk();   // falls back to the first tab
    }

    public function test_the_preview_works_out_unsaved_settings_with_the_same_engine(): void
    {
        $bar = $this->bar('1-gram', 1, 'gram');
        $this->actingAs($this->admin());

        $json = $this->post('/admin/pricing/preview', ['tab' => 'gold-bars', 'default' => ['type' => 'percent', 'value' => '5']])->assertOk()->json();
        $row = collect($json['rows'])->firstWhere('id', $bar->id);
        $this->assertEquals(34000, $row['base']);
        $this->assertEquals(1700, $row['premium']);
        $this->assertEquals(35700, $row['final']);
        $this->assertEquals(35700, $json['tiers'][0]['final']);

        $this->assertEquals(34000, $bar->fresh()->price, 'a preview saves nothing');
        $this->assertSame(0.0, MetalPricing::get('gold_bars')['default']['value']);

        // After saving, the real price is exactly what the preview said.
        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '5']]);
        $this->assertEquals($row['final'], $bar->fresh()->price);
    }

    public function test_the_settings_are_validated_and_only_admins_can_use_the_page(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/pricing/gold-bars', ['default' => ['type' => 'percent', 'value' => '-2']])->assertSessionHasErrors('default.value');
        $this->post('/admin/pricing/gold-bars', ['default' => ['type' => 'percent', 'value' => 'abc']])->assertSessionHasErrors('default.value');
        $this->post('/admin/pricing/gold-bars', ['default' => ['type' => 'percent', 'value' => '1500']])->assertSessionHasErrors();
        $this->post('/admin/pricing/gold-bars', ['default' => ['type' => 'bonus', 'value' => '2']])->assertSessionHasErrors('default.type');
        $this->post('/admin/pricing/gold-bars', ['default' => ['type' => 'fixed', 'value' => '999999999', 'unit' => 'piece']])->assertSessionHasErrors('default.value');
        $this->post('/admin/pricing/gold-bars', ['default' => ['type' => 'fixed', 'value' => '5', 'unit' => 'ounce']])->assertSessionHasErrors('default.unit');
        $this->post('/admin/pricing/gold-bars', ['default' => ['type' => 'percent', 'value' => '2'], 'weights' => [['key' => 'abc', 'mode' => 'custom', 'type' => 'percent', 'value' => '1']]])->assertSessionHasErrors('weights.0.key');
        $this->post('/admin/pricing/gold-jewellery', ['default' => ['type' => 'percent', 'value' => '0'], 'karats' => ['20K']])->assertSessionHasErrors('karats.0');
        $this->post('/admin/pricing/nonsense', ['default' => ['type' => 'percent', 'value' => '1']])->assertNotFound();
        $this->assertSame(0.0, MetalPricing::get('gold_bars')['default']['value'], 'nothing invalid was saved');

        // Product form validation for its own premium.
        $bar = $this->bar('1-gram', 1, 'gram');
        $put = fn (array $over) => $this->put('/admin/products/'.$bar->slug, $over + ['name' => $bar->name, 'category_id' => $bar->category_id, 'metal' => 'Gold', 'purity' => '24K', 'weight' => 1, 'weight_unit' => 'gram', 'pricing_method' => 'live', 'stock' => 5, 'is_active' => 1]);
        $put(['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => '-1'])->assertSessionHasErrors('premium_value');
        $put(['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => '1200'])->assertSessionHasErrors('premium_value');
        $put(['premium_mode' => 'custom', 'premium_type' => 'fixed', 'premium_value' => '750', 'premium_unit' => 'gram'])->assertSessionHasNoErrors();
        $this->assertEquals(34000 + 750, (float) $bar->fresh()->price);

        auth()->logout();
        $this->get('/admin/pricing')->assertRedirect(route('login'));
        $customer = User::create(['name' => 'C', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $this->actingAs($customer)->get('/admin/pricing')->assertForbidden();
        $this->post('/admin/pricing/gold-bars', ['default' => ['type' => 'percent', 'value' => '9']])->assertForbidden();
        $this->post('/admin/pricing/preview', ['tab' => 'gold-bars'])->assertForbidden();
    }

    public function test_the_product_form_has_the_premium_controls_and_shows_the_workings(): void
    {
        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '5']]);
        $bar = $this->bar('1-gram', 1, 'gram');

        $this->get('/admin/products/'.$bar->slug.'/edit')->assertOk()
            ->assertSee('name="premium_mode"', false)->assertSee('name="premium_type"', false)->assertSee('name="premium_value"', false)->assertSee('name="premium_unit"', false)
            ->assertSee('Base metal value')->assertSee('Premium Rs. 1,700')->assertSee('5%')->assertSee('section premium')->assertSee('Final price: Rs. 35,700');

        $ring = $this->product('gold-jewellery', 'rings', ['purity' => '21K', 'weight' => 1, 'weight_unit' => 'tola']);
        $this->get('/admin/products/'.$ring->slug.'/edit')->assertOk()->assertSee('24K rule');
    }

    // ------------------------------------------------------------------
    // 8. Existing data is converted without changing any price
    // ------------------------------------------------------------------

    public function test_the_migration_keeps_every_existing_price_and_only_the_24k_rule_changes_21k_jewellery(): void
    {
        $this->rates(400000, 8000);

        // Build the "before" world: old-style products and the old settings, with no new-style configuration.
        $products = [
            'bar' => $this->bar('1-gram', 1, 'gram', ['uses_common_premium' => true]),
            'bar_own' => $this->bar('5-grams', 5, 'gram', ['uses_common_premium' => true, 'premium_override' => 1.5]),
            'bar_plain' => $this->bar('10-grams', 10, 'gram', ['uses_common_premium' => false, 'premium_percent' => 4]),
            'silver_psl' => $this->product('silver-bars', '1-tola', ['weight' => 1, 'weight_unit' => 'tola', 'brand' => 'PSL', 'uses_common_premium' => true]),
            'silver_kbe' => $this->product('silver-bars', '5-tola', ['weight' => 5, 'weight_unit' => 'tola', 'brand' => 'KBE', 'uses_common_premium' => true]),
            'silver_ring' => $this->product('silver-jewellery', 'rings', ['purity' => '925', 'weight' => 10, 'making_percent' => 40, 'wastage_percent' => 20]),
            'silver_ring_odd' => $this->product('silver-jewellery', 'rings', ['purity' => '925', 'weight' => 10, 'making_percent' => 30, 'wastage_percent' => 10, 'premium_percent' => 5]),
            'ring22' => $this->product('gold-jewellery', 'rings', ['purity' => '22K', 'weight' => 5, 'making_percent' => 8, 'wastage_percent' => 4, 'premium_percent' => 3]),
        ];
        Setting::set('ary_bar_premium_percent', '0.5');
        Setting::set('silver_bar_premium_psl', '5');
        Setting::set('silver_bar_premium_kbe', '2');
        Setting::where('key', 'like', 'metal_pricing_%')->delete();
        Product::query()->update(['premium_mode' => 'global', 'premium_type' => 'percent', 'premium_value' => 0, 'premium_unit' => 'piece']);
        Setting::flushCache();

        $perGram = 400000 / self::TOLA;
        $legacy = [   // what each used to cost
            'bar' => $perGram * 1 * 1.005,
            'bar_own' => $perGram * 5 * 1.015,
            'bar_plain' => $perGram * 10 * 1.04,
            'silver_psl' => 8000 * 1.05,
            'silver_kbe' => 8000 * 5 * 1.02,
            'silver_ring' => 8000 / self::TOLA * 10 * 0.925 * 1.6,
            'silver_ring_odd' => 8000 / self::TOLA * 10 * 0.925 * 1.45,
            'ring22' => $perGram * 5 * (22 / 24) * 1.15,
        ];

        (require database_path('migrations/2026_12_24_000001_add_metal_pricing_to_products.php'))->up();
        Setting::flushCache();
        app(ProductPricing::class)->repriceAll();

        foreach ($legacy as $key => $expected) {
            $this->assertEqualsWithDelta(round($expected), (float) $products[$key]->fresh()->price, 0.51, $key);
        }

        $this->assertSame(0.5, MetalPricing::get('gold_bars')['default']['value']);
        $this->assertSame(5.0, MetalPricing::get('silver_bars')['default']['value'] + 0.0);   // the most common brand premium
        $this->assertSame(60.0, MetalPricing::get('silver_jewellery')['default']['value']);
        $this->assertTrue(MetalPricing::get('gold_jewellery')['special_enabled']);
        $this->assertSame(['21K'], MetalPricing::get('gold_jewellery')['karats']);
        $this->assertSame('global', $products['bar']->fresh()->premium_mode);
        $this->assertSame('custom', $products['bar_own']->fresh()->premium_mode);
        $this->assertSame('custom', $products['silver_kbe']->fresh()->premium_mode);   // 2% is not the 5% default
        $this->assertSame('global', $products['silver_ring']->fresh()->premium_mode);
        $this->assertSame('custom', $products['silver_ring_odd']->fresh()->premium_mode);

        // Running it again changes nothing.
        $before = Product::pluck('premium_mode', 'id')->all();
        (require database_path('migrations/2026_12_24_000001_add_metal_pricing_to_products.php'))->up();
        $this->assertSame($before, Product::pluck('premium_mode', 'id')->all());
    }

    // ------------------------------------------------------------------
    // 9. Things found in review
    // ------------------------------------------------------------------

    public function test_a_weight_line_is_worked_out_from_an_active_bar_that_follows_the_premium(): void
    {
        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '5']]);
        // A hidden old bar with its own premium sorts first by name, but must not stand in for the weight.
        $this->bar('1-gram', 1, 'gram', ['name' => 'AAA old bar', 'slug' => 'aaa-old-bar', 'is_active' => false, 'premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => 30]);
        $this->bar('1-gram', 1, 'gram', ['name' => 'BBB own premium', 'slug' => 'bbb-own', 'premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => 1]);
        $real = $this->bar('1-gram', 1, 'gram', ['name' => 'ZZZ real bar', 'slug' => 'zzz-real']);

        $json = $this->post('/admin/pricing/preview', ['tab' => 'gold-bars', 'default' => ['type' => 'percent', 'value' => '5']])->assertOk()->json();
        $line = collect($json['tiers'])->firstWhere('key', '1');   // the 1 gram line (the catalogue's own bars share the page)
        $this->assertNotNull($line);
        $this->assertEquals(35700, $line['final']);
        $this->assertEquals(1700, $line['premium']);
        $this->assertSame('default', $line['source']);
        $this->assertEquals(35700, $real->fresh()->price);
    }

    public function test_weight_premiums_are_bounded_and_the_error_names_the_weight_row(): void
    {
        $this->bar('1-gram', 1, 'gram');
        $row = fn (string $type, string $value) => ['default' => ['type' => 'percent', 'value' => '1'], 'weights' => [['key' => '1', 'mode' => 'custom', 'type' => $type, 'value' => $value, 'unit' => 'piece']]];

        $this->save('gold-bars', $row('fixed', '99999999999'))->assertSessionHasErrors('weights.0.value');
        $this->save('gold-bars', $row('percent', '5000'))->assertSessionHasErrors('weights.0.value');
        $this->assertSame([], MetalPricing::get('gold_bars')['weights'], 'nothing was saved');
        $this->save('gold-bars', $row('fixed', '2500'))->assertSessionHasNoErrors();
        $this->assertEquals(36500, (float) Product::where('weight', 1)->where('weight_unit', 'gram')->value('price'));
    }

    public function test_the_24k_rule_needs_a_karat_unless_it_is_switched_off(): void
    {
        $this->save('gold-jewellery', ['special_enabled' => '1', 'default' => ['type' => 'percent', 'value' => '0']])->assertSessionHasErrors('karats');
        $this->assertSame(['21K'], MetalPricing::get('gold_jewellery')['karats'], 'the old setting is kept');

        $this->save('gold-jewellery', ['default' => ['type' => 'percent', 'value' => '0']])->assertSessionHasNoErrors();   // rule off, no karat needed
        $this->assertFalse(MetalPricing::get('gold_jewellery')['special_enabled']);
    }

    public function test_updating_a_product_without_the_premium_fields_keeps_its_premium(): void
    {
        $this->save('gold-bars', ['default' => ['type' => 'percent', 'value' => '5']]);
        $bar = $this->bar('1-gram', 1, 'gram', ['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => 2]);
        $this->assertEquals(34680, $bar->fresh()->price);

        // A request that does not send the premium fields (not the product form) leaves the premium alone.
        $this->put('/admin/products/'.$bar->slug, ['name' => $bar->name, 'category_id' => $bar->category_id, 'metal' => 'Gold', 'purity' => '24K', 'weight' => 1, 'weight_unit' => 'gram', 'pricing_method' => 'live', 'stock' => 9, 'is_active' => 1])->assertSessionHasNoErrors();
        $bar = $bar->fresh();
        $this->assertSame('custom', $bar->premium_mode);
        $this->assertEquals(2, $bar->premium_value);
        $this->assertSame(9, $bar->stock);
        $this->assertEquals(34680, $bar->price);

        // The product form, which does send them, can still change it.
        $this->put('/admin/products/'.$bar->slug, ['premium_mode' => 'global', 'name' => $bar->name, 'category_id' => $bar->category_id, 'metal' => 'Gold', 'purity' => '24K', 'weight' => 1, 'weight_unit' => 'gram', 'pricing_method' => 'live', 'stock' => 9, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertEquals(35700, $bar->fresh()->price);
    }
}