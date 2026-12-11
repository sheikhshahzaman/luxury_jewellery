<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The store's real payment accounts, the WhatsApp chat button, and scrolling to the chosen payment method's details. */
class PaymentAccountsAndWhatsappTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    protected function migration()
    {
        return require database_path('migrations/2026_12_19_000001_update_payment_accounts_and_whatsapp.php');
    }

    /** The placeholder accounts a store starts with. */
    protected function oldAccounts(): array
    {
        return [
            BankAccount::create(['type' => 'bank', 'bank_name' => 'Meezan Bank', 'account_name' => 'Lax Jewellers (Pvt) Ltd', 'account_number' => '0101-0987654321', 'iban' => 'PK36MEZN0001010987654321', 'is_active' => true, 'sort_order' => 0]),
            BankAccount::create(['type' => 'bank', 'bank_name' => 'HBL', 'account_name' => 'Lax Jewellers (Pvt) Ltd', 'account_number' => '2233-4455667788', 'is_active' => true, 'sort_order' => 1]),
            BankAccount::create(['type' => 'jazzcash', 'bank_name' => 'JazzCash', 'account_name' => 'Lax Jewellers', 'account_number' => '0300-1234567', 'is_active' => true, 'sort_order' => 2]),
            BankAccount::create(['type' => 'easypaisa', 'bank_name' => 'Easypaisa', 'account_name' => 'Lax Jewellers', 'account_number' => '0345-7654321', 'is_active' => true, 'sort_order' => 3]),
        ];
    }

    protected function customerWithCart(): User
    {
        $customer = User::create(['name' => 'Customer', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $category = Category::where('slug', 'sets')->whereHas('parent', fn ($q) => $q->where('slug', 'silver-jewellery'))->firstOrFail();
        $piece = Product::create(['category_id' => $category->id, 'name' => 'Pay Piece', 'slug' => 'pay-piece', 'price' => 20000, 'stock' => 5, 'is_active' => true, 'metal' => 'Silver', 'purity' => '925', 'weight' => 20, 'weight_unit' => 'gram']);
        $this->actingAs($customer)->post('/cart/add/'.$piece->slug, ['qty' => 1]);

        return $customer;
    }

    // ------------------------------------------------------------------
    // Payment accounts
    // ------------------------------------------------------------------

    public function test_the_real_accounts_replace_the_placeholders_and_nothing_is_deleted(): void
    {
        [$oldMeezan, $oldHbl, $oldJazz, $oldEasy] = $this->oldAccounts();
        $customer = User::create(['name' => 'C', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $order = Order::create(['user_id' => $customer->id, 'status' => 'pending', 'payment_status' => 'submitted', 'payment_method' => 'bank', 'bank_account_id' => $oldMeezan->id, 'subtotal' => 1, 'total' => 1, 'ship_name' => 'x', 'ship_phone' => '1', 'ship_address' => 'a', 'ship_city' => 'c', 'ship_country' => 'PK']);

        $this->migration()->up();

        $active = BankAccount::active()->ordered()->get();
        $this->assertSame(['Faysal Bank', 'Meezan Bank', 'JazzCash', 'Easypaisa'], $active->pluck('display_name')->all());

        [$faysal, $meezan, $jazz, $easy] = $active->all();
        $this->assertSame(['bank', 'HAFIZ MUHAMMAD AHMAD', '3667786000005161', 'PK21FAYS3667786000005161'], [$faysal->type, $faysal->account_name, $faysal->account_number, $faysal->iban]);
        $this->assertSame(['bank', 'HAFIZ MUHAMMAD AHMAD', '04030107697048', 'PK10MEZN0004030107697048'], [$meezan->type, $meezan->account_name, $meezan->account_number, $meezan->iban]);
        $this->assertSame(['jazzcash', '0326-1146326'], [$jazz->type, $jazz->account_number]);
        $this->assertSame(['easypaisa', '0326-1146326'], [$easy->type, $easy->account_number]);
        $this->assertSame('Lax Jewellers', $jazz->account_name);   // the wallet title was not supplied, so the existing one is kept

        // Only two banks are on offer.
        $this->assertSame(2, BankAccount::active()->where('type', 'bank')->count());

        // The old accounts are switched off, not removed or edited, and the past order still points at its account.
        foreach ([$oldMeezan, $oldHbl, $oldJazz, $oldEasy] as $old) {
            $fresh = $old->fresh();
            $this->assertNotNull($fresh);
            $this->assertFalse($fresh->is_active);
        }
        $this->assertSame('0101-0987654321', $oldMeezan->fresh()->account_number);
        $this->assertSame($oldMeezan->id, $order->fresh()->bank_account_id);
        $this->assertSame(1, $oldMeezan->orders()->count());
    }

    public function test_running_it_twice_changes_nothing_more(): void
    {
        $this->oldAccounts();
        $this->migration()->up();
        $ids = BankAccount::orderBy('id')->pluck('id')->all();
        $this->migration()->up();

        $this->assertSame($ids, BankAccount::orderBy('id')->pluck('id')->all());
        $this->assertSame(4, BankAccount::active()->count());
    }

    public function test_a_store_with_no_accounts_yet_is_left_alone(): void
    {
        $this->assertSame(0, BankAccount::count());
        $this->migration()->up();
        $this->assertSame(0, BankAccount::count());
    }

    public function test_checkout_shows_the_new_details_for_each_method(): void
    {
        $this->oldAccounts();
        $this->migration()->up();
        $this->customerWithCart();

        $html = $this->get('/checkout')->assertOk()->getContent();
        foreach (['Faysal Bank', 'PK21FAYS3667786000005161', '3667786000005161', 'Meezan Bank', 'PK10MEZN0004030107697048', '04030107697048', 'HAFIZ MUHAMMAD AHMAD', '0326-1146326'] as $text) {
            $this->assertStringContainsString($text, $html, $text);
        }
        foreach (['HBL', '0300-1234567', '0345-7654321', 'PK36MEZN0001010987654321'] as $gone) {
            $this->assertStringNotContainsString($gone, $html, "$gone is no longer offered");
        }
        // shown (and copyable) in both the JazzCash and the Easypaisa panel
        $this->assertSame(4, substr_count($html, '0326-1146326'));
    }

    public function test_choosing_a_method_scrolls_to_its_account_details(): void
    {
        $js = file_get_contents(public_path('js/eluxee.js'));
        foreach (['showMethodDetails', ".pay-panel[data-method=", "panel.scrollIntoView({ behavior: 'smooth', block: 'start' })", "input[name=payment_method]", "'.pay-method'"] as $needle) {
            $this->assertStringContainsString($needle, $js, $needle);
        }
        $this->assertStringContainsString('.pay-panel{scroll-margin-top', file_get_contents(public_path('css/shop.css')));

        $this->oldAccounts();
        $this->migration()->up();
        $this->customerWithCart();
        $html = $this->get('/checkout')->assertOk()->getContent();
        foreach (['bank', 'jazzcash', 'easypaisa', 'cod'] as $method) {
            $this->assertStringContainsString('class="pay-panel" data-method="'.$method.'"', $html, "$method has a panel to scroll to");
        }
    }

    // ------------------------------------------------------------------
    // WhatsApp
    // ------------------------------------------------------------------

    public function test_the_whatsapp_button_is_on_every_public_page_with_the_company_number(): void
    {
        $this->oldAccounts();
        $this->migration()->up();
        $this->customerWithCart();

        foreach (['/', '/cart', '/checkout', '/gold-bars', '/product/pay-piece', '/contact', '/rates', '/customer-reviews'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('class="wa-chat"', $html, $url);
            $this->assertStringContainsString('https://wa.me/923261167111?text=', $html, $url);
            $this->assertSame(1, substr_count($html, 'data-wa-chat'), "$url has one button");
        }
        $this->get('/checkout')->assertSee(rawurlencode('Hello LAX Jewellers, I need help with my order at checkout.'), false);
        $this->get('/')->assertSee(rawurlencode('Hello LAX Jewellers, I would like some help.'), false);
        $this->assertSame('+923261167111', setting('whatsapp_number'));
    }

    public function test_the_button_works_without_the_setting_and_follows_it_when_changed(): void
    {
        $this->assertSame('', trim((string) setting('whatsapp_number')));
        $this->get('/')->assertSee('https://wa.me/923261167111?text=', false);

        Setting::set('whatsapp_number', '+92 300 9999999');
        $this->get('/')->assertSee('https://wa.me/923009999999?text=', false)->assertDontSee('wa.me/923261167111');
    }

    public function test_the_admin_dashboard_does_not_show_the_customer_chat_button(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('wa-chat');
    }
}
