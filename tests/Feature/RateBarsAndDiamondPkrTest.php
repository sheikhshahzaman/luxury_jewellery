<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MetalRate;
use App\Models\Product;
use App\Models\Setting;
use App\Services\DiamondPkr;
use App\Services\LiveRates;
use App\Services\SpotRates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RestoresOriginalSilverBars;
use Tests\TestCase;

class RateBarsAndDiamondPkrTest extends TestCase
{
    use RefreshDatabase;
    use RestoresOriginalSilverBars;

    protected function setUp(): void
    {
        parent::setUp();
        $this->restoreOriginalSilverBars();
        Setting::flushCache();
        Product::where('slug', 'like', 'ary-gold-bar-%')->orWhere('slug', 'gold-bar-1-kg')->delete(); // the real ARY bars are tested in AryGoldBarsTest
        LiveRates::forget();
        foreach ([['gold', 438993], ['silver', 7996]] as [$metal, $buy]) {
            MetalRate::create(['key' => "{$metal}_1_tola", 'metal' => $metal, 'label' => '1 Tola', 'unit' => 'tola', 'quantity' => 1, 'buy' => $buy, 'sell' => $buy - 4000, 'is_active' => true]);
        }
        LiveRates::forget();
    }

    protected function bar(string $group, string $name, ?string $tag = null, bool $active = true): Product
    {
        $parent = Category::where('slug', $group)->whereNull('parent_id')->firstOrFail();
        $cat = $parent->children()->orderBy('sort_order')->firstOrFail();

        return Product::create(['category_id' => $cat->id, 'name' => $name, 'slug' => str($name)->slug(), 'price' => 150000, 'stock' => 5, 'is_active' => $active, 'tag' => $tag, 'image' => 'https://example.test/bar.jpg']);
    }

    public function test_bars_sections_list_real_products_with_a_buy_now_link_to_each(): void
    {
        $gold = $this->bar('gold-bars', 'Test Gold Bar 10g');
        $silver = $this->bar('silver-bars', 'Test Silver Bar 100g');

        foreach (['/gold-rate' => [$gold, $silver], '/silver-rate' => [$silver, $gold], '/rates' => [$gold, null]] as $path => [$shown, $absent]) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString($shown->name, $html, $path);
            $this->assertStringContainsString('href="'.route('product.show', $shown).'" class="btn btn-gold rp-bar-buy"', $html, $path);
            $this->assertStringContainsString('Rs. 150,000', $html);
            $this->assertStringContainsString('https://example.test/bar.jpg', $html);
            if ($absent) {
                $this->assertStringNotContainsString($absent->name, $this->mainOf($html), "$path shows only its own metal's bars");
            }
            // The link goes to a product page that exists.
            $this->get(route('product.show', $shown))->assertOk();
        }
        // Live rates shows both, gold first.
        $live = $this->get('/rates')->getContent();
        $this->assertStringContainsString($silver->name, $live);
        $this->assertLessThan(strpos($live, $silver->name), strpos($live, $gold->name));
        $this->assertLessThan(strpos($live, 'id="diamond-rates"'), strpos($live, $silver->name)); // bars, then diamonds, at the bottom
    }

    public function test_sample_inactive_and_missing_bars_are_never_shown(): void
    {
        $this->bar('gold-bars', 'Placeholder Gold Bar', 'Sample');
        $this->bar('gold-bars', 'Hidden Gold Bar', null, false);

        foreach (['/gold-rate', '/silver-rate', '/rates'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('Placeholder Gold Bar', $html, $path);
            $this->assertStringNotContainsString('Hidden Gold Bar', $html, $path);
            $this->assertStringNotContainsString('rp-bar-buy', $html, "$path has no bars section without real products");
        }
    }

    public function test_bars_have_item_list_schema_and_pages_keep_their_rates_and_calculator(): void
    {
        $bar = $this->bar('gold-bars', 'Test Gold Bar 10g');
        $html = $this->get('/gold-rate')->assertOk()->getContent();

        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);
        $nodes = collect($m[1])->flatMap(fn ($j) => json_decode($j, true)['@graph'] ?? []);
        $list = $nodes->firstWhere('@type', 'ItemList');
        $this->assertSame(route('product.show', $bar), $list['itemListElement'][0]['url']);
        $this->assertStringContainsString('<meta property="og:image" content="https://example.test/bar.jpg">', $html);

        // Existing functionality is still there.
        foreach (['24K', '22K', '21K', '18K', 'Gold Rate Calculator'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->get('/silver-rate')->assertOk()->assertSee('Silver rate by purity');
        $this->get('/rates/live')->assertOk();
    }

    public function test_pkr_diamond_table_is_a_labelled_conversion_at_the_current_usd_pkr_rate(): void
    {
        // Without a USD/PKR rate nothing is invented: no table, and the page says so.
        $this->assertNull(app(DiamondPkr::class)->table());
        $this->get('/rates')->assertOk()->assertSee('Diamond rates');

        app(SpotRates::class)->saveManual(['USDPKR' => ['bid' => 280.0, 'ask' => 281.0]]);
        $rate = app(SpotRates::class)->current()['USDPKR']['mid'];
        $table = app(DiamondPkr::class)->table();
        $this->assertEqualsWithDelta(280.5, $rate, 0.0001);
        $this->assertEqualsWithDelta($rate, $table['rate'], 0.0001);
        $guide = config('diamond_guide.sources.dp');
        foreach ($table['rows'] as $row) {
            $this->assertSame(0, $row['per_ct'][0] % 1000, 'rounded to the nearest Rs 1,000');
            $this->assertLessThanOrEqual($row['per_ct'][1], $row['per_ct'][0] + 1000 * 100);
        }

        foreach (['/rates', '/diamond-rate'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('Rs ', $html);
            $this->assertStringContainsString($guide['url'], $html, "$path names its source");
            $this->assertStringContainsString('not a live price', strtolower($html), "$path states the limits");
            $this->assertStringContainsString('5 December 2026', $html);
        }
        $this->assertStringContainsString('id="diamond-rates"', $this->get('/rates')->getContent());
    }

    public function test_seo_copy_is_original_structured_and_has_no_gold_plated_mention(): void
    {
        Setting::set('hide_from_search', '0');
        foreach (['/gold-rate' => ['Gold rate today in Pakistan', 'per tola', '11.6638', '22K', 'international gold rate', 'USD'], '/silver-rate' => ['silver rate', 'chandi', '925', 'international silver rate', '1 kg'], '/diamond-rate' => ['diamond rate in Pakistan', 'PKR', 'per carat', 'lab-grown']] as $path => $needles) {
            $html = $this->get($path)->assertOk()->getContent();
            $main = $this->mainOf($html);
            foreach ($needles as $needle) {
                $this->assertStringContainsStringIgnoringCase($needle, $main, "$path mentions $needle");
            }
            $this->assertStringNotContainsString('plated', strtolower($main), $path);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertMatchesRegularExpression('/<h3>[^<]+<\/h3>/', $main); // article subheadings
        }
        // Internal links between the rate pages.
        $gold = $this->mainOf($this->get('/gold-rate')->getContent());
        foreach ([route('rate.silver'), route('rate.diamond'), route('rates.index')] as $url) {
            $this->assertStringContainsString('href="'.$url.'"', $gold);
        }
    }

    protected function mainOf(string $html): string
    {
        preg_match('/<main[^>]*>(.*?)<\/main>/s', $html, $main);

        return $main[1] ?? $html;
    }
}
