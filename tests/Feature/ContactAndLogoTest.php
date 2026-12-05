<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactAndLogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // No full seed: the migrations provide the menu categories and the LAX contact/map settings, and
        // (unlike the seeded Easypaisa account) don't prime the footer's static payment summary for later tests.
        Setting::flushCache();
    }

    protected function tearDown(): void
    {
        Setting::flushCache();
        parent::tearDown();
    }

    public function test_footer_and_contact_page_show_the_lax_contact_details_as_links(): void
    {
        foreach (['/', '/contact'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('href="mailto:Shop@laxjewellers.com"', false)
                ->assertSee('href="tel:+923261167111"', false)
                ->assertSee('+92 326 1167111')
                ->assertSee('Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, Islamabad')
                ->assertDontSee('care@eluxee.com');
        }
    }

    public function test_navbar_labels_are_shortened_but_links_are_unchanged(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<a href=\"[^\"]+\" [^>]*nav-group-link[^>]*>Gold<\/a>/', $html);
        $this->assertMatchesRegularExpression('/<a href=\"[^\"]+\" [^>]*nav-group-link[^>]*>Silver<\/a>/', $html);
        $this->assertMatchesRegularExpression('/<div class=\"ms-row\">\s*<a href=\"[^\"]+\">Gold<\/a>/', $html);
        $this->assertMatchesRegularExpression('/<div class=\"ms-row\">\s*<a href=\"[^\"]+\">Silver<\/a>/', $html);
        $this->assertDoesNotMatchRegularExpression('/nav-group-link[^>]*>(Gold|Silver) Jewellery<\/a>/', $html);
        $this->assertStringContainsString('/gold-jewellery', $html);
        $this->assertStringContainsString('/silver-jewellery', $html);
        $this->get('/gold-jewellery')->assertOk();
        $this->get('/silver-jewellery')->assertOk();
    }

    public function test_the_lax_monogram_replaces_the_diamond_but_the_brand_name_stays(): void
    {
        $this->assertFileExists(public_path('media/lax-monogram.png'));
        $this->assertFileExists(public_path('favicon.png'));

        $html = $this->get('/')->assertOk()->getContent();
        // Header + footer each show the monogram next to the store name; the old diamond SVG is gone.
        $this->assertSame(4, substr_count($html, 'media/lax-monogram.png'));
        $this->assertSame(2, substr_count($html, 'class="brand-name"'));
        $this->assertStringNotContainsString('M8 3.5h16l6 7.5L16 26.5', $html);
        $this->assertStringContainsString('favicon.png', $html);

        // An uploaded logo still replaces the header mark + name.
        Setting::set('logo', 'settings/custom-logo.png');
        Setting::flushCache();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'media/lax-monogram.png'));
        $this->assertStringContainsString('class="brand-logo"', $html);
    }

    public function test_contact_page_uses_the_lax_google_maps_location(): void
    {
        $link = 'https://www.google.com/maps/place/Lax+Jewellers/data=!4m2!3m1!1s0x0:0xad8776b2d855ea05?sa=X&ved=1t:2428&ictx=111';

        $html = $this->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('maps?cid=12504093400923236869&amp;output=embed', $html);
        $this->assertStringContainsString('href="'.e($link).'"', $html);
        $this->assertMatchesRegularExpression('/<a href="[^"]+" target="_blank" rel="noopener">Shop LG-18, Pakland/', $html);
    }
}
