<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Messages appear where they matter, checkout fields say what is missing, and the coupon list is one collapsed button. */
class NoticesCheckoutAndCouponDropdownTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    protected function customer(): User
    {
        return User::create(['name' => 'Customer', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
    }

    protected function product(string $group, string $slug, float $price, array $attributes = []): Product
    {
        static $n = 0;
        $n++;
        $category = Category::where('slug', $slug)->whereHas('parent', fn ($q) => $q->where('slug', $group))->firstOrFail();

        return Product::create($attributes + ['category_id' => $category->id, 'name' => "Notice Piece {$n}", 'slug' => "notice-piece-{$n}", 'price' => $price, 'stock' => 30, 'is_active' => true]);
    }

    protected function silver(float $price): Product
    {
        return $this->product('silver-jewellery', 'sets', $price, ['metal' => 'Silver', 'purity' => '925', 'weight' => 20, 'weight_unit' => 'gram']);
    }

    protected function gold(float $price, float $tola): Product
    {
        return $this->product('gold-jewellery', 'sets', $price, ['metal' => 'Gold', 'purity' => '22K', 'weight' => $tola, 'weight_unit' => 'tola']);
    }

    protected function goldBar(float $price = 10000): Product
    {
        return $this->product('gold-bars', '1-gram', $price, ['metal' => 'Gold', 'purity' => '24K', 'weight' => 1, 'weight_unit' => 'gram']);
    }

    /** The coupon section of a page, so assertions look only inside it. */
    protected function couponSection(string $html): string
    {
        $start = strpos($html, 'data-coupon-section');
        $this->assertNotFalse($start, 'the page has a coupon section');

        // to the end of the section: up to the next summary row or the checkout button
        $rest = substr($html, $start);
        $end = preg_match('/<div class="sum-row|<a href="[^"]*checkout"|<button type="submit" class="btn btn-solid"/', $rest, $m, PREG_OFFSET_CAPTURE, 200) ? $m[0][1] : strlen($rest);

        return substr($rest, 0, $end);
    }

    protected function bank(): BankAccount
    {
        return BankAccount::create(['bank_name' => 'Test Bank', 'account_name' => 'Store', 'account_number' => '123456']);
    }

    protected function startCheckout(): void
    {
        $this->actingAs($this->customer());
        $this->bank();
        $this->post('/cart/add/'.$this->silver(70000)->slug, ['qty' => 1]);
    }

    // ------------------------------------------------------------------
    // Notices appear in context
    // ------------------------------------------------------------------

    public function test_no_public_page_uses_the_floating_corner_stack(): void
    {
        $this->actingAs($this->customer());
        $bar = $this->goldBar();
        $this->post('/cart/add/'.$bar->slug, ['qty' => 1]);

        foreach (['/', '/cart', '/checkout', '/gold-bars', '/product/'.$bar->slug, '/account/wishlist'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('flash-stack')->assertDontSee('id="flashStack"', false);
        }
    }

    public function test_add_to_cart_from_the_product_page_confirms_under_the_button(): void
    {
        $this->actingAs($this->customer());
        $bar = $this->goldBar();

        $this->from('/product/'.$bar->slug)->post('/cart/add/'.$bar->slug, ['qty' => 1, 'notice_zone' => 'buy'])
            ->assertRedirect('/product/'.$bar->slug)->assertSessionHas('flash_zone', 'buy');

        $html = $this->get('/product/'.$bar->slug)->assertOk()->getContent();
        $this->assertStringContainsString('data-zone="buy"', $html);
        $this->assertStringContainsString($bar->name.' added to your cart.', $html);
        $this->assertGreaterThan(strpos($html, 'id="buyForm"'), strpos($html, 'data-zone="buy"'), 'the confirmation sits after (under) the buy form');
        $this->assertStringNotContainsString('data-zone="bubble"', $html);
        $this->assertStringNotContainsString('page-notice', $html);
    }

    public function test_add_to_cart_from_a_listing_confirms_by_the_cart_icon_with_a_link_to_the_cart(): void
    {
        $this->actingAs($this->customer());
        $bar = $this->goldBar();

        $this->from('/gold-bars')->post('/cart/add/'.$bar->slug, ['qty' => 1])->assertRedirect('/gold-bars')->assertSessionHas('flash_zone', 'bubble');

        $html = $this->get('/gold-bars')->assertOk()->getContent();
        $this->assertStringContainsString('notice-bubble', $html);
        $this->assertStringContainsString($bar->name.' added to your cart.', $html);
        $this->assertStringContainsString('View cart', $html);
        // inside the header's action area, not in a corner stack
        $this->assertGreaterThan(strpos($html, 'class="nav-actions"'), strpos($html, 'notice-bubble'));
        $this->assertLessThan(strpos($html, '</nav>'), strpos($html, 'notice-bubble'));
    }

    public function test_stock_errors_show_next_to_the_product_not_in_a_corner(): void
    {
        $this->actingAs($this->customer());
        $bar = $this->goldBar();
        $bar->update(['stock' => 1]);
        $this->post('/cart/add/'.$bar->slug, ['qty' => 1]);

        $this->from('/product/'.$bar->slug)->post('/cart/add/'.$bar->slug, ['qty' => 1, 'notice_zone' => 'buy'])->assertSessionHas('error');
        $html = $this->get('/product/'.$bar->slug)->assertOk()->getContent();
        $this->assertStringContainsString('notice notice-error', $html);
        $this->assertStringContainsString('You already have the maximum available quantity', $html);
        $this->assertStringContainsString('data-zone="buy"', $html);
    }

    public function test_cart_page_messages_are_inline_on_the_cart_page(): void
    {
        $this->actingAs($this->customer());
        $bar = $this->goldBar();
        $this->post('/cart/add/'.$bar->slug, ['qty' => 1]);

        $this->post('/cart/remove/p'.$bar->id)->assertRedirect(route('cart.index'))->assertSessionHas('flash_zone', 'cartpage');
        $html = $this->get('/cart')->assertOk()->getContent();
        $this->assertStringContainsString('data-zone="cartpage"', $html);
        $this->assertStringContainsString('removed from your cart.', $html);
    }

    public function test_contact_and_newsletter_confirmations_appear_at_their_forms(): void
    {
        $this->from('/contact')->post('/contact', ['name' => 'Aisha', 'email' => 'a@test.com', 'message' => 'Hello, I have a question about a bar.'])->assertSessionHas('flash_zone', 'contact');
        $html = $this->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('data-zone="contact"', $html);
        $this->assertGreaterThan(strpos($html, 'Send a message'), strpos($html, 'data-zone="contact"'));

        $this->from('/')->post('/newsletter', ['email' => 'new@test.com'])->assertSessionHas('flash_zone', 'newsletter');
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-zone="newsletter"', $home);
        $this->assertGreaterThan(strpos($home, 'class="newsletter"'), strpos($home, 'data-zone="newsletter"'));
    }

    public function test_a_message_with_no_particular_place_is_a_quiet_banner_in_the_page_flow(): void
    {
        $user = $this->customer();
        $this->actingAs($user)->post('/account/password', ['current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1']);
        $html = $this->get('/account')->assertOk()->getContent();
        $this->assertStringContainsString('page-notice', $html);
        $this->assertStringNotContainsString('flash-stack', $html);
    }

    // ------------------------------------------------------------------
    // Checkout validation (the server checks everything; the page marks it)
    // ------------------------------------------------------------------

    public function test_submitting_checkout_empty_marks_every_missing_field_with_its_own_message(): void
    {
        $this->startCheckout();

        $empty = ['ship_name' => '', 'ship_phone' => '', 'ship_address' => '', 'ship_city' => '', 'ship_country' => '', 'payment_method' => 'bank'];
        // The server's own answer, field by field...
        $this->post('/checkout', $empty)->assertSessionHasErrors(['ship_name' => 'Please enter your full name.', 'ship_phone' => 'Please enter your phone number.', 'ship_address' => 'Please enter your street address.', 'ship_city' => 'Please enter your city.', 'ship_country' => 'Please enter your country.']);
        // ...and what the page shows after the form is sent back.
        $this->from('/checkout')->post('/checkout', $empty)->assertRedirect('/checkout');
        $this->assertSame(0, Order::count());

        $html = $this->get('/checkout')->assertOk()->getContent();
        foreach (['ship_name', 'ship_phone', 'ship_address', 'ship_city', 'ship_country'] as $field) {
            $this->assertMatchesRegularExpression('/<div class="field[^"]*has-error[^"]*">\s*<label for="'.$field.'">/', $html, "$field is highlighted");
        }
        foreach (['Please enter your full name.', 'Please enter your phone number.', 'Please enter your street address.', 'Please enter your city.'] as $message) {
            $this->assertStringContainsString('<span class="field-error">'.$message.'</span>', $html);
        }
        $this->assertMatchesRegularExpression('/upload-box\s+has-error/', $html);
        // one short line by the button, no generic pop-up and no top banner
        $this->assertStringNotContainsString('flash-stack', $html);
        $this->assertStringNotContainsString('Please review the highlighted fields below.', $html);
        $this->assertMatchesRegularExpression('/id="coFormNotice" role="alert"\s*>/', $html);
    }

    public function test_partly_filled_checkout_only_flags_what_is_missing_and_keeps_what_was_typed(): void
    {
        $this->startCheckout();

        $partial = ['ship_name' => 'Ayesha Khan', 'ship_phone' => '0300 1234567', 'ship_address' => '', 'ship_city' => '', 'ship_country' => 'Pakistan', 'payment_method' => 'cod'];
        $this->post('/checkout', $partial)->assertSessionHasErrors(['ship_address', 'ship_city'])->assertSessionDoesntHaveErrors(['ship_name', 'ship_phone', 'ship_country']);
        $this->from('/checkout')->post('/checkout', $partial);

        $html = $this->get('/checkout')->assertOk()->getContent();
        $this->assertStringContainsString('value="Ayesha Khan"', $html);
        $this->assertStringContainsString('value="0300 1234567"', $html);
        $this->assertMatchesRegularExpression('/has-error[^"]*">\s*<label for="ship_address">/', $html);
        $this->assertDoesNotMatchRegularExpression('/has-error[^"]*">\s*<label for="ship_name">/', $html);
        $this->assertDoesNotMatchRegularExpression('/has-error[^"]*">\s*<label for="ship_phone">/', $html);
    }

    public function test_an_invalid_phone_number_is_refused_with_a_clear_message(): void
    {
        $this->startCheckout();
        $base = ['ship_name' => 'Ayesha', 'ship_address' => 'Street 1', 'ship_city' => 'Lahore', 'ship_country' => 'Pakistan', 'payment_method' => 'cod'];

        foreach (['abc', '12345', '0300-ABCDEFG', 'phone!'] as $bad) {
            $this->post('/checkout', $base + ['ship_phone' => $bad])->assertSessionHasErrors(['ship_phone' => 'Please enter a valid phone number, for example 0300 1234567.']);
        }
        $this->assertSame(0, Order::count());

        foreach (['0300 1234567', '+92 300 1234567', '(042) 111-222-333'] as $good) {
            $this->post('/checkout', $base + ['ship_phone' => $good])->assertSessionDoesntHaveErrors('ship_phone');
        }
    }

    public function test_online_payment_needs_its_receipt_details_but_cash_on_delivery_does_not(): void
    {
        $this->startCheckout();
        $shipping = ['ship_name' => 'Ayesha', 'ship_phone' => '0300 1234567', 'ship_address' => 'Street 1', 'ship_city' => 'Lahore', 'ship_country' => 'Pakistan'];

        $this->post('/checkout', $shipping + ['payment_method' => 'bank'])->assertSessionHasErrors(['bank_account_id', 'payment_reference', 'payer_name', 'payment_screenshot']);
        $this->post('/checkout', $shipping + ['payment_method' => 'cod'])->assertSessionDoesntHaveErrors();
        $this->assertSame(1, Order::count());
    }

    public function test_the_page_script_validates_before_submitting_and_jumps_to_the_first_error(): void
    {
        $js = file_get_contents(public_path('js/eluxee.js'));
        foreach (['Please enter your full name.', 'Please enter your phone number.', 'Please enter your street address.', 'Please enter your city.', 'e.preventDefault()', "scrollIntoView({ behavior: 'smooth', block: 'center' })", 'first.focus', 'has-error', 'aria-invalid'] as $needle) {
            $this->assertStringContainsString($needle, $js, $needle);
        }
        $this->startCheckout();
        $this->get('/checkout')->assertOk()->assertSee('id="checkoutForm" novalidate', false);
    }

    // ------------------------------------------------------------------
    // The coupon dropdown
    // ------------------------------------------------------------------

    public function test_the_coupon_list_is_one_collapsed_button_on_the_cart_and_checkout(): void
    {
        $this->startCheckout();

        foreach (['/cart', '/checkout'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'Check Your Available Coupons'), $page);
            $this->assertStringContainsString('aria-expanded="false" aria-controls="couponOffers"', $html, $page);
            $this->assertStringContainsString('id="couponOffers" hidden', $html, $page);   // collapsed until it is clicked
            $this->assertLessThan(strpos($html, 'id="couponOffers"'), strpos($html, 'Check Your Available Coupons'), $page);
        }
        $this->assertStringContainsString('data-toggle', file_get_contents(public_path('js/eluxee.js')));
    }

    public function test_a_silver_cart_lists_only_the_silver_coupons(): void
    {
        $this->actingAs($this->customer());
        $this->post('/cart/add/'.$this->silver(70000)->slug, ['qty' => 1]);

        foreach (['/cart', '/checkout'] as $page) {
            $section = $this->couponSection($this->get($page)->assertOk()->getContent());
            foreach (['SILVER5000', 'SILVER6', 'SILVER10'] as $code) {
                $this->assertStringContainsString('data-code="'.$code.'"', $section, "$page $code");
            }
            $this->assertStringNotContainsString('GOLD3', $section, $page);
            $this->assertStringNotContainsString('GOLDPACK40', $section, $page);
        }
    }

    public function test_a_gold_jewellery_cart_lists_only_gold3_and_only_for_five_tola_pieces(): void
    {
        $this->actingAs($this->customer());
        $five = $this->gold(300000, 5);
        $this->post('/cart/add/'.$five->slug, ['qty' => 1]);

        $section = $this->couponSection($this->get('/cart')->assertOk()->getContent());
        $this->assertStringContainsString('data-code="GOLD3"', $section);
        foreach (['SILVER5000', 'SILVER6', 'SILVER10', 'GOLDPACK40'] as $code) {
            $this->assertStringNotContainsString($code, $section, $code);
        }

        // A lighter piece does not qualify, so nothing relevant is offered.
        $this->post('/cart/remove/p'.$five->id);
        $this->post('/cart/add/'.$this->gold(150000, 2)->slug, ['qty' => 1]);
        $section = $this->couponSection($this->get('/cart')->assertOk()->getContent());
        $this->assertStringContainsString('No coupons are currently available for your cart.', $section);
        $this->assertStringNotContainsString('data-code=', $section);
    }

    public function test_a_gold_bar_cart_lists_only_the_gold_bar_coupon(): void
    {
        $this->actingAs($this->customer());
        $this->post('/cart/add/'.$this->goldBar()->slug, ['qty' => 5]);

        $section = $this->couponSection($this->get('/checkout')->assertOk()->getContent());
        $this->assertStringContainsString('data-code="GOLDPACK40"', $section);
        $this->assertStringContainsString('40% OFF Packaging', $section);
        foreach (['SILVER5000', 'SILVER6', 'SILVER10', 'GOLD3'] as $code) {
            $this->assertStringNotContainsString($code, $section, $code);
        }
    }

    public function test_a_mixed_cart_counts_only_the_matching_category_towards_each_minimum(): void
    {
        $this->actingAs($this->customer());
        $this->post('/cart/add/'.$this->silver(40000)->slug, ['qty' => 1]);
        $this->post('/cart/add/'.$this->gold(500000, 6)->slug, ['qty' => 1]);
        $this->post('/cart/add/'.$this->goldBar()->slug, ['qty' => 2]);

        $section = $this->couponSection($this->get('/cart')->assertOk()->getContent());
        // gold and bars do not count towards the silver minimums
        $this->assertStringContainsString('Add Rs. 25,000 more of Silver Jewellery to unlock this offer.', $section);
        $this->assertStringContainsString('Add Rs. 60,000 more of Silver Jewellery to unlock this offer.', $section);
        $this->assertStringContainsString('data-code="GOLD3"', $section);                    // the 6 tola gold piece qualifies
        $this->assertStringContainsString('Add 3 more eligible Gold Bars to unlock this offer.', $section); // only 2 of the 5 bars
        // only the offers that can be used right now get an Apply button
        $this->assertSame(1, substr_count($section, 'co-offer-apply'));
    }

    public function test_applying_a_coupon_shows_the_result_in_the_coupon_section_and_updates_the_summary(): void
    {
        $this->actingAs($this->customer());
        $this->post('/cart/add/'.$this->silver(80000)->slug, ['qty' => 1]);

        // from an offer card
        $this->from('/cart')->post('/coupon/apply', ['offer_code' => 'SILVER5000'])->assertSessionHas('flash_zone', 'coupon')->assertSessionHas('success');
        $html = $this->get('/cart')->assertOk()->getContent();
        $section = $this->couponSection($html);
        $this->assertStringContainsString('data-zone="coupon"', $section);
        $this->assertStringContainsString('Coupon SILVER5000 applied', $section);
        $this->assertStringContainsString('Applied ✓', $section);
        $this->assertStringContainsString('Discount (SILVER5000)', $html);
        $this->assertStringContainsString('Rs. 75,000', $html);       // 80,000 - 5,000

        // removing it
        $this->from('/cart')->post('/coupon/remove')->assertSessionHas('flash_zone', 'coupon');
        $this->assertStringContainsString('Coupon removed.', $this->couponSection($this->get('/cart')->getContent()));
    }

    public function test_coupon_errors_appear_inside_the_coupon_section_on_cart_and_checkout(): void
    {
        $this->actingAs($this->customer());
        $this->bank();
        $this->post('/cart/add/'.$this->silver(50000)->slug, ['qty' => 1]);

        foreach (['/cart', '/checkout'] as $page) {
            // wrong code
            $this->from($page)->post('/coupon/apply', ['code' => 'NOPE'])->assertRedirect($page)->assertSessionHas('flash_zone', 'coupon');
            $section = $this->couponSection($this->get($page)->assertOk()->getContent());
            $this->assertStringContainsString('notice notice-error', $section, $page);
            $this->assertStringContainsString('That coupon code is not valid.', $section, $page);

            // valid code, but the cart is not eligible (backend rule)
            $this->from($page)->post('/coupon/apply', ['code' => 'SILVER6']);
            $this->assertStringContainsString('needs at least Rs. 100,000 of Silver Jewellery', $this->couponSection($this->get($page)->getContent()), $page);

            // an empty box
            $this->from($page)->post('/coupon/apply', ['code' => ''])->assertRedirect($page);
            $this->assertStringContainsString('Please enter a coupon code.', $this->couponSection($this->get($page)->getContent()), $page);
        }
    }

    public function test_an_offer_card_cannot_apply_a_coupon_the_cart_does_not_qualify_for(): void
    {
        $this->actingAs($this->customer());
        $this->post('/cart/add/'.$this->silver(50000)->slug, ['qty' => 1]);

        $this->post('/coupon/apply', ['offer_code' => 'SILVER10'])->assertSessionHas('error');
        $this->assertSame(0.0, app(\App\Services\CartService::class)->discount());
        $this->post('/coupon/apply', ['offer_code' => 'GOLDPACK40'])->assertSessionHas('error');   // not relevant to this cart at all
    }

    public function test_only_one_discount_is_applied_when_several_coupons_qualify(): void
    {
        $this->actingAs($this->customer());
        $this->post('/cart/add/'.$this->silver(150000)->slug, ['qty' => 1]);

        $this->post('/coupon/apply', ['offer_code' => 'SILVER5000'])->assertSessionHas('success');
        $this->post('/coupon/apply', ['offer_code' => 'SILVER6'])->assertSessionHas('success');
        $this->assertSame(9000.0, app(\App\Services\CartService::class)->discount());   // the second replaces the first; never 14,000
        $this->assertSame('SILVER6', app(\App\Services\CartService::class)->coupon()->code);

        $section = $this->couponSection($this->get('/checkout')->assertOk()->getContent());
        $this->assertStringContainsString('Best saving', $section);
    }

    public function test_coupon_codes_and_rules_are_unchanged(): void
    {
        $expected = ['SILVER5000' => ['fixed', 5000, 65000], 'SILVER6' => ['percent', 6, 100000], 'GOLD3' => ['percent', 3, null], 'GOLDPACK40' => ['packaging_percent', 40, null], 'SILVER10' => ['percent', 10, 1000000]];
        foreach ($expected as $code => [$type, $value, $min]) {
            $coupon = Coupon::where('code', $code)->firstOrFail();
            $this->assertSame($type, $coupon->type);
            $this->assertEquals($value, (float) $coupon->value);
            $this->assertEquals($min, $coupon->min_order === null ? null : (float) $coupon->min_order);
        }
    }
}
