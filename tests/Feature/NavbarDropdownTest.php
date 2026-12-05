<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavbarDropdownTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    public function test_every_main_menu_item_links_to_its_collection_and_has_its_own_arrow_and_submenu(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('/<ul class="nav-links">(.*?)<\/ul>\s*<div class="nav-actions">/s', $html, $m);
        $desktop = $m[1];

        $expected = ['Gold' => 'gold-jewellery', 'Silver' => 'silver-jewellery', 'Gold-Plated' => 'gold-plated-jewellery', 'Gold Bars' => 'gold-bars', 'Silver Bars' => 'silver-bars'];
        foreach ($expected as $label => $slug) {
            // The name is a real link to the main collection page ...
            $this->assertMatchesRegularExpression('/<a href="'.preg_quote(url('/'.$slug), '/').'" [^>]*nav-group-link[^>]*>'.preg_quote($label, '/').'<\/a>/', $desktop, $label);
            // ... the arrow is a separate button wired to that submenu ...
            $this->assertStringContainsString('aria-controls="menu-'.$slug.'"', $desktop);
            $this->assertStringContainsString('id="menu-'.$slug.'"', $desktop);
            // ... and the submenu ends with the "All ..." link to the same page, so nothing is a dead end.
            preg_match('/id="menu-'.$slug.'">(.*?)<\/div>/s', $desktop, $menu);
            $this->assertStringContainsString('href="'.url('/'.$slug).'"', $menu[1]);
            $this->assertMatchesRegularExpression('/>All [^<]+<\/a>/', $menu[1]);
        }
        $this->assertStringContainsString('href="'.url('/gold-bars').'" class="nm-all">All gold bars</a>', $desktop);
        $this->assertStringContainsString('href="'.url('/silver-bars').'" class="nm-all">All silver bars</a>', $desktop);

        // Mobile menu: same link + toggle structure for every collection, and Live rates as before.
        preg_match('/<div class="mobile-menu" id="mobileMenu">(.*?)<\/header>/s', $html, $mm);
        $this->assertSame(6, substr_count($mm[1], 'data-mobile-split')); // 5 collections + live rates
        $this->assertSame(0, substr_count($mm[1], '<summary>'));
        foreach ($expected as $label => $slug) {
            $this->assertStringContainsString('aria-controls="mobile-'.$slug.'"', $mm[1]);
            $this->assertMatchesRegularExpression('/<div class="ms-row">\s*<a href="'.preg_quote(url('/'.$slug), '/').'">'.preg_quote($label, '/').'<\/a>/', $mm[1], $label);
        }
    }

    public function test_every_menu_link_leads_to_an_existing_page(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('/<header class="nav-wrap">(.*?)<\/header>/s', $html, $m);
        preg_match_all('/<a href="('.preg_quote(url('/'), '/').'[^"#]*)"/', $m[1], $links);

        foreach (array_unique($links[1]) as $url) {
            if (str_contains($url, '/login') || str_contains($url, '/register') || str_contains($url, '/cart')) {
                continue;
            }
            $this->get($url)->assertOk();
        }
        $this->assertContains(url('/gold-bars'), $links[1]);
        $this->assertContains(url('/rates'), $links[1]);
    }
}