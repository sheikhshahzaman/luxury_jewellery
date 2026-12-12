<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Buy now" sits next to "Add to cart" and uses the very same cart: the piece is added, then the customer lands on checkout. */
class BuyNowTest extends TestCase
{
    use RefreshDatabase;

    protected Category $rings;

    protected Product $plain;

    protected Product $other;

    protected Product $ring;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        $this->customer = User::create(['name' => 'Customer', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $this->rings = Category::create(['name' => 'Rings', 'slug' => 'rings']);
        $this->plain = Product::create(['category_id' => $this->rings->id, 'name' => 'Plain Band', 'slug' => 'plain-band', 'price' => 200, 'stock' => 10, 'is_active' => true]);
        $this->other = Product::create(['category_id' => $this->rings->id, 'name' => 'Other Band', 'slug' => 'other-band', 'price' => 500, 'stock' => 10, 'is_active' => true]);
        $this->ring = Product::create([
            'category_id' => $this->rings->id, 'name' => 'Solitaire', 'slug' => 'solitaire', 'price' => 1000, 'stock' => 3, 'is_active' => true,
            'metal_options' => [['name' => 'Yellow gold', 'price' => 0], ['name' => 'Rose gold', 'price' => 50]], 'size_options' => ['6', '7'], 'size_label' => 'Ring size',
        ]);
    }

    protected function cart(): array
    {
        return array_values(app(CartService::class)->raw());
    }

    // ------------------------------------------------------------------
    // The buttons
    // ------------------------------------------------------------------

    public function test_the_product_page_has_add_to_cart_and_buy_now_in_the_same_form(): void
    {
        $html = $this->get('/product/plain-band')->assertOk()->getContent();
        preg_match('#<form class="pd-buy".*?</form>#s', $html, $m);
        $form = $m[0];

        $this->assertSame(1, substr_count($form, '>Add to cart'), 'Add to cart is unchanged');
        $this->assertMatchesRegularExpression('#<button type="submit" name="buy_now" value="1" class="btn btn-buynow">\s*Buy now#', $form);
        $this->assertStringContainsString('action="'.route('cart.add', $this->plain).'"', $form);
        $this->assertStringContainsString('name="qty"', $form);
        $this->assertLessThan(strpos($form, 'name="buy_now"'), strpos($form, 'name="qty"'), 'one form: the quantity is sent with either button');
    }

    public function test_cards_get_buy_now_only_where_they_can_already_be_added_to_the_cart(): void
    {
        $rings = Category::where('slug', 'rings')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->firstOrFail();
        foreach ([['Plain Band', 10, null], ['Sold Out Band', 0, null], ['Solitaire', 3, ['size_options' => ['6', '7']]]] as $i => [$name, $stock, $extra]) {
            Product::create(($extra ?? []) + ['category_id' => $rings->id, 'name' => $name.' Card', 'slug' => 'card-piece-'.$i, 'price' => 300, 'stock' => $stock, 'is_active' => true]);
        }

        $html = $this->get('/gold-jewellery/rings')->assertOk()->getContent();
        preg_match_all('#<article class="prod-card.*?</article>#s', $html, $cards);
        $byName = [];
        foreach ($cards[0] as $c) {
            foreach (['Plain Band', 'Solitaire', 'Sold Out Band'] as $n) {
                if (str_contains($c, '>'.$n.' Card</a>')) {
                    $byName[$n] = $c;
                }
            }
        }        $this->assertCount(3, $byName);

        $this->assertStringContainsString('Add to cart', $byName['Plain Band']);
        $this->assertStringContainsString('name="buy_now" value="1"', $byName['Plain Band']);
        $this->assertStringContainsString('Buy now', $byName['Plain Band']);
        $this->assertStringContainsString('Choose options', $byName['Solitaire']);      // must be configured first: no Buy now
        $this->assertStringNotContainsString('Buy now', $byName['Solitaire']);
        $this->assertStringContainsString('Out of stock', $byName['Sold Out Band']);     // cannot be bought: no Buy now
        $this->assertStringNotContainsString('Buy now', $byName['Sold Out Band']);
    }

    // ------------------------------------------------------------------
    // Behaviour
    // ------------------------------------------------------------------

    public function test_add_to_cart_still_goes_back_with_its_message_and_does_not_open_checkout(): void
    {
        $this->from('/product/plain-band')->post('/cart/add/plain-band', ['qty' => 2, 'notice_zone' => 'buy'])
            ->assertRedirect('/product/plain-band')->assertSessionHas('success');

        $this->assertSame([['product_id' => $this->plain->id, 'qty' => 2, 'options' => []]], $this->cart());
    }

    public function test_buy_now_adds_the_piece_with_its_quantity_and_opens_checkout_directly(): void
    {
        $this->actingAs($this->customer)->post('/cart/add/plain-band', ['qty' => 3, 'buy_now' => 1])
            ->assertRedirect(route('checkout.show'));   // not the cart page

        $this->assertSame([['product_id' => $this->plain->id, 'qty' => 3, 'options' => []]], $this->cart());

        $this->get('/checkout')->assertOk()->assertSee('Plain Band')->assertSee('Rs. 600');   // 3 × 200, same total as the cart
    }

    public function test_buy_now_keeps_everything_already_in_the_cart(): void
    {
        $this->post('/cart/add/other-band', ['qty' => 2]);
        $this->post('/cart/add/plain-band', ['qty' => 1]);

        $this->actingAs($this->customer)->post('/cart/add/plain-band', ['qty' => 2, 'buy_now' => 1])->assertRedirect(route('checkout.show'));

        $lines = collect($this->cart())->keyBy('product_id');
        $this->assertSame(2, $lines[$this->other->id]['qty']);
        $this->assertSame(3, $lines[$this->plain->id]['qty'], 'same piece: its quantity grows, nothing is replaced');
        $this->assertCount(2, $lines);

        // 2 × 500 + 3 × 200
        $this->get('/checkout')->assertOk()->assertSee('Other Band')->assertSee('Plain Band')->assertSee('Rs. 1,600');
    }

    public function test_buy_now_carries_the_chosen_options_and_the_option_price(): void
    {
        $this->actingAs($this->customer)->post('/cart/add/solitaire', ['qty' => 2, 'metal' => 'Rose gold', 'size' => '7', 'buy_now' => 1])
            ->assertRedirect(route('checkout.show'));

        $line = $this->cart()[0];
        $this->assertSame(2, $line['qty']);
        $this->assertSame('Rose gold', $line['options']['metal']);
        $this->assertSame('7', $line['options']['size']);

        $this->get('/checkout')->assertOk()->assertSee('Rose gold')->assertSee('Rs. 2,100');   // 2 × (1000 + 50)
    }

    public function test_buy_now_for_a_piece_with_options_but_none_chosen_sends_the_customer_to_choose_them(): void
    {
        $this->post('/cart/add/solitaire', ['buy_now' => 1])->assertRedirect(route('product.show', $this->ring))->assertSessionHas('info');
        $this->assertSame([], $this->cart());
        $this->post('/cart/add/solitaire', ['metal' => 'Platinum', 'size' => '6', 'buy_now' => 1])->assertSessionHasErrors('metal');
        $this->assertSame([], $this->cart());
    }

    public function test_an_out_of_stock_piece_cannot_be_bought_and_checkout_is_not_opened(): void
    {
        $this->plain->update(['stock' => 0]);

        $this->from('/product/plain-band')->post('/cart/add/plain-band', ['qty' => 1, 'buy_now' => 1])
            ->assertRedirect('/product/plain-band')->assertSessionHas('error', 'This piece is currently out of stock.');
        $this->assertSame([], $this->cart());

        $this->plain->update(['stock' => 10, 'is_active' => false]);
        $this->post('/cart/add/plain-band', ['qty' => 1, 'buy_now' => 1])->assertNotFound();
    }

    public function test_the_quantity_never_goes_past_stock_and_stock_records_do_not_change(): void
    {
        $this->actingAs($this->customer)->post('/cart/add/solitaire', ['qty' => 99, 'metal' => 'Yellow gold', 'size' => '6', 'buy_now' => 1])
            ->assertRedirect(route('checkout.show'));

        $this->assertSame(3, $this->cart()[0]['qty'], 'only 3 in stock');
        $this->assertSame(3, $this->ring->fresh()->stock, 'stock is only reduced when an order is placed');

        // Everything is already in the cart: Buy now simply continues to checkout, without adding more.
        $this->post('/cart/add/solitaire', ['qty' => 1, 'metal' => 'Yellow gold', 'size' => '6', 'buy_now' => 1])->assertRedirect(route('checkout.show'));
        $this->assertSame(3, $this->cart()[0]['qty']);
    }

    public function test_a_double_click_does_not_add_the_piece_twice(): void
    {
        $this->actingAs($this->customer);
        $this->post('/cart/add/plain-band', ['qty' => 2, 'buy_now' => 1])->assertRedirect(route('checkout.show'));
        $this->post('/cart/add/plain-band', ['qty' => 2, 'buy_now' => 1])->assertRedirect(route('checkout.show'));

        $this->assertSame(2, $this->cart()[0]['qty']);

        // A different request is a real one: a different quantity is added.
        $this->post('/cart/add/plain-band', ['qty' => 1, 'buy_now' => 1])->assertRedirect(route('checkout.show'));
        $this->assertSame(3, $this->cart()[0]['qty']);
    }

    public function test_a_guest_goes_to_checkout_which_asks_them_to_sign_in_and_keeps_the_cart(): void
    {
        $this->post('/cart/add/plain-band', ['qty' => 2, 'buy_now' => 1])->assertRedirect(route('checkout.show'));
        $this->get('/checkout')->assertRedirect(route('login'));
        $this->assertSame(2, $this->cart()[0]['qty']);

        $this->post('/login', ['email' => 'c@test.com', 'password' => 'password'])->assertRedirect(route('checkout.show'));
        $this->get('/checkout')->assertOk()->assertSee('Plain Band');
    }

    public function test_a_coupon_applied_before_buying_now_still_applies_and_prices_are_unchanged(): void
    {
        Coupon::create(['code' => 'TENOFF', 'type' => 'fixed', 'value' => 100, 'is_active' => true, 'min_order' => 0]);

        $this->post('/cart/add/other-band', ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'TENOFF'])->assertSessionHas('success');

        $this->actingAs($this->customer)->post('/cart/add/plain-band', ['qty' => 1, 'buy_now' => 1])->assertRedirect(route('checkout.show'));

        $summary = app(CartService::class)->summary();
        $this->assertSame('TENOFF', session('coupon_code'));
        $this->assertEquals(700.0, (float) $summary['subtotal']);   // 500 + 200 at their normal prices
        $this->get('/checkout')->assertOk()->assertSee('TENOFF');
        $this->assertSame(200.0, (float) $this->plain->fresh()->price);
    }
}