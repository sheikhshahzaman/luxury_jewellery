<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use App\Services\Offers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The five offers on the Offers page: SILVER5000, SILVER6, GOLD3, GOLDPACK40 and SILVER10. Every one needs its code. */
class OfferCouponsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    protected function category(string $group, string $slug): Category
    {
        return Category::where('slug', $slug)->whereHas('parent', fn ($q) => $q->where('slug', $group))->firstOrFail();
    }

    protected function product(string $group, string $slug, float $price, array $attributes = []): Product
    {
        static $n = 0;
        $n++;

        return Product::create($attributes + [
            'category_id' => $this->category($group, $slug)->id,
            'name' => "Offer Piece {$n}", 'slug' => "offer-piece-{$n}", 'price' => $price, 'stock' => 50, 'is_active' => true,
        ]);
    }

    protected function silver(float $price): Product
    {
        return $this->product('silver-jewellery', 'sets', $price, ['metal' => 'Silver', 'purity' => '925', 'weight' => 20, 'weight_unit' => 'gram']);
    }

    protected function gold(float $price, float $tola = 1): Product
    {
        return $this->product('gold-jewellery', 'sets', $price, ['metal' => 'Gold', 'purity' => '22K', 'weight' => $tola, 'weight_unit' => 'tola']);
    }

    protected function goldBar(float $price = 10000): Product
    {
        return $this->product('gold-bars', '1-gram', $price, ['metal' => 'Gold', 'purity' => '24K', 'weight' => 1, 'weight_unit' => 'gram']);
    }

    protected function silverBar(float $price = 10000): Product
    {
        return $this->product('silver-bars', '1-tola', $price, ['metal' => 'Silver', 'purity' => '999', 'weight' => 1, 'weight_unit' => 'gram']);
    }

    protected function lines(array $specs): Collection
    {
        return collect($specs)->values()->map(fn ($s, $i) => [
            'key' => "p{$i}", 'product' => $s[0]->load('category.parent'), 'qty' => $s[1],
            'line_total' => round($s[0]->current_price * $s[1], 2),
        ]);
    }

    /** The result of a cart [[product, qty], …] with the given coupon code entered. */
    protected function evaluate(array $specs, ?string $code = null): array
    {
        return app(Offers::class)->evaluate($this->lines($specs), $code ? Coupon::where('code', $code)->firstOrFail() : null);
    }

    /** The coupon's own validation message for the cart, or null when it can be applied. */
    protected function error(string $code, array $specs): ?string
    {
        $items = $this->lines($specs);

        return Coupon::where('code', $code)->firstOrFail()->validationError((float) $items->sum('line_total'), $items, null);
    }

    protected function customer(): User
    {
        return User::create(['name' => 'Customer', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
    }

    // ------------------------------------------------------------------
    // The five coupons exist and nothing is automatic
    // ------------------------------------------------------------------

    public function test_the_five_offer_coupons_are_configured_as_specified(): void
    {
        $expected = [
            'SILVER5000' => ['fixed', 5000, 65000, null, null, 'silver-jewellery'],
            'SILVER6' => ['percent', 6, 100000, null, null, 'silver-jewellery'],
            'GOLD3' => ['percent', 3, null, null, 5.0, 'gold-jewellery'],
            'GOLDPACK40' => ['packaging_percent', 40, null, 5, null, 'gold-bars'],
            'SILVER10' => ['percent', 10, 1000000, null, null, 'silver-jewellery'],
        ];

        foreach ($expected as $code => [$type, $value, $min, $qty, $tola, $group]) {
            $coupon = Coupon::where('code', $code)->firstOrFail();
            $this->assertSame($type, $coupon->type, $code);
            $this->assertEquals($value, (float) $coupon->value, $code);
            $this->assertEquals($min, $coupon->min_order === null ? null : (float) $coupon->min_order, $code);
            $this->assertSame($qty, $coupon->min_qty, $code);
            $this->assertSame($tola, $coupon->min_item_tola, $code);
            $this->assertSame([Category::whereNull('parent_id')->where('slug', $group)->value('id')], $coupon->category_ids, $code);
            $this->assertTrue($coupon->is_active && $coupon->is_public, $code);
        }
    }

    public function test_there_are_no_automatic_discounts_without_a_code(): void
    {
        $big = $this->evaluate([[$this->silver(500000), 1], [$this->gold(900000, 6), 1], [$this->goldBar(), 6]]);

        $this->assertSame(0.0, $big['offer_discount']);
        $this->assertSame([], $big['offers']);
        $this->assertSame(0.0, $big['coupon_discount']);
        $this->assertSame(0.0, $big['packaging']['discount']);
    }

    public function test_the_offers_page_shows_all_five_offers_with_codes_and_copy_buttons(): void
    {
        $page = $this->get('/offers')->assertOk();

        foreach ([
            'Rs. 5,000 OFF', 'Minimum purchase: Rs. 65,000 of Silver Jewellery', 'SILVER5000',
            '6% OFF', 'Minimum purchase: Rs. 100,000 of Silver Jewellery', 'SILVER6',
            'On qualifying 5 Tola Gold Jewellery', 'GOLD3',
            '40% OFF Packaging', 'When you buy 5 or more Gold Bars', 'GOLDPACK40',
            '10% OFF', 'Minimum purchase: Rs. 1,000,000 of Silver Jewellery', 'SILVER10',
        ] as $text) {
            $page->assertSee($text, false);
        }
        $page->assertDontSee('No code needed');
        $this->assertSame(5, substr_count($page->getContent(), 'class="offer-copy"'));
    }

    // ------------------------------------------------------------------
    // SILVER5000 / SILVER6 / SILVER10: silver jewellery only, minimum counts silver jewellery only
    // ------------------------------------------------------------------

    public function test_silver5000_needs_65000_of_silver_jewellery_and_takes_5000_off(): void
    {
        $this->assertNull($this->error('SILVER5000', [[$this->silver(65000), 1]]));
        $result = $this->evaluate([[$this->silver(70000), 1]], 'SILVER5000');
        $this->assertTrue($result['coupon_applied']);
        $this->assertSame(5000.0, $result['coupon_discount']);

        $this->assertStringContainsString('at least Rs. 65,000 of Silver Jewellery', (string) $this->error('SILVER5000', [[$this->silver(64999), 1]]));
    }

    public function test_excluded_categories_neither_get_the_discount_nor_count_towards_the_minimum(): void
    {
        $silver = $this->silver(40000);

        // 40,000 of silver plus a lot of everything else is still below 65,000 of silver jewellery.
        $mixed = [[$silver, 1], [$this->gold(200000, 6), 1], [$this->goldBar(), 3], [$this->silverBar(90000), 1]];
        $this->assertStringContainsString('you have Rs. 40,000', (string) $this->error('SILVER5000', $mixed));
        $this->assertNotNull($this->error('SILVER6', $mixed));
        $this->assertNotNull($this->error('SILVER10', $mixed));

        // Gold jewellery, gold bars and silver bars alone: the silver coupons do not apply at all.
        $this->assertSame('This coupon does not apply to the items in your cart.', $this->error('SILVER6', [[$this->gold(500000, 6), 1]]));
        $this->assertSame('This coupon does not apply to the items in your cart.', $this->error('SILVER6', [[$this->silverBar(500000), 1]]));
        $this->assertSame('This coupon does not apply to the items in your cart.', $this->error('SILVER6', [[$this->goldBar(500000), 1]]));
    }

    public function test_silver6_discounts_only_the_silver_jewellery_in_a_mixed_cart(): void
    {
        $cart = [[$this->silver(100000), 1], [$this->gold(300000, 6), 1], [$this->silverBar(50000), 1], [$this->goldBar(20000), 1]];

        $this->assertNull($this->error('SILVER6', $cart));
        $result = $this->evaluate($cart, 'SILVER6');
        $this->assertSame(6000.0, $result['coupon_discount']); // 6% of the silver jewellery only, not of 470,000

        $this->assertNotNull($this->error('SILVER6', [[$this->silver(99999), 1], [$this->gold(300000, 6), 1]]));
    }

    public function test_silver10_needs_one_million_of_silver_jewellery(): void
    {
        $this->assertNotNull($this->error('SILVER10', [[$this->silver(999999), 1], [$this->gold(900000, 6), 1]]));
        $this->assertNull($this->error('SILVER10', [[$this->silver(1000000), 1]]));
        $this->assertSame(100000.0, $this->evaluate([[$this->silver(1000000), 1], [$this->gold(900000, 6), 1]], 'SILVER10')['coupon_discount']);
    }

    // ------------------------------------------------------------------
    // GOLD3: 5 tola gold jewellery only
    // ------------------------------------------------------------------

    public function test_gold3_applies_only_to_gold_jewellery_of_five_tola_or_more(): void
    {
        $five = $this->gold(300000, 5);
        $this->assertNull($this->error('GOLD3', [[$five, 1]]));
        $this->assertSame(9000.0, $this->evaluate([[$five, 1]], 'GOLD3')['coupon_discount']);

        // A lighter piece does not qualify, so there is nothing for the coupon to take off.
        $this->assertStringContainsString('5 tola or more', (string) $this->error('GOLD3', [[$this->gold(300000, 4.9), 1]]));

        // Mixed cart: 3% of the 5 tola piece only. The 2 tola piece, silver, bars and silver bars are untouched.
        $mixed = [[$five, 1], [$this->gold(100000, 2), 1], [$this->silver(200000), 1], [$this->goldBar(50000), 1], [$this->silverBar(50000), 1]];
        $this->assertSame(9000.0, $this->evaluate($mixed, 'GOLD3')['coupon_discount']);

        // Silver, gold bars and silver bars alone: not applicable.
        $this->assertNotNull($this->error('GOLD3', [[$this->silver(900000), 1], [$this->goldBar(900000), 1], [$this->silverBar(900000), 1]]));
    }

    // ------------------------------------------------------------------
    // GOLDPACK40: 40% off packaging, only with 5+ gold bars, never the bar price
    // ------------------------------------------------------------------

    public function test_goldpack40_takes_40_percent_off_the_packaging_of_five_or_more_gold_bars(): void
    {
        $bar = $this->goldBar(10000);

        $this->assertStringContainsString('at least 5 eligible Gold Bars', (string) $this->error('GOLDPACK40', [[$bar, 4]]));
        $this->assertNull($this->error('GOLDPACK40', [[$bar, 5]]));

        $result = $this->evaluate([[$bar, 5]], 'GOLDPACK40');
        $this->assertTrue($result['coupon_applied']);
        $this->assertSame(0.0, $result['coupon_discount']);           // never a discount on the bars themselves
        $this->assertSame(50000.0, $result['subtotal']);
        $this->assertSame(17500.0, $result['packaging']['fee']);      // 5 × 3,500
        $this->assertSame(7000.0, $result['packaging']['discount']);  // 40% of the packaging
        $this->assertSame(10500.0, $result['packaging']['net']);
    }

    public function test_goldpack40_ignores_silver_bars_jewellery_and_bars_without_packaging(): void
    {
        $bar = $this->goldBar(10000);

        // Silver bars and jewellery do not count towards the 5 bars, and their packaging is not discounted.
        $this->assertNotNull($this->error('GOLDPACK40', [[$bar, 3], [$this->silverBar(), 5], [$this->silver(90000), 1]]));
        $result = $this->evaluate([[$bar, 5], [$this->silverBar(), 2], [$this->silver(90000), 1]], 'GOLDPACK40');
        $this->assertSame(7000.0, $result['packaging']['discount']);   // gold bars only: 40% of 17,500, not of the silver bars' 7,000

        // A gold bar with no packaging charge (the 10 tola and 1 kg) has nothing to discount.
        $free = $this->product('gold-bars', '1-gram', 10000, ['metal' => 'Gold', 'purity' => '24K', 'weight' => 1, 'weight_unit' => 'gram', 'packaging_fee' => 0]);
        $this->assertStringContainsString('carries a packaging charge', (string) $this->error('GOLDPACK40', [[$free, 5]]));
        $mixedFees = $this->evaluate([[$bar, 3], [$free, 2]], 'GOLDPACK40');
        $this->assertSame(10500.0, $mixedFees['packaging']['fee']);   // only the 3 charged bars
        $this->assertSame(4200.0, $mixedFees['packaging']['discount']);
    }

    // ------------------------------------------------------------------
    // One discount only
    // ------------------------------------------------------------------

    public function test_only_one_coupon_applies_and_the_best_offer_is_flagged_in_the_cart(): void
    {
        $this->actingAs($this->customer());
        $silver = $this->silver(150000);
        $this->post('/cart/add/'.$silver->slug, ['qty' => 1]);

        // Two offers qualify: SILVER5000 saves 5,000 and SILVER6 saves 9,000.
        $offers = collect(app(CartService::class)->couponOffers())->keyBy(fn ($o) => $o['coupon']->code);
        $this->assertTrue($offers['SILVER6']['best']);
        $this->assertFalse($offers['SILVER5000']['best']);
        $this->assertSame(9000.0, $offers['SILVER6']['benefit']);
        $this->assertArrayNotHasKey('GOLD3', $offers->all());        // irrelevant offers are not listed
        $this->assertArrayNotHasKey('GOLDPACK40', $offers->all());

        // Only one coupon can be applied at a time: the latest replaces the earlier one.
        $this->post('/coupon/apply', ['code' => 'SILVER5000'])->assertSessionHas('success');
        $this->post('/coupon/apply', ['code' => 'SILVER6'])->assertSessionHas('success');
        $this->assertSame(9000.0, app(CartService::class)->discount());
    }

    // ------------------------------------------------------------------
    // Cart page messages
    // ------------------------------------------------------------------

    public function test_the_cart_shows_the_offer_the_cart_qualifies_for_with_copy_apply_and_offers_link(): void
    {
        $this->actingAs($this->customer());
        $this->post('/cart/add/'.$this->silver(70000)->slug, ['qty' => 1]);

        $this->get('/cart')->assertOk()
            ->assertSee('Check Your Available Coupons')
            ->assertSee('Rs. 5,000 OFF')
            ->assertSee('Minimum purchase: Rs. 65,000 of Silver Jewellery')
            ->assertSee('Applies to Silver Jewellery only')
            ->assertSee('data-code="SILVER5000"', false)
            ->assertSee('Apply coupon')
            ->assertSee('href="'.route('page.offers').'"', false)
            ->assertSee('View all offers')
            ->assertDontSee('GOLD3')
            ->assertDontSee('GOLDPACK40');
    }

    public function test_the_cart_says_how_much_more_silver_to_add(): void
    {
        $this->actingAs($this->customer());
        $this->post('/cart/add/'.$this->silver(40000)->slug, ['qty' => 1]);
        $this->post('/cart/add/'.$this->gold(500000, 6)->slug, ['qty' => 1]);   // gold does not count towards silver offers

        $this->get('/cart')->assertOk()
            ->assertSee('SILVER5000')
            ->assertSee('Add Rs. 25,000 more of Silver Jewellery to unlock this offer.')
            ->assertSee('Add Rs. 60,000 more of Silver Jewellery to unlock this offer.')   // SILVER6 needs 100,000
            ->assertSee('GOLD3');
    }

    public function test_a_gold_bar_cart_shows_the_packaging_offer_and_updates_with_the_quantity(): void
    {
        $this->actingAs($this->customer());
        $bar = $this->goldBar(10000);
        $this->post('/cart/add/'.$bar->slug, ['qty' => 3]);

        $this->get('/cart')->assertOk()
            ->assertSee('GOLDPACK40')
            ->assertSee('40% OFF Packaging')
            ->assertSee('Add 2 more eligible Gold Bars to unlock this offer.')
            ->assertDontSee('SILVER6');

        $this->post('/cart/update/p'.$bar->id, ['qty' => 5]);
        $this->get('/cart')->assertOk()->assertSee('You qualify')->assertDontSee('to unlock this offer');

        $this->post('/coupon/apply', ['code' => 'goldpack40'])->assertSessionHas('success');
        $this->get('/cart')->assertOk()->assertSee('Applied ✓', false)->assertSee('Coupon GOLDPACK40')->assertSee('Rs. 60,500'); // 50,000 + 17,500 − 7,000; 17,500 − 7,000

        $this->post('/cart/remove/p'.$bar->id);
        $this->get('/cart')->assertOk()->assertDontSee('Check Your Available Coupons'); // the cart is empty now
    }

    public function test_an_ineligible_coupon_is_refused_with_a_clear_message(): void
    {
        $this->actingAs($this->customer());
        $this->post('/cart/add/'.$this->silver(50000)->slug, ['qty' => 1]);

        $this->post('/coupon/apply', ['code' => 'SILVER6'])
            ->assertSessionHas('error', 'This coupon needs at least Rs. 100,000 of Silver Jewellery in your cart (you have Rs. 50,000).');
        $this->post('/coupon/apply', ['code' => 'NOPE'])->assertSessionHas('error', 'That coupon code is not valid.');
        $this->post('/coupon/apply', ['code' => 'GOLD3'])->assertSessionHas('error', 'This coupon applies only to Gold Jewellery of 5 tola or more.');

        Coupon::where('code', 'SILVER5000')->update(['expires_at' => now()->subDay()]);
        $this->post('/coupon/apply', ['code' => 'SILVER5000'])->assertSessionHas('error', 'This coupon has expired.');
    }

    // ------------------------------------------------------------------
    // Checkout: validated on the server
    // ------------------------------------------------------------------

    public function test_checkout_applies_the_coupon_on_the_server_and_stores_it_on_the_order(): void
    {
        Storage::fake('local');
        $this->actingAs($this->customer());
        $bank = BankAccount::create(['bank_name' => 'Test Bank', 'account_name' => 'Store', 'account_number' => '123456']);
        $this->post('/cart/add/'.$this->silver(80000)->slug, ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'SILVER5000'])->assertSessionHas('success');

        $this->post('/checkout', [
            'ship_name' => 'Customer', 'ship_phone' => '0300 1234567', 'ship_address' => 'Street 1', 'ship_city' => 'Lahore', 'ship_country' => 'Pakistan',
            'payment_method' => 'bank', 'bank_account_id' => $bank->id, 'payment_reference' => 'TRX-1', 'payer_name' => 'Customer',
            'payment_screenshot' => UploadedFile::fake()->image('r.png', 600, 400),
        ])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertSame('SILVER5000', $order->coupon_code);
        $this->assertEquals(80000, $order->subtotal);
        $this->assertEquals(5000, $order->discount);
        $this->assertEquals(75000, $order->total);
        $this->assertSame(1, Coupon::where('code', 'SILVER5000')->value('used_count'));
    }

    public function test_checkout_for_gold_bars_takes_the_packaging_discount_only(): void
    {
        Storage::fake('local');
        $this->actingAs($this->customer());
        $bank = BankAccount::create(['bank_name' => 'Test Bank', 'account_name' => 'Store', 'account_number' => '123456']);
        $bar = $this->goldBar(10000);
        $this->post('/cart/add/'.$bar->slug, ['qty' => 5]);
        $this->post('/coupon/apply', ['code' => 'GOLDPACK40'])->assertSessionHas('success');

        $this->post('/checkout', [
            'ship_name' => 'Customer', 'ship_phone' => '0300 1234567', 'ship_address' => 'Street 1', 'ship_city' => 'Lahore', 'ship_country' => 'Pakistan',
            'payment_method' => 'bank', 'bank_account_id' => $bank->id, 'payment_reference' => 'TRX-1', 'payer_name' => 'Customer',
            'payment_screenshot' => UploadedFile::fake()->image('r.png', 600, 400),
        ])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertSame('GOLDPACK40', $order->coupon_code);
        $this->assertEquals(50000, $order->subtotal);            // the bars, unchanged
        $this->assertEquals(0, $order->discount);
        $this->assertEquals(17500, $order->packaging_fee);
        $this->assertEquals(7000, $order->packaging_discount);
        $this->assertEquals(60500, $order->total);               // 50,000 + 17,500 − 7,000
        $this->assertEquals(10000, $order->items->first()->price);
    }

    public function test_a_coupon_that_stops_qualifying_is_dropped_from_the_cart(): void
    {
        $this->actingAs($this->customer());
        $silver = $this->silver(70000);
        $this->post('/cart/add/'.$silver->slug, ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'SILVER5000'])->assertSessionHas('success');
        $this->assertSame(5000.0, app(CartService::class)->discount());

        $this->post('/cart/add/'.$this->gold(900000, 6)->slug, ['qty' => 1]);          // gold does not change the silver total
        $this->assertSame(5000.0, app(CartService::class)->discount());

        $this->post('/cart/remove/p'.$silver->id);                                      // silver gone: the coupon no longer applies
        $this->assertNull(app(CartService::class)->coupon());
        $this->assertSame(0.0, app(CartService::class)->discount());
    }
}
