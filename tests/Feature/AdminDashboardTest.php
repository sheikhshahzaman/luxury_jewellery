<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\DiamondRates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The admin dashboard additions: coupon rules, order processing, SEO controls, editable pages, social/hero settings,
 * diamond rates, quick stock edits and customer management. Each test changes something in the admin and checks the
 * public website (or the database) reflects it.
 */
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected Product $product;

    protected Product $other;

    protected BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();

        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'password', 'role' => 'admin']);
        $this->customer = User::create(['name' => 'Customer', 'email' => 'customer@test.com', 'password' => 'password', 'role' => 'customer', 'phone' => '0300111']);

        $rings = Category::where('slug', 'rings')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->firstOrFail();
        $chains = Category::where('slug', 'chains')->whereHas('parent', fn ($q) => $q->where('slug', 'silver-jewellery'))->firstOrFail();
        $this->product = Product::create(['category_id' => $rings->id, 'name' => 'Test Ring', 'slug' => 'test-ring', 'price' => 1000, 'stock' => 10, 'is_active' => true]);
        $this->other = Product::create(['category_id' => $chains->id, 'name' => 'Test Chain', 'slug' => 'test-chain', 'price' => 1000, 'stock' => 10, 'is_active' => true]);
        $this->bank = BankAccount::create(['bank_name' => 'Test Bank', 'account_name' => 'Store', 'account_number' => '123456']);
    }

    protected function shipping(array $extra = []): array
    {
        return $extra + [
            'ship_name' => 'Customer', 'ship_phone' => '0300 1234567', 'ship_address' => 'Street 1', 'ship_city' => 'Lahore', 'ship_country' => 'Pakistan',
            'payment_method' => 'cod',
        ];
    }

    protected function placeOrder(?string $coupon = null, ?User $as = null, array $products = ['test-ring']): Order
    {
        $this->actingAs($as ?? $this->customer);
        foreach ($products as $slug) {
            $this->post('/cart/add/'.$slug, ['qty' => 1]);
        }
        if ($coupon) {
            $this->post('/coupon/apply', ['code' => $coupon]);
        }
        $this->post('/checkout', $this->shipping());

        return Order::latest('id')->firstOrFail();
    }

    // ------------------------------------------------------------------
    // Access
    // ------------------------------------------------------------------

    public function test_every_new_admin_screen_is_closed_to_guests_and_customers(): void
    {
        $order = Order::create(['user_id' => $this->customer->id, 'status' => 'pending', 'payment_status' => 'unpaid', 'payment_method' => 'cod', 'subtotal' => 1, 'total' => 1, 'ship_name' => 'x', 'ship_phone' => '1', 'ship_address' => 'a', 'ship_city' => 'c', 'ship_country' => 'PK']);
        $gets = ['/admin/pages', '/admin/pages/create', '/admin/seo', '/admin/diamond-rates', '/admin/orders/export', '/admin/orders/'.$order->id.'/invoice'];
        $posts = ['/admin/seo' => [], '/admin/diamond-rates' => [], '/admin/orders/'.$order->id.'/payment' => ['payment_status' => 'verified', 'payment_method' => 'cod'], '/admin/products/'.$this->product->slug.'/quick' => ['stock' => 3]];

        foreach ($gets as $url) {
            auth()->logout();
            $this->get($url)->assertRedirect('/login');
            $this->assertSame(403, $this->actingAs($this->customer)->get($url)->status(), $url);
        }
        foreach ($posts as $url => $data) {
            auth()->logout();
            $this->post($url, $data)->assertRedirect('/login');
            $this->assertSame(403, $this->actingAs($this->customer)->post($url, $data)->status(), $url);
        }
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertSame('cod', $order->fresh()->payment_method);
    }

    // ------------------------------------------------------------------
    // Coupons
    // ------------------------------------------------------------------

    public function test_admin_creates_a_coupon_with_all_rules_and_validation_works(): void
    {
        $this->actingAs($this->admin);
        $rings = $this->product->category;

        $this->post('/admin/coupons', [
            'code' => 'vip20', 'type' => 'percent', 'value' => 20, 'min_order' => 500, 'max_discount' => 150, 'max_uses' => 10, 'per_user_limit' => 2,
            'starts_at' => now()->subDay()->toDateString(), 'expires_at' => now()->addMonth()->toDateString(), 'is_active' => 1,
            'category_ids' => [$rings->id], 'product_ids' => [$this->other->id],
        ])->assertRedirect(route('admin.coupons.index'));

        $coupon = Coupon::where('code', 'VIP20')->firstOrFail();
        $this->assertSame('150.00', (string) $coupon->max_discount);
        $this->assertSame(2, $coupon->per_user_limit);
        $this->assertSame([$rings->id], $coupon->category_ids);
        $this->assertSame([$this->other->id], $coupon->product_ids);
        $this->get('/admin/coupons/'.$coupon->id.'/edit')->assertOk()->assertSee('VIP20');

        // Bad input is rejected and saves nothing.
        $this->post('/admin/coupons', ['code' => 'BAD', 'type' => 'percent', 'value' => 10, 'category_ids' => [99999]])->assertSessionHasErrors('category_ids.0');
        $this->post('/admin/coupons', ['code' => 'BAD', 'type' => 'percent', 'value' => 10, 'starts_at' => '2030-02-01', 'expires_at' => '2030-01-01'])->assertSessionHasErrors('expires_at');
        $this->post('/admin/coupons', ['code' => 'BAD', 'type' => 'percent', 'value' => 10, 'max_discount' => 0])->assertSessionHasErrors('max_discount');
        $this->assertFalse(Coupon::where('code', 'BAD')->exists());

        // Clearing the pickers makes it a whole-cart coupon again.
        $this->put('/admin/coupons/'.$coupon->id, ['code' => 'VIP20', 'type' => 'percent', 'value' => 20, 'is_active' => 1])->assertRedirect();
        $this->assertNull($coupon->fresh()->category_ids);
        $this->assertNull($coupon->fresh()->product_ids);

        // Search and filters.
        Coupon::create(['code' => 'OLD', 'type' => 'fixed', 'value' => 5, 'expires_at' => now()->subDay(), 'is_active' => true]);
        $this->get('/admin/coupons?status=expired')->assertSee('OLD')->assertDontSee('VIP20');
        $this->get('/admin/coupons?q=vip')->assertSee('VIP20')->assertDontSee('OLD');
    }

    public function test_the_maximum_discount_caps_a_percentage_coupon_in_the_cart_and_on_the_order(): void
    {
        Coupon::create(['code' => 'HALF', 'type' => 'percent', 'value' => 50, 'max_discount' => 100, 'is_active' => true]);

        $order = $this->placeOrder('HALF');

        $this->assertSame('HALF', $order->coupon_code);
        $this->assertEquals(100.0, (float) $order->discount); // 50% of 1000 would be 500
        $this->assertEquals(900.0, (float) $order->subtotal - (float) $order->discount);
        $this->assertStringContainsString('up to', Coupon::where('code', 'HALF')->first()->summary);
    }

    public function test_a_coupon_limited_to_products_or_categories_only_discounts_those_lines(): void
    {
        $this->actingAs($this->customer);
        $coupon = Coupon::create(['code' => 'RINGS', 'type' => 'percent', 'value' => 10, 'is_active' => true, 'product_ids' => [$this->product->id]]);

        // The cart has only a chain: not valid.
        $this->post('/cart/add/test-chain', ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'RINGS'])->assertSessionHas('error', 'This coupon does not apply to the items in your cart.');

        // Add the ring: only the ring (1000) is discounted, not the chain.
        $this->post('/cart/add/test-ring', ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'RINGS'])->assertSessionHas('success');
        $this->post('/checkout', $this->shipping());
        $order = Order::latest('id')->first();
        $this->assertEquals(2000.0, (float) $order->subtotal);
        $this->assertEquals(100.0, (float) $order->discount);

        // A category match includes sub-categories: the Gold Jewellery group covers the ring but not the silver chain.
        $coupon->update(['product_ids' => null, 'category_ids' => [$this->product->category->parent_id]]);
        $this->post('/cart/add/test-ring', ['qty' => 1]);
        $this->post('/cart/add/test-chain', ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'RINGS'])->assertSessionHas('success');
        $this->post('/checkout', $this->shipping());
        $this->assertEquals(100.0, (float) Order::latest('id')->first()->discount);
    }

    public function test_per_customer_limit_needs_a_signed_in_customer_and_counts_their_orders(): void
    {
        Coupon::create(['code' => 'ONCE', 'type' => 'fixed', 'value' => 50, 'per_user_limit' => 1, 'is_active' => true]);

        // Guests cannot use a per-customer coupon.
        $this->post('/cart/add/test-ring', ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'ONCE'])->assertSessionHas('error', 'Please sign in to use this coupon.');

        $first = $this->placeOrder('ONCE');
        $this->assertSame('ONCE', $first->coupon_code);
        $this->assertSame(1, Coupon::where('code', 'ONCE')->first()->used_count);

        // The same customer cannot use it again ...
        $this->post('/cart/add/test-ring', ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'ONCE'])->assertSessionHas('error', 'You have already used this coupon.');

        // ... but cancelling the order gives the use back ...
        $this->post('/account/orders/'.$first->id.'/cancel')->assertRedirect();
        $this->post('/coupon/apply', ['code' => 'ONCE'])->assertSessionHas('success');

        // ... and another customer is not affected.
        $other = User::create(['name' => 'Other', 'email' => 'other@test.com', 'password' => 'password', 'role' => 'customer']);
        $order = $this->placeOrder('ONCE', $other);
        $this->assertSame('ONCE', $order->coupon_code);
    }

    public function test_coupon_is_checked_again_on_the_server_when_the_order_is_placed(): void
    {
        $coupon = Coupon::create(['code' => 'TEMP', 'type' => 'fixed', 'value' => 100, 'is_active' => true]);
        $this->actingAs($this->customer);
        $this->post('/cart/add/test-ring', ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'TEMP'])->assertSessionHas('success');

        // The admin switches it off (or it expires) before the customer pays: no discount may be taken.
        $coupon->update(['is_active' => false]);
        $this->post('/checkout', $this->shipping());
        $order = Order::latest('id')->first();
        $this->assertNull($order->coupon_code);
        $this->assertEquals(0.0, (float) $order->discount);
        $this->assertSame(0, $coupon->fresh()->used_count);

        // Used-up and minimum-order rules hold too.
        Coupon::create(['code' => 'FULL', 'type' => 'fixed', 'value' => 10, 'max_uses' => 1, 'used_count' => 1, 'is_active' => true]);
        Coupon::create(['code' => 'MIN', 'type' => 'fixed', 'value' => 10, 'min_order' => 99999, 'is_active' => true]);
        $this->post('/cart/add/test-ring', ['qty' => 1]);
        $this->post('/coupon/apply', ['code' => 'FULL'])->assertSessionHas('error');
        $this->post('/coupon/apply', ['code' => 'MIN'])->assertSessionHas('error');
        $this->post('/coupon/apply', ['code' => 'MISSING'])->assertSessionHas('error');
    }

    public function test_checkout_page_has_a_working_coupon_box(): void
    {
        Coupon::create(['code' => 'SAVE5', 'type' => 'fixed', 'value' => 5, 'is_active' => true]);
        $this->actingAs($this->customer);
        $this->post('/cart/add/test-ring', ['qty' => 1]);

        $html = $this->get('/checkout')->assertOk()->getContent();
        $this->assertStringContainsString('placeholder="Coupon code"', $html);
        $this->assertStringContainsString('action="'.route('coupon.apply').'"', $html);

        $this->from('/checkout')->post('/coupon/apply', ['code' => 'SAVE5'])->assertRedirect('/checkout');
        $this->get('/checkout')->assertSee('SAVE5')->assertSee('Remove coupon');

        $this->from('/checkout')->post('/coupon/remove')->assertRedirect('/checkout');
        $this->get('/checkout')->assertDontSee('Remove coupon');
    }

    // ------------------------------------------------------------------
    // Orders
    // ------------------------------------------------------------------

    public function test_order_status_flow_keeps_a_history_and_restores_stock_on_cancel(): void
    {
        $order = $this->placeOrder();
        $this->assertSame(9, $this->product->fresh()->stock);
        $this->assertSame('Order placed', $order->history()->get()->last()->note);

        $this->actingAs($this->admin);
        foreach (['confirmed', 'processing', 'shipped', 'delivered'] as $status) {
            $this->post('/admin/orders/'.$order->id.'/status', ['status' => $status])->assertSessionHas('success');
            $this->assertSame($status, $order->fresh()->status);
        }
        $this->assertNotNull($order->fresh()->delivered_at);
        $this->assertSame('verified', $order->fresh()->payment_status); // cash collected on delivery

        $timeline = $order->fresh()->history()->pluck('to_value')->all();
        foreach (['pending', 'confirmed', 'processing', 'shipped', 'delivered'] as $status) {
            $this->assertContains($status, $timeline);
        }

        // Delivered is final.
        $this->post('/admin/orders/'.$order->id.'/status', ['status' => 'cancelled'])->assertSessionHas('error');

        // A second order, cancelled: stock comes back and the cancel is logged.
        $second = $this->placeOrder();
        $this->actingAs($this->admin)->post('/admin/orders/'.$second->id.'/status', ['status' => 'cancelled'])->assertSessionHas('success');
        $this->assertSame(9, $this->product->fresh()->stock);
        $this->assertContains('cancelled', $second->fresh()->history()->pluck('to_value')->all());

        $this->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Order status')->assertSee('History')->assertSee('Confirmed');
    }

    public function test_shipping_details_are_saved_logged_and_shown_to_the_customer(): void
    {
        $order = $this->placeOrder();
        $this->actingAs($this->admin);

        $this->post('/admin/orders/'.$order->id.'/status', [
            'status' => 'confirmed', 'courier_name' => 'TCS', 'tracking_number' => 'TCS12345', 'tracking_url' => 'https://example.com/track/TCS12345',
            'estimated_delivery' => '2031-01-15', 'admin_note' => 'Call before delivery',
        ])->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('TCS', $order->courier_name);
        $this->assertSame('TCS12345', $order->tracking_number);
        $this->assertSame('2031-01-15', $order->estimated_delivery->toDateString());
        $this->assertSame('shipping', $order->history()->first()->type);

        // A bad tracking link is refused.
        $this->post('/admin/orders/'.$order->id.'/status', ['status' => 'confirmed', 'tracking_url' => 'not a url'])->assertSessionHasErrors('tracking_url');

        // The customer sees the delivery details and the updates, but never the internal note.
        $this->actingAs($this->customer);
        $this->get('/account/orders/'.$order->id)->assertOk()
            ->assertSee('TCS')->assertSee('TCS12345')->assertSee('Track your parcel')->assertSee('Jan 15, 2031')
            ->assertSee('Order updates')->assertSee('Confirmed')
            ->assertDontSee('Call before delivery');

        // Clearing the fields clears them (and is logged).
        $this->actingAs($this->admin)->post('/admin/orders/'.$order->id.'/status', ['status' => 'confirmed', 'courier_name' => '', 'tracking_number' => ''])->assertSessionHas('success');
        $this->assertNull($order->fresh()->courier_name);
        $this->assertNull($order->fresh()->tracking_number);
    }

    public function test_payment_status_and_method_can_be_edited_and_are_logged(): void
    {
        Storage::fake('local');
        $this->actingAs($this->customer);
        $this->post('/cart/add/test-ring', ['qty' => 1]);
        $this->post('/checkout', $this->shipping(['payment_method' => 'bank', 'bank_account_id' => $this->bank->id, 'payment_reference' => 'T1', 'payer_name' => 'C']) + ['payment_screenshot' => UploadedFile::fake()->image('r.png')]);
        $order = Order::latest('id')->first();
        $this->assertSame('submitted', $order->payment_status);

        $this->actingAs($this->admin);
        // Rejecting needs a reason shown to the customer.
        $this->post('/admin/orders/'.$order->id.'/payment', ['payment_status' => 'rejected', 'payment_method' => 'bank'])->assertSessionHasErrors('payment_note');
        $this->post('/admin/orders/'.$order->id.'/payment', ['payment_status' => 'bogus', 'payment_method' => 'bank'])->assertSessionHasErrors('payment_status');

        $this->post('/admin/orders/'.$order->id.'/payment', ['payment_status' => 'verified', 'payment_method' => 'easypaisa'])->assertSessionHas('success');
        $order->refresh();
        $this->assertSame('verified', $order->payment_status);
        $this->assertSame('easypaisa', $order->payment_method);
        $this->assertSame('processing', $order->status); // verifying moves a pending order on
        $this->assertNotNull($order->payment_verified_at);
        $this->assertTrue($order->history()->where('type', 'payment')->exists());

        $this->post('/admin/orders/'.$order->id.'/payment', ['payment_status' => 'rejected', 'payment_method' => 'easypaisa', 'payment_note' => 'Amount does not match'])->assertSessionHas('success');
        $this->assertSame('Amount does not match', $order->fresh()->payment_note);
    }

    public function test_invoices_are_printable_for_the_admin_and_the_owner_only(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->admin)->get('/admin/orders/'.$order->id.'/invoice')
            ->assertOk()->assertSee($order->order_number)->assertSee('Test Ring')->assertSee('Print / Save as PDF')->assertSee('noindex', false);

        $this->actingAs($this->customer)->get('/account/orders/'.$order->id.'/invoice')->assertOk()->assertSee($order->order_number);

        $stranger = User::create(['name' => 'Stranger', 'email' => 's@test.com', 'password' => 'password', 'role' => 'customer']);
        $this->actingAs($stranger)->get('/account/orders/'.$order->id.'/invoice')->assertForbidden();
    }

    public function test_orders_can_be_filtered_by_date_status_and_number_and_exported(): void
    {
        $old = $this->placeOrder();
        $old->forceFill(['created_at' => now()->subDays(30)])->save();
        $recent = $this->placeOrder();
        $this->actingAs($this->admin);

        $from = now()->subDays(5)->toDateString();
        $this->get('/admin/orders?from='.$from)->assertOk()->assertSee($recent->order_number)->assertDontSee($old->order_number);
        $this->get('/admin/orders?to='.now()->subDays(10)->toDateString())->assertSee($old->order_number)->assertDontSee($recent->order_number);
        $this->get('/admin/orders?q='.$old->order_number)->assertSee($old->order_number)->assertDontSee($recent->order_number);
        $this->get('/admin/orders?status=shipped')->assertDontSee($recent->order_number);

        $csv = $this->get('/admin/orders/export?from='.$from);
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $body = $csv->streamedContent();
        $this->assertStringContainsString('Order,Placed,Status', $body);
        $this->assertStringContainsString($recent->order_number, $body);
        $this->assertStringNotContainsString($old->order_number, $body);
    }

    // ------------------------------------------------------------------
    // SEO
    // ------------------------------------------------------------------

    public function test_product_category_and_article_seo_fields_replace_the_generated_tags(): void
    {
        Setting::set('hide_from_search', '0');
        $this->actingAs($this->admin);

        $this->put('/admin/products/'.$this->product->slug, [
            'name' => 'Test Ring', 'category_id' => $this->product->category_id, 'price' => 1000, 'stock' => 10, 'is_active' => 1, 'pricing_method' => 'fixed',
            'meta_title' => 'Custom Ring Title', 'meta_description' => 'A custom description for the ring.', 'canonical_url' => 'https://laxjewellers.com/product/test-ring',
            'image_alt' => 'A shiny test ring',
        ])->assertRedirect();

        $html = $this->get('/product/test-ring')->assertOk()->getContent();
        $this->assertStringContainsString('<title>Custom Ring Title</title>', $html);
        $this->assertStringContainsString('content="A custom description for the ring."', $html);
        $this->assertStringContainsString('<link rel="canonical" href="https://laxjewellers.com/product/test-ring">', $html);
        $this->assertStringContainsString('content="index, follow', $html);

        // noindex: the robots tag changes and the page leaves the sitemap.
        $this->put('/admin/products/'.$this->product->slug, [
            'name' => 'Test Ring', 'category_id' => $this->product->category_id, 'price' => 1000, 'stock' => 10, 'is_active' => 1, 'pricing_method' => 'fixed', 'noindex' => 1, 'meta_title' => '', 'meta_description' => '', 'canonical_url' => '',
        ])->assertRedirect();
        $this->assertTrue($this->product->fresh()->noindex);
        $this->assertNull($this->product->fresh()->meta_title); // empty means "automatic" again
        $this->assertStringContainsString('content="noindex, follow"', $this->get('/product/test-ring')->getContent());
        $sitemap = $this->get('/sitemap.xml')->getContent();
        $this->assertStringNotContainsString('/product/test-ring', $sitemap);
        $this->assertStringContainsString('/product/test-chain', $sitemap);

        // Validation.
        $this->put('/admin/products/'.$this->product->slug, [
            'name' => 'Test Ring', 'category_id' => $this->product->category_id, 'price' => 1000, 'stock' => 10, 'pricing_method' => 'fixed', 'canonical_url' => 'nonsense',
        ])->assertSessionHasErrors('canonical_url');

        // Category.
        $rings = $this->product->category;
        $this->put('/admin/categories/'.$rings->id, ['name' => $rings->name, 'meta_title' => 'Rings SEO Title', 'meta_description' => 'Rings SEO description', 'is_active' => 1])->assertRedirect();
        $this->assertStringContainsString('<title>Rings SEO Title</title>', $this->get($rings->url)->getContent());

        // Article.
        $post = Post::create(['type' => 'blog', 'title' => 'Hello gold', 'slug' => 'hello-gold', 'body' => 'Body text', 'is_published' => true, 'published_at' => now()->subHour()]);
        $this->put('/admin/posts/'.$post->id, ['type' => 'blog', 'title' => 'Hello gold', 'body' => 'Body text', 'author_name' => 'LAX', 'is_published' => 1, 'meta_title' => 'Post SEO Title', 'image_alt' => 'Gold bars on a table', 'noindex' => 1, 'is_featured' => 1])->assertRedirect();
        $page = $this->get('/blogs/hello-gold')->getContent();
        $this->assertStringContainsString('<title>Post SEO Title</title>', $page);
        $this->assertStringContainsString('noindex, follow', $page);
        $this->assertStringNotContainsString('/blogs/hello-gold', $this->get('/sitemap.xml')->getContent());
        $this->assertTrue($post->fresh()->is_featured);
    }

    public function test_site_page_seo_screen_changes_titles_and_descriptions(): void
    {
        Setting::set('hide_from_search', '0');
        $this->actingAs($this->admin);
        $this->get('/admin/seo')->assertOk()->assertSee('Gold rate')->assertSee('Home page');

        $this->post('/admin/seo', ['seo_rate_gold_title' => 'Gold Rate Today in Pakistan | LAX', 'seo_rate_gold_description' => 'Custom gold rate description.', 'seo_home_title' => 'LAX Jewellers Custom Home', 'seo_rate_silver_noindex' => 1])->assertSessionHas('success');

        $gold = $this->get('/gold-rate')->getContent();
        $this->assertStringContainsString('<title>Gold Rate Today in Pakistan | LAX</title>', $gold);
        $this->assertStringContainsString('content="Custom gold rate description."', $gold);
        $this->assertStringContainsString('<title>LAX Jewellers Custom Home</title>', $this->get('/')->getContent());
        $this->assertStringContainsString('noindex, follow', $this->get('/silver-rate')->getContent());
        $this->assertStringContainsString('index, follow', $this->get('/diamond-rate')->getContent()); // untouched page

        // Emptying a box goes back to the automatic title.
        $this->post('/admin/seo', ['seo_rate_gold_title' => ''])->assertSessionHas('success');
        $this->assertStringNotContainsString('Gold Rate Today in Pakistan | LAX</title>', $this->get('/gold-rate')->getContent());

        $this->post('/admin/seo', ['seo_rate_gold_canonical' => 'nope'])->assertSessionHasErrors('seo_rate_gold_canonical');
        $this->post('/admin/seo', ['seo_rate_gold_title' => str_repeat('x', 80)])->assertSessionHasErrors('seo_rate_gold_title');

        // robots.txt and the sitemap keep working.
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/gold-rate');
    }

    public function test_image_alt_text_is_used_on_the_storefront(): void
    {
        $this->product->update(['image' => 'https://example.test/ring.jpg', 'image_alt' => 'Hand-finished test ring']);
        $this->get('/gold-jewellery/rings')->assertSee('alt="Hand-finished test ring"', false);
        $this->get('/product/test-ring')->assertOk();
    }

    // ------------------------------------------------------------------
    // Editable pages
    // ------------------------------------------------------------------

    public function test_admin_manages_policy_pages_that_appear_on_the_site(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/pages', ['title' => 'Shipping policy', 'body' => "## Delivery\n\nWe ship **free** over Rs. 50,000.", 'is_published' => 1, 'show_in_footer' => 1, 'meta_title' => 'Shipping policy | LAX'])
            ->assertRedirect(route('admin.pages.index'));
        $page = Page::where('slug', 'shipping-policy')->firstOrFail();

        $html = $this->get('/pages/shipping-policy')->assertOk()->assertSee('<h2>Delivery</h2>', false)->assertSee('<strong>free</strong>', false)->getContent();
        $this->assertStringContainsString('<title>Shipping policy | LAX</title>', $html);
        $this->get('/')->assertSee('/pages/shipping-policy', false)->assertSee('Shipping policy');
        $this->assertStringContainsString('/pages/shipping-policy', $this->get('/sitemap.xml')->getContent());

        // Raw HTML is stripped.
        $this->put('/admin/pages/'.$page->id, ['title' => 'Shipping policy', 'body' => 'Safe <script>alert(1)</script> text', 'is_published' => 1])->assertRedirect();
        $this->assertStringNotContainsString('<script>alert', $this->get('/pages/shipping-policy')->getContent());

        // Hidden from the footer, then a draft: gone from the site.
        $this->put('/admin/pages/'.$page->id, ['title' => 'Shipping policy', 'body' => 'Text', 'is_published' => 1])->assertRedirect();
        $this->assertStringNotContainsString('/pages/shipping-policy', $this->get('/')->getContent());
        $this->put('/admin/pages/'.$page->id, ['title' => 'Shipping policy', 'body' => 'Text'])->assertRedirect();
        $this->get('/pages/shipping-policy')->assertNotFound();

        // Validation, duplicate titles get their own address, deleting works.
        $this->post('/admin/pages', ['title' => '', 'body' => ''])->assertSessionHasErrors(['title', 'body']);
        $this->post('/admin/pages', ['title' => 'Shipping policy', 'body' => 'Another', 'is_published' => 1])->assertRedirect();
        $this->assertTrue(Page::where('slug', 'shipping-policy-2')->exists());
        $this->delete('/admin/pages/'.$page->id)->assertRedirect();
        $this->assertFalse(Page::whereKey($page->id)->exists());
        $this->get('/admin/pages')->assertOk();
    }

    // ------------------------------------------------------------------
    // Settings: social links, hours, hero text
    // ------------------------------------------------------------------

    public function test_social_links_opening_hours_and_hero_text_come_from_settings(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/settings', [
            'facebook_url' => 'https://facebook.com/laxjeweller', 'tiktok_url' => 'https://www.tiktok.com/@laxjeweller', 'whatsapp_number' => '+92 326 1167111',
            'opening_hours' => 'Mon–Sat, 11am to 9pm', 'hero1_title' => 'Brand new *headline* here', 'hero2_button1' => 'See everything',
        ])->assertSessionHas('success');

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('href="https://facebook.com/laxjeweller"', $home);
        $this->assertStringContainsString('href="https://www.tiktok.com/@laxjeweller"', $home);
        $this->assertStringContainsString('https://wa.me/923261167111', $home);
        $this->assertStringContainsString('Mon–Sat, 11am to 9pm', $home);
        $this->assertStringContainsString('<span>Brand</span> <span>new</span> <span><em>headline</em></span> <span>here</span>', $home);
        $this->assertStringContainsString('See everything', $home);
        $this->assertStringContainsString('"sameAs"', $home); // structured data lists the profiles
        $this->get('/contact')->assertSee('Opening hours')->assertSee('Mon–Sat, 11am to 9pm');

        // Empty means "use the built-in wording" again; bad links are refused.
        $this->post('/admin/settings', ['hero1_title' => ''])->assertSessionHas('success');
        $this->assertStringContainsString('<span><em>Moment</em></span>', $this->get('/')->getContent());
        $this->post('/admin/settings', ['facebook_url' => 'not a url'])->assertSessionHasErrors('facebook_url');
        $this->post('/admin/settings', ['whatsapp_number' => 'call me'])->assertSessionHasErrors('whatsapp_number');
        $this->post('/admin/settings', ['tax_rate' => 150])->assertSessionHasErrors('tax_rate');
    }

    // ------------------------------------------------------------------
    // Diamond rates
    // ------------------------------------------------------------------

    public function test_diamond_rates_set_in_the_admin_show_on_the_website(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin/diamond-rates')->assertOk()->assertSee('Rates (PKR)');

        $this->post('/admin/diamond-rates', [
            'rows' => [['label' => '0.50 ct, G–H, VS', 'low' => 250000, 'high' => 400000, 'unit' => 'carat'], ['label' => '', 'low' => '', 'high' => '', 'unit' => 'carat']],
            'updated_on' => '2031-03-01', 'source' => 'LAX price list', 'note' => 'Indicative only.',
        ])->assertSessionHas('success');
        $manual = DiamondRates::manual();
        $this->assertCount(1, $manual['rows']);

        foreach (['/rates', '/diamond-rate'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('0.50 ct, G–H, VS', $html, $url);
            $this->assertStringContainsString('Rs 250,000 – Rs 400,000', $html, $url);
            $this->assertStringContainsString('Valid as of 1 March 2031', $html, $url);
            $this->assertStringContainsString('Set by LAX Jewellers', $html, $url);
            $this->assertStringContainsString('Indicative only.', $html, $url);
        }

        // Validation: incomplete or reversed lines are refused and nothing changes.
        $this->post('/admin/diamond-rates', ['rows' => [['label' => 'Half', 'low' => 500, 'high' => 100, 'unit' => 'carat']]])->assertSessionHasErrors('rows');
        $this->post('/admin/diamond-rates', ['rows' => [['label' => 'Half', 'low' => 500, 'high' => '', 'unit' => 'carat']]])->assertSessionHasErrors('rows');
        $this->post('/admin/diamond-rates', ['rows' => [['label' => 'Half', 'low' => 1, 'high' => 2, 'unit' => 'bogus']]])->assertSessionHasErrors('rows.0.unit');
        $this->assertCount(1, DiamondRates::manual()['rows']);

        // Clearing every line returns to the converted guide.
        $this->post('/admin/diamond-rates', ['rows' => []])->assertSessionHas('success');
        $this->assertNull(DiamondRates::manual());
        $this->assertStringNotContainsString('Set by LAX Jewellers', $this->get('/diamond-rate')->getContent());
    }

    // ------------------------------------------------------------------
    // Products & customers
    // ------------------------------------------------------------------

    public function test_stock_visibility_and_featured_can_be_changed_from_the_product_list(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin/products')->assertOk()->assertSee('Test Ring');

        $this->post('/admin/products/'.$this->product->slug.'/quick', ['stock' => 3, 'is_featured' => 1])->assertSessionHas('success');
        $fresh = $this->product->fresh();
        $this->assertSame(3, $fresh->stock);
        $this->assertTrue($fresh->is_featured);
        $this->assertFalse($fresh->is_active); // the "Visible" box was not ticked
        $this->get('/product/test-ring')->assertNotFound();

        $this->post('/admin/products/'.$this->product->slug.'/quick', ['stock' => 3, 'is_active' => 1])->assertSessionHas('success');
        $this->get('/product/test-ring')->assertOk();

        $this->post('/admin/products/'.$this->product->slug.'/quick', ['stock' => -2])->assertSessionHasErrors('stock');
        $this->post('/admin/products/'.$this->product->slug.'/quick', ['stock' => 'many'])->assertSessionHasErrors('stock');
        $this->assertSame(3, $this->product->fresh()->stock);
    }

    public function test_customers_can_be_filtered_edited_and_blocked(): void
    {
        $buyer = $this->customer;
        $this->placeOrder();
        $lurker = User::create(['name' => 'Lurker', 'email' => 'lurker@test.com', 'password' => 'password', 'role' => 'customer']);
        $this->actingAs($this->admin);

        $this->get('/admin/customers?orders=with')->assertSee('customer@test.com')->assertDontSee('lurker@test.com');
        $this->get('/admin/customers?orders=none')->assertSee('lurker@test.com')->assertDontSee('customer@test.com');

        $this->post('/admin/customers/'.$lurker->id.'/toggle-block')->assertSessionHas('success');
        $this->get('/admin/customers?status=blocked')->assertSee('lurker@test.com')->assertDontSee('customer@test.com');
        $this->get('/admin/customers?status=active')->assertSee('customer@test.com')->assertDontSee('lurker@test.com');

        $this->get('/admin/customers/'.$buyer->id)->assertOk()->assertSee('Contact details');
        $this->put('/admin/customers/'.$buyer->id, ['name' => 'Renamed Buyer', 'email' => 'buyer2@test.com', 'phone' => '0345'])->assertSessionHas('success');
        $this->assertSame('Renamed Buyer', $buyer->fresh()->name);
        $this->assertSame('0345', $buyer->fresh()->phone);

        // E-mail must stay unique; admins cannot be edited here.
        $this->put('/admin/customers/'.$buyer->id, ['name' => 'X', 'email' => 'lurker@test.com'])->assertSessionHasErrors('email');
        $this->put('/admin/customers/'.$this->admin->id, ['name' => 'Hack', 'email' => 'admin@test.com'])->assertForbidden();
    }
}
