<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Policy pages: their own row in the footer, and "you agree to our ..." links at checkout and sign-up. */
class PolicyLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    protected function policy(string $title, string $slug, array $over = []): Page
    {
        return Page::create($over + ['title' => $title, 'slug' => $slug, 'body' => "## {$title}\n\nText.", 'is_published' => true, 'show_in_footer' => true]);
    }

    public function test_policy_pages_have_their_own_footer_row_and_do_not_lengthen_the_company_list(): void
    {
        $this->policy('Terms & Conditions', 'terms-and-conditions', ['sort_order' => 1]);
        $this->policy('Privacy Policy', 'privacy-policy', ['sort_order' => 2]);
        $this->policy('Hidden policy', 'hidden-policy', ['show_in_footer' => false]);
        $this->policy('Draft policy', 'draft-policy', ['is_published' => false]);

        $html = $this->get('/')->assertOk()->getContent();
        $footer = substr($html, strpos($html, '<footer'));

        preg_match('#<nav class="footer-policies"[^>]*>(.*?)</nav>#s', $footer, $nav);
        $this->assertNotEmpty($nav, 'the policy row exists');
        preg_match_all('#<a href="([^"]+)">([^<]+)</a>#', $nav[1], $links);
        $this->assertSame(['Terms &amp; Conditions', 'Privacy Policy'], $links[2], 'in the order set in Admin');
        $this->assertSame([route('page.show', 'terms-and-conditions'), route('page.show', 'privacy-policy')], $links[1]);
        $this->assertStringNotContainsString('hidden-policy', $footer);
        $this->assertStringNotContainsString('draft-policy', $footer);

        preg_match('#<h4>Company</h4>\s*<ul>(.*?)</ul>#s', $footer, $company);
        $this->assertStringNotContainsString('/pages/', $company[1], 'policy pages are not in the Company list');
        $this->assertStringContainsString(route('page.about'), $company[1]);
    }

    public function test_the_row_is_left_out_when_there_are_no_footer_policies(): void
    {
        $this->get('/')->assertOk()->assertDontSee('footer-policies', false);
    }

    public function test_checkout_and_sign_up_link_to_the_published_policies_only(): void
    {
        $this->policy('Terms & Conditions', 'terms-and-conditions');
        $this->policy('Privacy Policy', 'privacy-policy');
        $this->policy('Return & Refund Policy', 'return-and-refund-policy', ['is_published' => false]);   // not published: not linked

        $register = $this->get('/register')->assertOk()->getContent();
        preg_match('#<p class="policy-agree">(.*?)</p>#s', $register, $p);
        $this->assertNotEmpty($p);
        $text = preg_replace('/\s+/', ' ', strip_tags($p[1]));
        $this->assertStringContainsString('By creating an account you agree to our Terms & Conditions and Privacy Policy.', html_entity_decode($text));
        $this->assertStringContainsString(route('page.show', 'terms-and-conditions'), $p[1]);
        $this->assertStringNotContainsString('return-and-refund-policy', $p[1]);

        // checkout (signed in, with something in the cart)
        $customer = User::create(['name' => 'C', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $category = Category::create(['name' => 'Rings', 'slug' => 'rings']);
        Product::create(['category_id' => $category->id, 'name' => 'Plain Band', 'slug' => 'plain-band', 'price' => 1000, 'stock' => 5, 'is_active' => true]);
        $this->actingAs($customer)->post('/cart/add/plain-band', ['qty' => 1]);

        $this->policy('Return & Refund Policy', 'return-and-refund-policy-2');   // another page does not count
        Page::where('slug', 'return-and-refund-policy')->update(['is_published' => true]);
        $checkout = $this->get('/checkout')->assertOk()->getContent();
        preg_match('#<p class="policy-agree">(.*?)</p>#s', $checkout, $c);
        $this->assertNotEmpty($c);
        $this->assertStringContainsString('By placing an order you agree to our', html_entity_decode(preg_replace('/\s+/', ' ', strip_tags($c[1]))));
        foreach (['terms-and-conditions', 'return-and-refund-policy', 'privacy-policy'] as $slug) {
            $this->assertStringContainsString(route('page.show', $slug), $c[1], $slug);
        }
        $this->assertStringContainsString('target="_blank"', $c[1]);
    }

    public function test_without_policy_pages_the_agreement_line_is_not_shown(): void
    {
        $this->get('/register')->assertOk()->assertDontSee('policy-agree', false);
    }
}