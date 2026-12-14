<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MetalRate;
use App\Models\Product;
use App\Models\Setting;
use App\Services\LiveRates;
use App\Services\ProductPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        LiveRates::forget();
    }

    protected function board(?\DateTimeInterface $at = null): void
    {
        foreach ([['gold', '1 Tola', 'tola', 1, 438993], ['silver', '1 Tola', 'tola', 1, 7996]] as [$metal, $label, $unit, $qty, $buy]) {
            $rate = MetalRate::create([
                'key' => "{$metal}_1_tola", 'metal' => $metal, 'label' => $label, 'unit' => $unit,
                'quantity' => $qty, 'buy' => $buy, 'sell' => $buy - 4000, 'is_active' => true,
            ]);
            $rate->forceFill(['updated_at' => $at ?? now()])->saveQuietly();
        }
        LiveRates::forget();
    }

    public function test_gold_rate_derives_every_karat_from_the_24k_board_rate_like_product_pages_do(): void
    {
        $this->board();
        $html = $this->get('/gold-rate')->assertOk()->getContent();

        $perGram = 438993 / 11.6638;
        foreach (['24K' => 1, '22K' => 22 / 24, '21K' => 21 / 24, '18K' => 18 / 24] as $karat => $f) {
            $this->assertStringContainsString($karat.' gold', $html);
            foreach ([round($perGram * $f * 11.6638), round($perGram * $f * 10), round($perGram * $f)] as $value) {
                $this->assertStringContainsString('Rs '.number_format($value), $html, "$karat $value");
            }
        }

        // The 24K tola/gram figures equal the ones on the product-page rate box.
        $box = app(ProductPricing::class)->displayRate('Gold');
        $this->assertStringContainsString('Rs '.number_format($box['per_tola']), $html);
        $this->assertStringContainsString('Rs '.number_format($box['per_gram']), $html);

        $this->assertStringContainsString('Last updated', $html);
        $this->assertStringContainsString('<time datetime=', $html);
        $this->assertStringNotContainsString('may not be current', $html);
    }

    public function test_rate_follows_the_board_nothing_is_hardcoded(): void
    {
        $this->board();
        MetalRate::where('key', 'gold_1_tola')->update(['buy' => 500000]);
        LiveRates::forget();

        $html = $this->get('/gold-rate')->assertOk()->getContent();
        $this->assertStringContainsString('Rs '.number_format(500000), $html);
        $this->assertStringContainsString('Rs '.number_format(round(500000 * 22 / 24)), $html);
        $this->assertStringNotContainsString('438,993', $html);
    }

    public function test_old_rates_carry_a_not_current_note_and_missing_rates_do_not_break_the_page(): void
    {
        $this->board(now()->subDays(3));
        $this->get('/gold-rate')->assertOk()->assertSee('may not be current');

        MetalRate::query()->delete();
        LiveRates::forget();
        foreach (['/gold-rate', '/silver-rate'] as $url) {
            $this->get($url)->assertOk()->assertSee('The rate is not available right now');
        }
    }

    public function test_silver_rate_lists_the_six_sizes_and_no_925_rate(): void
    {
        $this->board();
        $html = $this->get('/silver-rate')->assertOk()->getContent();
        $perGram = 7996 / 11.6638;

        // 1 gram, 5 grams, 10 grams, 1 tola, 10 tola and 1 kg, each from the pure-silver rate per gram.
        foreach (['1 Gram' => 1, '5 Grams' => 5, '10 Grams' => 10, '1 Tola' => 11.6638, '10 Tola' => 116.638, '1 KG' => 1000] as $label => $grams) {
            $this->assertStringContainsString('>'.$label.'<', $html, $label);
            $this->assertStringContainsString('Rs '.number_format(round($perGram * $grams)), $html, $label);
        }
        $this->assertStringContainsString('Silver rate by size', $html);
        $this->assertStringContainsString('Last updated', $html);

        // The sterling (925) rate is gone from the table and from the copy that explained it (the 999-vs-925 purity FAQ stays: it has no price).
        $this->assertStringNotContainsString('Sterling silver (925)</th>', $html);
        $this->assertStringNotContainsString('of the base rate', $html);
        $this->assertStringNotContainsString('925 sterling silver rate', $html);
        $this->assertStringNotContainsString('Rs '.number_format(round($perGram * 0.925 * 11.6638)), $html);
    }

    public function test_rawa_gold_row_is_hidden_until_it_is_switched_on_then_shows_on_both_pages(): void
    {
        $this->board();
        $rawa = MetalRate::create([
            'key' => MetalRate::RAWA_KEY, 'metal' => 'gold', 'label' => '1 Tola', 'note' => 'Raw gold (Rawa)', 'unit' => 'tola',
            'quantity' => 1, 'buy' => 402500, 'sell' => 399000, 'is_active' => false, 'sort_order' => 9,
        ]);
        LiveRates::forget();

        // Switched off: nothing new on either page.
        $this->get('/gold-rate')->assertOk()->assertDontSee('Raw gold (Rawa)');
        $this->get('/rates')->assertOk()->assertDontSee('Raw gold (Rawa)');

        $rawa->update(['is_active' => true]);
        LiveRates::forget();

        $gold = $this->get('/gold-rate')->assertOk()->getContent();
        $this->assertStringContainsString('Raw gold (Rawa) 24K', $gold);
        foreach ([402500, round(402500 / 11.6638 * 10), round(402500 / 11.6638)] as $value) {
            $this->assertStringContainsString('Rs '.number_format($value), $gold);
        }

        $live = $this->get('/rates')->assertOk()->getContent();
        $this->assertStringContainsString('Raw gold (Rawa)', $live);
        $this->assertStringContainsString('Rs 402,500', $live);
        $this->assertStringContainsString('data-row="'.MetalRate::RAWA_KEY.'"', $live);
    }

    public function test_rawa_gold_never_becomes_the_gold_rate_that_prices_products(): void
    {
        $this->board();
        // Listed first on the board, with the same 1-tola size: it must still not be taken as the gold rate.
        MetalRate::create([
            'key' => MetalRate::RAWA_KEY, 'metal' => 'gold', 'label' => '1 Tola', 'note' => 'Raw gold (Rawa)', 'unit' => 'tola',
            'quantity' => 1, 'buy' => 402500, 'sell' => 399000, 'is_active' => true, 'sort_order' => -5,
        ]);
        LiveRates::forget();

        $this->assertSame(438993.0, (float) app(LiveRates::class)->headline('gold')['buy']);
        $this->assertEqualsWithDelta(438993 / 11.6638, app(ProductPricing::class)->rateFor('Gold')['per_gram'], 0.001);
        $this->assertTrue(collect(app(LiveRates::class)->prices())->firstWhere('key', MetalRate::RAWA_KEY)['raw']);

        // And the 24K row of the gold-rate table is unchanged.
        $this->get('/gold-rate')->assertOk()->assertSee('Rs '.number_format(438993));
    }
    public function test_diamond_page_gives_no_invented_rate_and_lists_only_real_diamond_pieces(): void
    {
        $rings = Category::where('slug', 'rings')->firstOrFail();
        Product::create(['category_id' => $rings->id, 'name' => 'Textured Bangle', 'slug' => 'tb', 'description' => 'A hand-finished diamond-cut texture.', 'price' => 100, 'stock' => 1, 'is_active' => true]);

        $html = $this->get('/diamond-rate')->assertOk()->getContent();
        $this->assertStringContainsString('No live diamond rate', $html);
        // No live-rate table: the only tables are the labelled, source-dated indicative guide.
        $this->assertStringNotContainsString('Rate by purity', $html);
        $this->assertStringContainsString('Indicative diamond price guide', $html);
        $this->assertStringContainsString('Not live prices', $html);
        $this->assertStringNotContainsString('Textured Bangle', $html);
        $this->assertStringContainsString('no diamond pieces listed online', $html);
        foreach (['Carat', 'Cut', 'Clarity', 'Colour'] as $c) {
            $this->assertStringContainsString('<h3>'.$c.'</h3>', $html);
        }

        Product::create(['category_id' => $rings->id, 'name' => 'Diamond Solitaire Ring', 'slug' => 'ds', 'price' => 250000, 'stock' => 1, 'is_active' => true]);
        $this->get('/diamond-rate')->assertSee('Diamond Solitaire Ring')->assertSee('listed prices');
    }

    public function test_seo_is_unique_indexable_and_structured(): void
    {
        $this->board();
        Setting::set('hide_from_search', '0'); // the store is open to search engines
        $titles = $descriptions = [];

        foreach (['/gold-rate' => 'gold', '/silver-rate' => 'silver', '/diamond-rate' => 'diamond'] as $path => $key) {
            $html = $this->get($path)->assertOk()->getContent();
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
            $xp = new \DOMXPath($dom);

            $title = trim($xp->query('//title')->item(0)->textContent);
            $desc = $xp->query('//meta[@name="description"]/@content')->item(0)->nodeValue;
            $this->assertArrayNotHasKey($title, $titles);
            $this->assertArrayNotHasKey($desc, $descriptions);
            $titles[$title] = $descriptions[$desc] = true;
            $this->assertLessThanOrEqual(70, mb_strlen($title));
            $this->assertLessThanOrEqual(165, mb_strlen($desc));

            $this->assertSame(url($path), $xp->query('//link[@rel="canonical"]/@href')->item(0)->nodeValue);
            $this->assertStringStartsWith('index', $xp->query('//meta[@name="robots"]/@content')->item(0)->nodeValue);
            $this->assertSame(1, $xp->query('//h1')->length);
            $this->assertGreaterThanOrEqual(2, $xp->query('//h2')->length);

            preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);
            $types = collect($m[1])->flatMap(fn ($j) => json_decode($j, true)['@graph'] ?? [])->pluck('@type')->all();
            foreach (['BreadcrumbList', 'WebPage', 'FAQPage'] as $type) {
                $this->assertContains($type, $types, "$path $type");
            }
            $this->assertNotContains('Product', $types);
            $this->assertNotContains('Offer', $types);

            // The visible FAQs and the FAQ schema list the same questions.
            $visible = collect($xp->query('//details[contains(@class,"faq-item")]//h3'))->map(fn ($h) => trim($h->textContent))->all();
            $faq = collect($m[1])->flatMap(fn ($j) => json_decode($j, true)['@graph'] ?? [])->firstWhere('@type', 'FAQPage');
            $this->assertSame($visible, collect($faq['mainEntity'])->pluck('name')->all());
        }
    }

    public function test_pages_are_in_the_sitemap_and_linked_from_navigation_and_collections(): void
    {
        $this->board();
        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $home = $this->get('/')->assertOk()->getContent();

        foreach (['gold', 'silver', 'diamond'] as $key) {
            $url = route('rate.'.$key);
            $this->assertStringContainsString('<loc>'.$url.'</loc>', $sitemap);
            $this->assertStringContainsString('href="'.$url.'"', $home);
        }
        $this->get('/gold-jewellery')->assertSee(route('rate.gold'));
        $this->get('/silver-bars')->assertSee(route('rate.silver'));

        // Each rate page links to its collections and to the other rate pages.
        $gold = $this->get('/gold-rate')->getContent();
        foreach (['/gold-jewellery', '/gold-jewellery/rings', '/gold-bars', '/silver-rate', '/diamond-rate', '/rates'] as $path) {
            $this->assertStringContainsString('href="'.url($path).'"', $gold, $path);
        }
    }

    public function test_the_existing_live_rates_page_is_unchanged(): void
    {
        $this->board();
        $this->get('/rates')->assertOk()->assertSee('Gold &amp; silver rates today', false)->assertSee('data-rates', false);
        $this->get('/rates/live')->assertOk()->assertJsonStructure(['spot', 'prices']);
    }

    public function test_navbar_footer_and_live_rates_page_link_to_the_rate_pages(): void
    {
        $this->board();
        $home = $this->get('/')->assertOk()->getContent();

        // Header: Live rates stays a link, with a dropdown (chevron button + menu) holding the three pages.
        $this->assertMatchesRegularExpression('/<a href="'.preg_quote(route('rates.index'), '/').'"[^>]*nav-rates[^>]*>.*?Live rates<\/a>\s*<button[^>]*nav-drop-caret[^>]*aria-controls="menu-rates"/s', $home);
        preg_match('/id="menu-rates">(.*?)<\/div>/s', $home, $menu);
        $this->assertSame([route('rate.gold'), route('rate.silver'), route('rate.diamond')], array_map('html_entity_decode', $this->hrefs($menu[1])));
        $this->assertStringContainsString('Gold Rate', $menu[1]);
        $this->assertStringContainsString('data-mobile-split', $home);
        preg_match('/id="mobileRates"[^>]*>(.*?)<\/div>/s', $home, $mobile);
        $this->assertSame([route('rate.gold'), route('rate.silver'), route('rate.diamond')], $this->hrefs($mobile[1]));

        // Footer: the rate and offers links live in the navbar only, and "Our story" lives in the footer only.
        $footer = substr($home, strpos($home, '<footer'));
        $header = substr($home, 0, strpos($home, '<main'));   // announcement bar, navbar and mobile menu
        foreach ([route('rates.index'), route('rate.gold'), route('rate.silver'), route('rate.diamond'), route('page.offers')] as $url) {
            $this->assertStringNotContainsString('href="'.$url.'"', $footer, "footer must not link to $url");
            $this->assertStringContainsString('href="'.$url.'"', $header, "navbar still links to $url");
        }
        foreach (['Live Rate<', 'Gold rate today', 'Silver rate today', 'Diamond rate guide', 'Offers &amp; coupons'] as $text) {
            $this->assertStringNotContainsString($text, $footer);
        }
        $this->assertStringContainsString('href="'.route('page.about').'">Our story</a>', $footer);
        $this->assertStringNotContainsString('href="'.route('page.about').'"', $header, 'Our story is not in the navbar or the mobile menu');
        $this->assertStringContainsString('href="'.route('page.contact').'"', $footer);

        // Live Rates page: one button under each board.
        $rates = $this->get('/rates')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a href="'.preg_quote(route('rate.gold'), '/').'" class="btn btn-ghost">\s*View Gold Rates/', $rates);
        $this->assertMatchesRegularExpression('/<a href="'.preg_quote(route('rate.silver'), '/').'" class="btn btn-ghost">\s*View Silver Rates/', $rates);
    }

    /** @return array<int, string> */
    protected function hrefs(string $html): array
    {
        preg_match_all('/href="([^"]+)"/', $html, $m);

        return $m[1];
    }
    public function test_gold_rate_calculator_prices_seven_weights_for_each_purity_from_the_live_rate(): void
    {
        $this->board();
        $html = $this->get('/gold-rate')->assertOk()->getContent();

        $this->assertStringContainsString('Gold Rate Calculator', $html);
        $this->assertStringContainsString('js/rate-calc.js', $html);
        preg_match_all('/<button type="button" role="radio" class="rp-calc-btn" aria-checked="(true|false)"[^>]*data-key="([^"]+)"[^>]*data-prices="([^"]+)">/', $html, $m, PREG_SET_ORDER);
        $this->assertSame(['24K', '22K', '21K', '18K'], array_column($m, 2));
        $this->assertSame(['true', 'false', 'false', 'false'], array_column($m, 1)); // 24K is the default

        // The seven weights, in order, and their grams.
        $tola = 11.6638;
        $grams = [10 * $tola, $tola, 10, 7.5, 5, 2.5, 1];
        preg_match_all('/<li data-w="\d+">\s*<span>([^<]+)<\/span>\s*<b data-w-price>([^<]+)<\/b>/', $html, $rows, PREG_SET_ORDER);
        $this->assertSame(['10 Tola', '1 Tola', '10 Grams', '7.5 Grams', '5 Grams', '2.5 Grams', '1 Gram'], array_column($rows, 1));

        $perGram = 438993 / $tola;
        foreach ($m as [, $checked, $key, $json]) {
            $prices = json_decode(html_entity_decode($json), true);
            $this->assertCount(7, $prices);
            foreach ($grams as $i => $g) {
                $this->assertSame((int) round($perGram * ((int) $key / 24) * $g), (int) $prices[$i], "$key weight #$i");
            }
            // The 1 Tola and 10 Grams prices match the purity table beside it.
            $this->assertStringContainsString('Rs '.number_format($prices[1]), $html);
            $this->assertStringContainsString('Rs '.number_format($prices[2]), $html);
            if ($checked === 'true') {
                // The default (24K) is already printed before any click.
                foreach ($prices as $i => $price) {
                    $this->assertSame('Rs '.number_format($price), $rows[$i][2]);
                }
            }
        }

        // No board price, no calculator (and no error).
        MetalRate::query()->delete();
        LiveRates::forget();
        $this->get('/gold-rate')->assertOk()->assertDontSee('Gold Rate Calculator')->assertSee('The rate is not available right now');
    }
}
