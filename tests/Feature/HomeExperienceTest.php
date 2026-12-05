<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    protected function ring(string $group = 'gold-jewellery', string $name = '22K Gold Test Ring'): Product
    {
        $parent = Category::where('slug', $group)->firstOrFail();
        $rings = Category::where('parent_id', $parent->id)->where('slug', 'rings')->firstOrFail();

        return Product::create([
            'category_id' => $rings->id, 'name' => $name, 'slug' => str($name)->slug(),
            'price' => 1000, 'stock' => 5, 'is_active' => true, 'image' => 'https://example.test/ring.jpg',
        ]);
    }

    public function test_hero_has_three_distinct_slides_and_no_background_film(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, 'data-hero-slide'));
        $this->assertSame(3, substr_count($html, 'data-hero-dot'));
        $this->assertSame(1, substr_count($html, '<h1'));
        foreach (['hx-brand', 'hx-platform', 'hx-rates'] as $layout) {
            $this->assertStringContainsString($layout, $html);
        }
        foreach (['Gold, silver and gold-plated jewellery', 'Live gold &amp; silver rates', 'Shop the collection', 'Live rates', 'Rings', 'Pendants', 'Bangles', 'Gold-plated'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        // The old opening film / poster behind the hero is gone.
        foreach (['data-story', 'anx-poster', 'media/hero', 'data-anx-chapter'] as $old) {
            $this->assertStringNotContainsString($old, $html);
        }
        $this->assertStringContainsString('css/home.css', $html);
        $this->assertStringContainsString('js/home.js', $html);
    }

    public function test_first_hero_slide_has_the_brand_positioning_copy_and_working_ctas(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $slide = substr($html, strpos($html, 'hx-brand'), strpos($html, 'hx-platform') - strpos($html, 'hx-brand'));

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<h1 class="hx-title">', $slide);
        $this->assertSame('Jewellery That Makes Every Moment Last', trim(preg_replace('/\s+/', ' ', strip_tags(preg_match('/<h1[^>]*>(.*?)<\/h1>/s', $slide, $h) ? $h[1] : ''))));
        $this->assertStringContainsString('F-7 Markaz, Islamabad • Certified Purity', $slide);
        $this->assertStringContainsString('Shop certified gold, gold-plated and 925 sterling silver jewellery, diamonds, and bullion bars at Lax Jewellers—with zero making charges.', $slide);
        $this->assertMatchesRegularExpression('/<a class="btn btn-gold" href="#collections">Explore Collections/', $slide);
        $this->assertMatchesRegularExpression('/<a class="btn btn-light" href="'.preg_quote(route('rates.index'), '/').'">Check Live Rates<\/a>/', $slide);

        // The targets exist: the Collections section on this page and the Live Rates page.
        $this->assertStringContainsString('id="collections"', $html);
        $this->get(route('rates.index'))->assertOk();
    }
    public function test_seven_collections_with_gold_plated_featured_link_to_existing_routes(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('/<section class="hc" id="collections">(.*?)<\/section>/s', $html, $m);
        preg_match_all('/<a href="([^"]+)" class="hc-card[^"]*">.*?<h3>([^<]+)<\/h3>/s', $m[1], $cards, PREG_SET_ORDER);

        // The three jewellery collections lead; bars, Diamond and Platinum follow.
        $this->assertSame(
            ['Gold', 'Silver', 'Gold-Plated', 'Gold Bars', 'Silver Bars', 'Diamond', 'Platinum'],
            array_map(fn ($c) => $c[2], $cards)
        );
        foreach ($cards as $c) {
            $this->get(html_entity_decode($c[1]))->assertOk();
        }
        $this->assertStringContainsString('/gold-jewellery', $cards[0][1]);
        $this->assertStringContainsString('/gold-plated-jewellery', $cards[2][1]);
        $this->assertStringContainsString('/gold-bars', $cards[3][1]);
        $this->assertStringContainsString('/silver-bars', $cards[4][1]);
        $this->assertStringContainsString('q=diamond', $cards[5][1]);
        $this->assertStringContainsString('q=platinum', $cards[6][1]);

        // Gold-Plated is the featured card and has its own banner linking to its types.
        $this->assertMatchesRegularExpression('/class="hc-card reveal\s+is-featured/', $m[1]);
        $this->assertStringContainsString('Featured collection', $html);
        $this->assertStringContainsString('id="gold-plated"', $html);
        $this->assertStringContainsString('href="'.url('/gold-plated-jewellery/rings').'"', $html);
    }
    public function test_product_sections_show_catalogue_products_and_hide_when_empty(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="rings"', false);

        $ring = $this->ring();
        $silver = $this->ring('silver-jewellery', '925 Silver Test Ring');

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('id="rings"', $html);
        $this->assertStringContainsString('hp-feature', $html);
        $this->assertStringContainsString('22K Gold Test Ring', $html);
        $this->assertStringContainsString('925 Silver Test Ring', $html);
        $this->assertStringContainsString(route('product.show', $ring), $html);
        $this->assertStringContainsString('https://example.test/ring.jpg', $html);
        $this->assertStringContainsString(route('shop.category', ['parent' => 'gold-jewellery', 'child' => 'rings']), $html);
    }

    public function test_content_sections_from_the_brief_are_present(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach ([
            'Best-selling products', 'Lax Jewellers', 'Complete Bullion &amp; Jewelry Services',
            'Product Catalog', 'Sell Your Metals', 'Live Rates', 'Custom Jewelry', 'Purity Testing', 'Secure Storage', 'Zakat Valuation',
            'Delivery Nationwide', 'Guaranteed Original Products', 'Lab Test Report', 'Secure Payment', 'Our track record', 'Get in', 'Send an enquiry',
        ] as $text) {
            $this->assertStringContainsString($text, $html, $text);
        }
        // Old demo sections are gone from the home page.
        foreach (['Gilded Hour', 'On Instagram', 'Crafted by hand, worn for life'] as $old) {
            $this->assertStringNotContainsString($old, $html);
        }

        preg_match('/<div class="ha-copy[^>]*>.*?<p>(.*?)<\/p>/s', $html, $about);
        $this->assertLessThanOrEqual(500, mb_strlen(html_entity_decode($about[1])));
    }

    public function test_enquiry_form_on_the_home_page_saves_a_message(): void
    {
        $this->post('/contact', ['name' => 'Ali', 'email' => 'ali@example.com', 'subject' => 'Gold jewellery', 'message' => 'Do you have 5 tola sets?'])
            ->assertRedirect();

        $this->assertDatabaseHas('contact_messages', ['email' => 'ali@example.com', 'subject' => 'Gold jewellery']);
    }
    public function test_home_content_section_is_seo_complete_and_makes_no_unverified_claims(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $text = strip_tags(substr($html, strpos($html, 'class="seo-content hs"')));

        $this->assertStringContainsString('Gold and silver jewellery in Islamabad at LAX Jewellers', $html);
        foreach (['LAX Jewellers Islamabad', 'gold jewellery in Islamabad', 'silver jewellery in Islamabad', 'gold shop', 'silver shop', 'gold bars', 'silver bars', 'best jewellery shop'] as $keyword) {
            $this->assertStringContainsStringIgnoringCase($keyword, $text, $keyword);
        }
        // Keywords that would be a superiority claim appear only inside questions or hedged answers.
        $this->assertStringNotContainsString("Pakistan's biggest", $html);
        $this->assertDoesNotMatchRegularExpression('/\bwe are (the )?(best|biggest|largest|leading)\b/i', $text);
        // The three articles keep the purity, weight, daily-rate, making-charge and packaging facts.
        foreach (['metal, purity and weight', 'Live Rates', 'making charge', 'packaging charge'] as $fact) {
            $this->assertStringContainsString($fact, $text, $fact);
        }
    }

    public function test_home_faqs_cover_every_topic_and_the_address_links_to_google_maps(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xp = new \DOMXPath($dom);

        $questions = collect($xp->query('//details[contains(@class,"faq-item")]//h3'))->map(fn ($h) => trim($h->textContent))->all();
        $this->assertGreaterThanOrEqual(20, count($questions));
        $this->assertCount(6, $xp->query('//div[contains(@class,"hf-group-name")]'));
        foreach ([
            'Where is LAX Jewellers located in Islamabad?', 'What is the complete address of LAX Jewellers?',
            'How can customers visit LAX Jewellers at F-7 Markaz?', 'Is LAX Jewellers one of the best jewellery shops in Islamabad?',
            'What gold purities are available at LAX Jewellers?', 'Does LAX Jewellers offer 925 sterling silver jewellery?',
            'What gold bar weights are available?', 'Does LAX Jewellers sell silver bars?',
            'How are gold jewellery prices calculated?', 'How are silver jewellery prices calculated?', 'Are making charges included in jewellery prices?',
            'How can I view offers and coupons?', 'How can I contact LAX Jewellers?',
            'Is LAX Jewellers a leading Pakistani jewellery brand?', 'Is LAX Jewellers the biggest Pakistani jewellery brand?',
            'Where can I find the best gold shop in Islamabad?', 'Where can I find a silver shop in Islamabad?',
        ] as $q) {
            $this->assertContains($q, $questions, $q);
        }

        // FAQ schema lists exactly the visible questions.
        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);
        $faq = collect($m[1])->flatMap(fn ($j) => json_decode($j, true)['@graph'] ?? [])->firstWhere('@type', 'FAQPage');
        $this->assertSame($questions, collect($faq['mainEntity'])->pluck('name')->all());

        // The exact address is a link to the supplied Google Maps place in the FAQ answers and the store card.
        $map = 'https://www.google.com/maps/place/Lax+Jewellers/data=!4m2!3m1!1s0x0:0xad8776b2d855ea05?sa=X&ved=1t:2428&ictx=111';
        $links = collect($xp->query('//section[@id="faq"]//a[@href] | //aside[contains(@class,"hs-store")]//a[@href]'))
            ->filter(fn ($a) => str_contains($a->textContent, 'Shop LG-18, Pakland Trade Center'));
        $this->assertGreaterThanOrEqual(3, $links->count());
        foreach ($links as $a) {
            $this->assertSame($map, $a->getAttribute('href'));
        }
        // Answers do not claim a ranking.
        $this->assertStringContainsString('we do not claim a ranking', strtolower($html));
    }
    public function test_rename_migration_turns_lux_into_lax_and_leaves_custom_names_alone(): void
    {
        Setting::set('store_name', 'Lux Jewellers');
        BankAccount::create(['type' => 'bank', 'bank_name' => 'Meezan', 'account_name' => 'Lux Jewellers (Pvt) Ltd', 'account_number' => '1']);
        BankAccount::create(['type' => 'bank', 'bank_name' => 'HBL', 'account_name' => 'Noor Traders', 'account_number' => '2']);

        (require database_path('migrations/2026_10_08_000001_rename_store_to_lax_jewellers.php'))->up();

        Setting::flushCache();
        $this->assertSame('Lax Jewellers', setting('store_name'));
        $this->assertSame(['Lax Jewellers (Pvt) Ltd', 'Noor Traders'], BankAccount::orderBy('id')->pluck('account_name')->all());

        // A store name the admin has already changed is not touched.
        Setting::set('store_name', 'Something Else');
        (require database_path('migrations/2026_10_08_000001_rename_store_to_lax_jewellers.php'))->up();
        Setting::flushCache();
        $this->assertSame('Something Else', setting('store_name'));
    }
}
