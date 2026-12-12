<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pickup from the shop at checkout, and the WhatsApp "Need help choosing this piece?" box on product pages. */
class PickupAndWhatsappHelpTest extends TestCase
{
    use RefreshDatabase;

    protected const SHOP = 'Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, Islamabad';

    protected User $customer;

    protected Product $piece;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        Setting::set('contact_address', self::SHOP);
        Setting::set('opening_hours', 'Mon-Sat 11:00 to 20:00');
        Setting::set('map_link_url', 'https://maps.example/lax');
        Setting::set('pickup_enabled', '1');
        Setting::set('free_shipping_min', '0');
        Setting::set('shipping_fee', '300');
        Setting::set('cod_enabled', '1');
        Setting::set('cod_fee', '100');
        Setting::flushCache();

        $this->customer = User::create(['name' => 'Customer', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $category = Category::create(['name' => 'Rings', 'slug' => 'rings']);
        $this->piece = Product::create(['category_id' => $category->id, 'name' => 'Plain Band', 'slug' => 'plain-band', 'price' => 1000, 'stock' => 5, 'is_active' => true]);
    }

    protected function cartAndCheckout(): void
    {
        $this->actingAs($this->customer)->post('/cart/add/plain-band', ['qty' => 1]);
    }

    protected function customerFields(): array
    {
        return ['ship_name' => 'Ayesha', 'ship_phone' => '0300 1234567'];
    }

    protected function deliveryFields(): array
    {
        return $this->customerFields() + ['ship_address' => 'House 5, Street 2', 'ship_city' => 'Lahore', 'ship_country' => 'Pakistan'];
    }

    // ------------------------------------------------------------------
    // Checkout page
    // ------------------------------------------------------------------

    public function test_checkout_offers_delivery_or_pickup_and_shows_the_shop_address(): void
    {
        $this->cartAndCheckout();
        $html = $this->get('/checkout')->assertOk()->getContent();

        $this->assertStringContainsString('name="delivery_method" value="delivery" checked', preg_replace('/\s+/', ' ', $html));
        $this->assertStringContainsString('name="delivery_method" value="pickup"', $html);
        $this->assertStringContainsString('Pickup from shop', $html);

        preg_match('#<div class="pickup-card pickup-only".*?</div>#s', $html, $card);
        $this->assertNotEmpty($card);
        $this->assertStringContainsString(self::SHOP, $card[0]);
        $this->assertStringContainsString('Mon-Sat 11:00 to 20:00', $card[0]);
        $this->assertStringContainsString('https://maps.example/lax', $card[0]);
        $this->assertStringContainsString('Please bring your order number', $card[0]);

        // The address fields can be hidden and the pickup total is shown without shipping.
        $this->assertStringContainsString('class="field full delivery-only', $html);
        $this->assertStringContainsString('data-total-pickup="Rs. 1,000"', $html);
        $this->assertStringContainsString('data-total="Rs. 1,300"', $html);
    }

    public function test_without_a_shop_address_or_when_switched_off_checkout_is_delivery_only(): void
    {
        $this->cartAndCheckout();

        Setting::set('pickup_enabled', '0');
        Setting::flushCache();
        $this->get('/checkout')->assertOk()->assertDontSee('delivery_method', false)->assertDontSee('Pickup from shop');

        Setting::set('pickup_enabled', '1');
        Setting::set('contact_address', '');
        Setting::flushCache();
        $this->get('/checkout')->assertOk()->assertDontSee('delivery_method', false);

        // and a forged pickup request is refused
        $this->post('/checkout', $this->customerFields() + ['delivery_method' => 'pickup', 'payment_method' => 'cod'])->assertSessionHasErrors('delivery_method');
        $this->assertSame(0, Order::count());
    }

    // ------------------------------------------------------------------
    // Placing orders
    // ------------------------------------------------------------------

    public function test_a_pickup_order_needs_no_address_has_no_shipping_and_keeps_the_shop_address(): void
    {
        $this->cartAndCheckout();

        $this->post('/checkout', $this->customerFields() + ['delivery_method' => 'pickup', 'payment_method' => 'cod'])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertSame('pickup', $order->delivery_method);
        $this->assertTrue($order->isPickup());
        $this->assertEquals(0.0, (float) $order->shipping_fee, 'no shipping charge');
        $this->assertEquals(0.0, (float) $order->payment_fee, 'no cash-on-delivery fee for cash paid at the shop');
        $this->assertEquals(1000.0, (float) $order->total);
        $this->assertSame(self::SHOP, $order->ship_address);
        $this->assertSame('Ayesha', $order->ship_name);
        $this->assertSame('Pay at the shop (cash)', $order->payment_method_label);
        $this->assertSame('Pay at the shop', $order->payment_status_label);
        $this->assertSame(4, $this->piece->fresh()->stock, 'stock is taken as for any order');
    }

    public function test_pickup_still_needs_a_name_and_a_phone_number(): void
    {
        $this->cartAndCheckout();

        $this->post('/checkout', ['delivery_method' => 'pickup', 'payment_method' => 'cod'])->assertSessionHasErrors(['ship_name', 'ship_phone']);
        $this->assertSame(0, Order::count());
    }

    public function test_a_delivery_order_is_unchanged_address_required_shipping_and_cod_fee_charged(): void
    {
        $this->cartAndCheckout();

        $this->post('/checkout', $this->customerFields() + ['delivery_method' => 'delivery', 'payment_method' => 'cod'])
            ->assertSessionHasErrors(['ship_address', 'ship_city', 'ship_country']);

        $this->post('/checkout', $this->deliveryFields() + ['payment_method' => 'cod'])->assertSessionHasNoErrors();   // no delivery_method sent at all

        $order = Order::firstOrFail();
        $this->assertSame('delivery', $order->delivery_method);
        $this->assertFalse($order->isPickup());
        $this->assertEquals(300.0, (float) $order->shipping_fee);
        $this->assertEquals(100.0, (float) $order->payment_fee);
        $this->assertEquals(1400.0, (float) $order->total);
        $this->assertSame('House 5, Street 2', $order->ship_address);
        $this->assertSame('Cash on delivery', $order->payment_method_label);
    }

    // ------------------------------------------------------------------
    // Order pages
    // ------------------------------------------------------------------

    public function test_every_order_page_tells_the_customer_and_the_shop_it_is_a_pickup(): void
    {
        $this->cartAndCheckout();
        $this->post('/checkout', $this->customerFields() + ['delivery_method' => 'pickup', 'payment_method' => 'cod']);
        $order = Order::firstOrFail();

        $this->get('/checkout/confirmation/'.$order->id)->assertOk()->assertSee('Collect from our shop')->assertSee(self::SHOP)->assertSee('pay at the shop', false)->assertSee('Open in Google Maps');
        $this->get('/account/orders/'.$order->id)->assertOk()->assertSee('Pickup from shop')->assertSee('Collect from')->assertSee(self::SHOP);
        $this->get('/account/orders/'.$order->id.'/invoice')->assertOk()->assertSee('pickup from shop')->assertSee('Collect from: '.self::SHOP);

        $admin = User::create(['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Pickup from the shop')->assertSee('no delivery');
    }

    public function test_pickup_settings_are_in_the_admin(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertSee('Pickup from the shop')->assertSee('name="pickup_enabled"', false)->assertSee('name="pickup_note"', false);
    }

    // ------------------------------------------------------------------
    // WhatsApp help box
    // ------------------------------------------------------------------

    public function test_the_product_page_has_a_whatsapp_help_box_below_the_buy_buttons(): void
    {
        $html = $this->get('/product/plain-band')->assertOk()->getContent();

        $this->assertStringContainsString('Need help choosing this piece?', $html);
        $this->assertStringContainsString('LAX Jewellers expert', $html);
        preg_match('#<a href="(https://wa\.me/[^"]+)" class="pd-help-btn"[^>]*>WhatsApp</a>#', $html, $m);
        $this->assertNotEmpty($m);

        $this->assertStringStartsWith('https://wa.me/923261167111?text=', $m[1], 'the company number is used when none is set');
        $text = urldecode(substr($m[1], strpos($m[1], 'text=') + 5));
        $this->assertStringContainsString('Plain Band', $text);
        $this->assertStringContainsString(route('product.show', $this->piece), $text);

        // it comes after the buy form, not before it
        $this->assertGreaterThan(strpos($html, 'id="buyForm"'), strpos($html, 'pd-help-btn'));

        // the number comes from Admin → Settings
        Setting::set('whatsapp_number', '+92 300 1112233');
        Setting::flushCache();
        $this->assertStringContainsString('https://wa.me/923001112233?text=', $this->get('/product/plain-band')->getContent());

        // and it is shown for a sold-out piece too, where questions are most useful
        $this->piece->update(['stock' => 0]);
        $this->get('/product/plain-band')->assertOk()->assertSee('Need help choosing this piece?');
    }
}