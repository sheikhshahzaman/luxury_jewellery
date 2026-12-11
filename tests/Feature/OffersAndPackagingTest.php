<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\Offers;
use Database\Seeders\SampleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OffersAndPackagingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();

        // These tests cover the automatic-offer engine (still available in Admin → Settings). The live site now runs every offer as a
        // coupon code, so the automatic ones ship switched off; switch the original values on here.
        foreach (['offer_spend_flat_amount' => '5000', 'offer_spend_percent' => '6', 'offer_tola_percent' => '4', 'offer_gold_bars_packaging_percent' => '30'] as $key => $value) {
            Setting::set($key, $value);
        }
        // The five offer coupons come with the migrations; these tests build their own.
        Coupon::query()->delete();
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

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
            'name' => "Test Piece {$n}", 'slug' => "test-piece-{$n}", 'price' => $price, 'stock' => 50, 'is_active' => true,
        ]);
    }

    protected function goldBar(float $price = 10000, string $size = '1-gram'): Product
    {
        return $this->product('gold-bars', $size, $price, ['metal' => 'Gold', 'purity' => '24K', 'weight' => 1, 'weight_unit' => 'gram']);
    }

    protected function silverBar(float $price = 10000): Product
    {
        return $this->product('silver-bars', '1-gram', $price, ['metal' => 'Silver', 'purity' => '999', 'weight' => 1, 'weight_unit' => 'gram']);
    }

    /** A gold piece of the given weight (tola) in Gold Jewellery. */
    protected function goldPiece(float $price, float $weight = 5, string $unit = 'tola', string $group = 'gold-jewellery', string $metal = 'Gold'): Product
    {
        return $this->product($group, 'sets', $price, ['metal' => $metal, 'purity' => '22K', 'weight' => $weight, 'weight_unit' => $unit]);
    }

    /** Cart lines in the shape CartService gives Offers. */
    protected function lines(array $specs): Collection
    {
        return collect($specs)->values()->map(fn ($s, $i) => [
            'key' => "p{$i}", 'product' => $s[0]->load('category.parent'), 'qty' => $s[1],
            'line_total' => round($s[0]->current_price * $s[1], 2),
        ]);
    }

    protected function evaluate(array $specs, ?Coupon $coupon = null): array
    {
        return app(Offers::class)->evaluate($this->lines($specs), $coupon);
    }

    protected function customer(): User
    {
        return User::create(['name' => 'Customer', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
    }

    protected function bank(): BankAccount
    {
        return BankAccount::create(['bank_name' => 'Test Bank', 'account_name' => 'Store', 'account_number' => '123456']);
    }

    protected function checkoutData(BankAccount $bank): array
    {
        return [
            'ship_name' => 'Customer', 'ship_phone' => '0300', 'ship_address' => 'Street 1',
            'ship_city' => 'Lahore', 'ship_country' => 'Pakistan',
            'payment_method' => 'bank', 'bank_account_id' => $bank->id,
            'payment_reference' => 'TRX-1', 'payer_name' => 'Customer',
        ];
    }

    // ------------------------------------------------------------------
    // Shopping discount: Rs. 5,000 off at Rs. 65,000+, 6% off at Rs. 100,000+
    // ------------------------------------------------------------------

    public function test_rs_5000_off_from_65000(): void
    {
        $under = $this->evaluate([[$this->goldPiece(64999.99, 1, 'gram'), 1]]);
        $this->assertSame([], $under['offers']);
        $this->assertSame(0.0, $under['offer_discount']);

        $exact = $this->evaluate([[$this->goldPiece(65000, 1, 'gram'), 1]]);
        $this->assertSame('spend_flat', $exact['offers'][0]['key']);
        $this->assertSame(5000.0, $exact['offer_discount']);

        // still Rs. 5,000 (not 6%) just under Rs. 100,000
        $this->assertSame(5000.0, $this->evaluate([[$this->goldPiece(99999.99, 1, 'gram'), 1]])['offer_discount']);
    }

    public function test_six_percent_off_from_100000(): void
    {
        $at = $this->evaluate([[$this->goldPiece(100000, 1, 'gram'), 1]]);
        $this->assertSame('spend_percent', $at['offers'][0]['key']);
        $this->assertSame(6000.0, $at['offer_discount']); // 6% beats Rs. 5,000

        $this->assertSame(12000.0, $this->evaluate([[$this->goldPiece(100000, 1, 'gram'), 2]])['offer_discount']);
    }

    public function test_the_two_shopping_discounts_never_stack(): void
    {
        $result = $this->evaluate([[$this->goldPiece(250000, 1, 'gram'), 1]]);

        $this->assertCount(1, $result['offers']);
        $this->assertSame(15000.0, $result['offer_discount']); // 6% of 250,000, not 15,000 + 5,000
    }

    public function test_the_percentage_is_taken_from_the_eligible_amount_only(): void
    {
        // 150,000 of jewellery + 2 gold bars at 25,000: the bars are part of the shopping total...
        $result = $this->evaluate([[$this->goldPiece(150000, 1, 'gram'), 1], [$this->goldBar(25000), 2]]);
        $this->assertSame(200000.0, $result['subtotal']);
        $this->assertSame(12000.0, $result['offer_discount']); // 6% of 200,000

        // ...but the packaging charge never is: it is neither counted nor discounted.
        $this->assertSame(7000.0, $result['packaging']['fee']);
        $this->assertSame(200000.0, $result['eligible']);
    }

    // ------------------------------------------------------------------
    // 4% off 5 tola gold jewellery
    // ------------------------------------------------------------------

    public function test_four_percent_off_five_tola_gold_jewellery(): void
    {
        $result = $this->evaluate([[$this->goldPiece(40000, 5, 'tola'), 1]]);

        $this->assertCount(1, $result['offers']);
        $this->assertSame('tola', $result['offers'][0]['key']);
        $this->assertSame(1600.0, $result['offer_discount']); // 4% of 40,000
        $this->assertSame('5 Tola Gold Jewellery — 4% off', $result['offers'][0]['label']);
    }

    public function test_the_tola_offer_works_in_any_unit_and_for_heavier_pieces(): void
    {
        $this->assertSame(400.0, $this->evaluate([[$this->goldPiece(10000, 58.32, 'gram'), 1]])['offer_discount']);  // 58.32 g is 5 tola
        $this->assertSame(400.0, $this->evaluate([[$this->goldPiece(10000, 0.059, 'kg'), 1]])['offer_discount']);    // 0.059 kg is 59 g
        $this->assertSame(0.0, $this->evaluate([[$this->goldPiece(10000, 0.058, 'kg'), 1]])['offer_discount']);     // 58 g is just under 5 tola (58.319 g)
        $this->assertSame(400.0, $this->evaluate([[$this->goldPiece(10000, 6, 'tola'), 1]])['offer_discount']);      // heavier is fine
        $this->assertSame(0.0, $this->evaluate([[$this->goldPiece(10000, 4.9, 'tola'), 1]])['offer_discount']);      // lighter is not
    }

    public function test_the_tola_offer_is_for_gold_jewellery_only(): void
    {
        // silver jewellery of 5+ tola
        $this->assertSame(0.0, $this->evaluate([[$this->goldPiece(10000, 5, 'tola', 'silver-jewellery', 'Silver'), 1]])['offer_discount']);
        // gold bars and silver bars of 5+ tola
        $goldBar = $this->product('gold-bars', '10-tola', 10000, ['metal' => 'Gold', 'purity' => '24K', 'weight' => 10, 'weight_unit' => 'tola']);
        $silverBar = $this->product('silver-bars', '10-tola', 10000, ['metal' => 'Silver', 'purity' => '999', 'weight' => 10, 'weight_unit' => 'tola']);
        $this->assertSame([], $this->evaluate([[$goldBar, 1], [$silverBar, 1]])['offers']);
        // a gold piece with no weight
        $this->assertSame([], $this->evaluate([[$this->product('gold-jewellery', 'rings', 10000), 1]])['offers']);
    }

    public function test_the_tola_offer_only_takes_off_the_qualifying_lines(): void
    {
        $big = $this->goldPiece(20000, 5, 'tola');
        $small = $this->goldPiece(10000, 2, 'tola');

        $result = $this->evaluate([[$big, 1], [$small, 2]]);
        $this->assertSame(800.0, $result['offer_discount']); // 4% of the 20,000 piece only
        $this->assertSame([$big->name], $result['line_offers'][0]['products']);
    }

    public function test_the_tola_offer_and_the_shopping_discount_each_apply_once(): void
    {
        // 300,000 piece: 4% = 12,000 off; then 6% is taken from the remaining 288,000 = 17,280
        $result = $this->evaluate([[$this->goldPiece(300000, 5, 'tola'), 1]]);

        $this->assertSame(['tola', 'spend_percent'], array_column($result['offers'], 'key'));
        $this->assertSame(288000.0, $result['eligible']);
        $this->assertSame(29280.0, $result['offer_discount']);
    }

    // ------------------------------------------------------------------
    // Packaging: Rs. 3,500 per bar; 30% off for 5 gold bars
    // ------------------------------------------------------------------

    public function test_every_bar_carries_the_packaging_charge(): void
    {
        $one = $this->evaluate([[$this->goldBar(), 1]])['packaging'];
        $this->assertSame(3500.0, $one['fee']);
        $this->assertSame(3500.0, $one['net']);

        $silver = $this->evaluate([[$this->silverBar(), 2]])['packaging'];
        $this->assertSame(7000.0, $silver['fee']); // silver bars too
        $this->assertSame(0.0, $silver['discount']);

        $mixed = $this->evaluate([[$this->goldBar(), 1], [$this->silverBar(), 1]])['packaging'];
        $this->assertSame(7000.0, $mixed['fee']);
    }

    public function test_jewellery_has_no_packaging_charge(): void
    {
        $result = $this->evaluate([[$this->goldPiece(40000, 5, 'tola'), 1], [$this->product('silver-jewellery', 'rings', 3000), 3]]);

        $this->assertSame(0.0, $result['packaging']['fee']);
        $this->assertSame(0, $result['packaging']['bars']);
    }

    public function test_five_gold_bars_take_30_percent_off_the_packaging_only(): void
    {
        $bar = $this->goldBar(10000);
        $result = $this->evaluate([[$bar, 5]]);
        $packaging = $result['packaging'];

        $this->assertSame(17500.0, $packaging['fee']);        // 5 × Rs. 3,500
        $this->assertSame(5250.0, $packaging['discount']);    // 30% of 17,500
        $this->assertSame(12250.0, $packaging['net']);
        $this->assertSame('30% off packaging — 5 or more gold bars', $packaging['offer_label']);

        // The bar price is untouched: no offer, no change to the line or the product.
        $this->assertSame(50000.0, $result['subtotal']);
        $this->assertSame([], $result['offers']);
        $this->assertEquals(10000, $bar->fresh()->price);
    }

    public function test_the_packaging_offer_example(): void
    {
        // One packaging charge of Rs. 3,500: 30% = Rs. 1,050 off, the customer pays Rs. 2,450.
        Setting::set('bar_packaging_per_bar', '0');
        $packaging = $this->evaluate([[$this->goldBar(), 5]])['packaging'];

        $this->assertSame(3500.0, $packaging['fee']);
        $this->assertSame(1050.0, $packaging['discount']);
        $this->assertSame(2450.0, $packaging['net']);
    }

    public function test_the_packaging_offer_needs_five_gold_bars(): void
    {
        $this->assertSame(0.0, $this->evaluate([[$this->goldBar(), 4]])['packaging']['discount']);
        $this->assertSame(5250.0, $this->evaluate([[$this->goldBar(), 2], [$this->goldBar(20000, '10-grams'), 3]])['packaging']['discount']); // 5 across sizes
        $this->assertSame(0.0, $this->evaluate([[$this->silverBar(), 5]])['packaging']['discount']); // silver bars: no offer
        $this->assertSame(0.0, $this->evaluate([[$this->goldBar(), 4], [$this->silverBar(), 6]])['packaging']['discount']); // 4 gold + silver: still 4 gold bars
    }

    public function test_the_gold_bar_offer_does_not_discount_silver_bar_packaging(): void
    {
        $packaging = $this->evaluate([[$this->goldBar(), 5], [$this->silverBar(), 2]])['packaging'];

        $this->assertSame(24500.0, $packaging['fee']);      // 7 bars × 3,500
        $this->assertSame(5250.0, $packaging['discount']);  // 30% of the 5 gold bars' 17,500 only
        $this->assertSame(19250.0, $packaging['net']);
    }

    // ------------------------------------------------------------------
    // Stacking with coupon codes
    // ------------------------------------------------------------------

    public function test_a_larger_shopping_discount_replaces_the_coupon(): void
    {
        $coupon = Coupon::create(['code' => 'SMALL', 'type' => 'fixed', 'value' => 1000, 'is_active' => true]);
        $result = $this->evaluate([[$this->goldPiece(70000, 1, 'gram'), 1]], $coupon);

        $this->assertFalse($result['coupon_applied']);
        $this->assertSame(0.0, $result['coupon_discount']);
        $this->assertSame(5000.0, $result['offer_discount']);
        $this->assertSame('spend_flat', $result['offers'][0]['key']);
        $this->assertNull($result['shopping_skipped']);
    }

    public function test_a_larger_coupon_replaces_the_shopping_discount(): void
    {
        $coupon = Coupon::create(['code' => 'BIG', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        $result = $this->evaluate([[$this->goldPiece(70000, 1, 'gram'), 1]], $coupon);

        $this->assertTrue($result['coupon_applied']);
        $this->assertSame(7000.0, $result['coupon_discount']);
        $this->assertSame([], $result['offers']);
        $this->assertSame(0.0, $result['offer_discount']);
        $this->assertNotNull($result['shopping_skipped']);
    }

    public function test_an_equal_coupon_wins_the_tie_and_nothing_is_added_twice(): void
    {
        $coupon = Coupon::create(['code' => 'FIVEK', 'type' => 'fixed', 'value' => 5000, 'is_active' => true]);
        $result = $this->evaluate([[$this->goldPiece(70000, 1, 'gram'), 1]], $coupon);

        $this->assertTrue($result['coupon_applied']);
        $this->assertSame(5000.0, $result['coupon_discount'] + $result['offer_discount']); // one discount, not two
    }

    public function test_a_coupon_alone_still_works(): void
    {
        $coupon = Coupon::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        $result = $this->evaluate([[$this->goldPiece(20000, 1, 'gram'), 1]], $coupon);

        $this->assertTrue($result['coupon_applied']);
        $this->assertSame(2000.0, $result['coupon_discount']);
    }

    // ------------------------------------------------------------------
    // Cart and checkout, end to end
    // ------------------------------------------------------------------

    public function test_cart_shows_the_packaging_charge_and_the_gold_bar_offer(): void
    {
        $this->actingAs($this->customer());
        $bar = $this->goldBar(10000);
        $this->post('/cart/add/'.$bar->slug, ['qty' => 5]);

        $this->get('/cart')->assertOk()
            ->assertSee('Packaging charge (5 bars × Rs. 3,500)')->assertSee('Rs. 17,500')
            ->assertSee('30% off packaging — 5 or more gold bars')->assertSee('−Rs. 5,250')
            ->assertSee('Rs. 50,000')   // the bars, unchanged
            ->assertSee('Rs. 62,250');  // 50,000 + 17,500 − 5,250, shipping free
    }

    public function test_cart_for_a_silver_bar_and_for_jewellery(): void
    {
        $this->actingAs($this->customer());

        $this->post('/cart/add/'.$this->silverBar(10000)->slug, ['qty' => 1]);
        $this->get('/cart')->assertOk()->assertSee('Packaging charge')->assertSee('Rs. 3,500')->assertSee('Rs. 13,500');

        $this->post('/cart/remove/p'.Product::where('metal', 'Silver')->value('id'));
        $this->post('/cart/add/'.$this->product('gold-jewellery', 'rings', 20000)->slug, ['qty' => 1]);
        $this->get('/cart')->assertOk()->assertDontSee('Packaging charge')->assertSee('Rs. 20,000');
    }

    public function test_cart_shows_the_shopping_discount_and_coupon_note(): void
    {
        $this->actingAs($this->customer());
        $piece = $this->goldPiece(70000, 1, 'gram');
        $this->post('/cart/add/'.$piece->slug, ['qty' => 1]);

        $this->get('/cart')->assertOk()->assertSee('Shopping discount — Rs. 5,000 off')->assertSee('−Rs. 5,000')->assertSee('Rs. 65,000');

        Coupon::create(['code' => 'SMALL', 'type' => 'fixed', 'value' => 1000, 'is_active' => true]);
        $this->post('/coupon/apply', ['code' => 'small'])->assertSessionHas('success');
        $this->get('/cart')->assertOk()->assertSee('Not applied: your shopping discount is larger')->assertSee('Rs. 65,000');
    }

    public function test_checkout_saves_packaging_and_offers_on_the_order(): void
    {
        Storage::fake('local');
        $customer = $this->customer();
        $bank = $this->bank();
        $this->actingAs($customer);
        $bar = $this->goldBar(10000);
        $this->post('/cart/add/'.$bar->slug, ['qty' => 5]);

        $this->get('/checkout')->assertOk()->assertSee('Packaging charge (5 bars × Rs. 3,500)')->assertSee('−Rs. 5,250')->assertSee('Rs. 62,250');

        $this->post('/checkout', $this->checkoutData($bank) + ['payment_screenshot' => UploadedFile::fake()->image('r.png', 600, 400)])
            ->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertEquals(50000, $order->subtotal);
        $this->assertEquals(17500, $order->packaging_fee);
        $this->assertEquals(5250, $order->packaging_discount);
        $this->assertEquals(0, $order->discount);
        $this->assertEquals(0, $order->offer_discount);
        $this->assertEquals(62250, $order->total); // 50,000 + 17,500 − 5,250
        $this->assertEquals(10000, $order->items->first()->price); // the bar's price is unchanged
        $this->assertEquals(50000, (float) $order->items->sum('line_total'));
        $this->assertSame(45, $bar->fresh()->stock);

        $this->get(route('checkout.confirmation', $order))->assertOk()->assertSee('Packaging charge (bars)')->assertSee('Packaging offer')->assertSee('Rs. 62,250');
        $this->get(route('account.orders.show', $order))->assertOk()->assertSee('Packaging charge (bars)')->assertSee('Rs. 17,500');
        $this->actingAs(User::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']))
            ->get(route('admin.orders.show', $order))->assertOk()->assertSee('Packaging charge (bars)')->assertSee('Packaging offer');
    }

    public function test_checkout_with_a_shopping_discount_and_a_skipped_coupon(): void
    {
        Storage::fake('local');
        $customer = $this->customer();
        $bank = $this->bank();
        $this->actingAs($customer);
        $coupon = Coupon::create(['code' => 'SMALL', 'type' => 'fixed', 'value' => 1000, 'is_active' => true]);
        $piece = $this->goldPiece(300000, 5, 'tola');
        $this->post('/cart/add/'.$piece->slug, ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'SMALL']);

        $this->post('/checkout', $this->checkoutData($bank) + ['payment_screenshot' => UploadedFile::fake()->image('r.png')])
            ->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertEquals(300000, $order->subtotal);
        $this->assertEquals(29280, $order->offer_discount);          // 4% = 12,000, then 6% of 288,000 = 17,280
        $this->assertEquals(['tola', 'spend_percent'], array_column($order->offers, 'key'));
        $this->assertEquals(0, $order->discount);
        $this->assertNull($order->coupon_code);                       // not combined with the coupon
        $this->assertSame(0, $coupon->fresh()->used_count);           // so its use was not taken
        $this->assertEquals(300000 - 29280, $order->total);           // free shipping, no packaging
    }

    public function test_checkout_with_a_larger_coupon_uses_the_coupon(): void
    {
        Storage::fake('local');
        $customer = $this->customer();
        $bank = $this->bank();
        $this->actingAs($customer);
        $coupon = Coupon::create(['code' => 'BIG', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        $this->post('/cart/add/'.$this->goldPiece(70000, 1, 'gram')->slug, ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'BIG']);

        $this->post('/checkout', $this->checkoutData($bank) + ['payment_screenshot' => UploadedFile::fake()->image('r.png')])
            ->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertEquals(7000, $order->discount);
        $this->assertSame('BIG', $order->coupon_code);
        $this->assertEquals(0, $order->offer_discount);
        $this->assertEquals(63000, $order->total);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_total_with_tax_includes_packaging_and_every_discount(): void
    {
        Setting::set('tax_rate', '10');
        $this->actingAs($this->customer());
        $this->post('/cart/add/'.$this->goldBar(10000)->slug, ['qty' => 5]);
        $this->post('/cart/add/'.$this->goldPiece(60000, 1, 'gram')->slug, ['qty' => 1]);

        // subtotal 110,000; 6% = 6,600 off; packaging 17,500 − 5,250 = 12,250; tax 10% of (110,000 − 6,600 + 12,250)
        $this->get('/cart')->assertOk()
            ->assertSee('Rs. 11,565')                  // tax
            ->assertSee('Rs. 127,215');                // 110,000 − 6,600 + 12,250 + 11,565
    }

    // ------------------------------------------------------------------
    // Offers & Coupons page
    // ------------------------------------------------------------------

    public function test_offers_page_shows_the_offers_in_the_coupon_cards(): void
    {
        Coupon::create(['code' => 'WELCOME10', 'type' => 'percent', 'value' => 10, 'is_active' => true, 'is_public' => true]);

        $this->get('/offers')->assertOk()
            ->assertSee('Rs. 5,000 OFF')->assertSee('On shopping of Rs. 65,000+')
            ->assertSee('6% OFF')->assertSee('On shopping of Rs. 100,000+')
            ->assertSee('4% OFF')->assertSee('On qualifying 5 Tola Gold Jewellery')
            ->assertSee('30% OFF Packaging')->assertSee('When buying 5 Gold Bars')
            ->assertSee('No code needed')
            ->assertSee('Rs. 3,500 per bar')
            ->assertSee('WELCOME10')->assertSee('10% OFF')->assertSee('On any order'); // plain coupon cards still work
    }

    // ------------------------------------------------------------------
    // Admin configuration
    // ------------------------------------------------------------------

    public function test_the_rules_follow_the_admin_settings(): void
    {
        Setting::set('offer_spend_flat_amount', '3000');
        Setting::set('offer_spend_flat_min', '50000');
        Setting::set('offer_spend_percent', '8');
        Setting::set('offer_spend_percent_min', '90000');
        Setting::set('offer_tola_percent', '10');
        Setting::set('offer_tola_min_weight', '2');
        Setting::set('bar_packaging_fee', '2000');
        Setting::set('offer_gold_bars_qty', '2');
        Setting::set('offer_gold_bars_packaging_percent', '50');

        $this->assertSame(3000.0, $this->evaluate([[$this->goldPiece(55000, 1, 'gram'), 1]])['offer_discount']);
        $this->assertSame(7200.0, $this->evaluate([[$this->goldPiece(90000, 1, 'gram'), 1]])['offer_discount']);   // 8% of 90,000
        $this->assertSame(1000.0, $this->evaluate([[$this->goldPiece(10000, 2, 'tola'), 1]])['offer_discount']);   // 10% from 2 tola
        $packaging = $this->evaluate([[$this->goldBar(), 2]])['packaging'];
        $this->assertSame(4000.0, $packaging['fee']);
        $this->assertSame(2000.0, $packaging['discount']);                                                          // 50% off at 2 bars

        $this->get('/offers')->assertOk()->assertSee('Rs. 3,000 OFF')->assertSee('8% OFF')->assertSee('10% OFF')->assertSee('50% OFF Packaging')
            ->assertSee('Rs. 2,000 per bar')->assertSee('On qualifying 2 Tola Gold Jewellery')->assertSee('When buying 2 Gold Bars');
    }

    public function test_each_offer_can_be_turned_off_with_zero(): void
    {
        foreach (['offer_spend_flat_amount', 'offer_spend_percent', 'offer_tola_percent', 'offer_gold_bars_packaging_percent'] as $key) {
            Setting::set($key, '0');
        }

        $result = $this->evaluate([[$this->goldPiece(400000, 5, 'tola'), 1], [$this->goldBar(), 5]]);
        $this->assertSame([], $result['offers']);
        $this->assertSame(0.0, $result['packaging']['discount']);
        $this->assertSame(17500.0, $result['packaging']['fee']); // the packaging charge itself has its own setting

        Setting::set('bar_packaging_fee', '0');
        $this->assertSame(0.0, $this->evaluate([[$this->goldBar(), 5]])['packaging']['fee']);

        $page = $this->get('/offers')->assertOk()->getContent();
        $this->assertStringNotContainsString('No code needed', $page);
    }

    public function test_admin_edits_the_offer_settings(): void
    {
        $this->actingAs(User::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']));

        $this->get('/admin/settings')->assertOk()
            ->assertSee('Offers &amp; packaging', false)
            ->assertSee('Packaging charge on Gold and Silver Bars')
            ->assertSee('name="offer_spend_flat_amount"', false)->assertSee('value="5000"', false)
            ->assertSee('value="65000"', false)->assertSee('value="3500"', false)->assertSee('value="30"', false);

        $this->post('/admin/settings', ['offer_spend_flat_amount' => '4000', 'bar_packaging_fee' => '3000', 'bar_packaging_per_bar' => '0'])
            ->assertSessionHasNoErrors();
        Setting::flushCache();

        $this->assertSame(4000.0, Offers::value('offer_spend_flat_amount'));
        $this->assertSame(3000.0, Offers::value('bar_packaging_fee'));
        $this->assertSame(0.0, Offers::value('bar_packaging_per_bar'));

        $this->post('/admin/settings', ['offer_spend_percent' => '150'])->assertSessionHasErrors('offer_spend_percent');
        $this->post('/admin/settings', ['offer_tola_percent' => '-1'])->assertSessionHasErrors('offer_tola_percent');
    }

    public function test_defaults_apply_before_anything_is_saved(): void
    {
        $this->assertSame(65000.0, Offers::value('offer_spend_flat_min'));
        $this->assertSame(5000.0, Offers::value('offer_spend_flat_amount'));
        $this->assertSame(100000.0, Offers::value('offer_spend_percent_min'));
        $this->assertSame(6.0, Offers::value('offer_spend_percent'));
        $this->assertSame(4.0, Offers::value('offer_tola_percent'));
        $this->assertSame(5.0, Offers::value('offer_tola_min_weight'));
        $this->assertSame(3500.0, Offers::value('bar_packaging_fee'));
        $this->assertSame(5.0, Offers::value('offer_gold_bars_qty'));
        $this->assertSame(30.0, Offers::value('offer_gold_bars_packaging_percent'));
    }

    // ------------------------------------------------------------------
    // Sample catalog
    // ------------------------------------------------------------------

    public function test_the_sample_catalog_has_a_five_tola_gold_set_and_only_that_qualifies(): void
    {
        $this->seed(SampleCatalogSeeder::class);

        $set = Product::where('name', '21K Gold Heritage Set (5 Tola)')->firstOrFail();
        $this->assertSame('tola', $set->weight_unit);
        $this->assertEquals(5, $set->weight);
        $this->assertSame('gold-jewellery', $set->menuGroupSlug());

        $qualifying = Product::with('category.parent')->where('metal', 'Gold')->get()
            ->filter(fn (Product $p) => $p->isGoldJewellery() && $p->weight_grams + 0.005 >= 5 * 11.6638);
        $this->assertSame([$set->id], $qualifying->pluck('id')->all());

        $this->assertSame(1, Category::where('slug', 'sets')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->first()->products()->where('name', 'like', '%5 Tola%')->count());
        $this->assertSame(5, Category::where('slug', 'sets')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->first()->products()->count());
    }
}
