<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MetalRate;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\LiveRates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoldPlatedCollectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        LiveRates::forget();
    }

    protected function piece(string $child = 'rings', string $name = 'Gold-Plated Test Ring', int $price = 2500): Product
    {
        $cat = Category::where('slug', $child)->whereHas('parent', fn ($q) => $q->where('slug', 'gold-plated-jewellery'))->firstOrFail();

        return Product::create(['category_id' => $cat->id, 'name' => $name, 'slug' => str($name)->slug(), 'price' => $price, 'stock' => 5, 'is_active' => true, 'image' => 'https://example.test/gp.jpg']);
    }

    public function test_the_collection_exists_with_the_jewellery_types_and_every_page_loads(): void
    {
        $group = Category::whereNull('parent_id')->where('slug', 'gold-plated-jewellery')->firstOrFail();
        $this->assertSame('Gold-Plated Jewellery', $group->name);
        $this->assertTrue($group->isGroup());
        $this->assertSame(
            ['rings', 'necklaces', 'chains', 'earrings', 'bracelets', 'bangles', 'pendants', 'sets', 'nose-pins', 'anklets'],
            $group->children()->orderBy('sort_order')->pluck('slug')->all()
        );

        $this->get('/gold-plated-jewellery')->assertOk()->assertSee('Gold-Plated Jewellery');
        foreach ($group->children as $child) {
            $this->get('/gold-plated-jewellery/'.$child->slug)->assertOk();
        }
        // The other groups are untouched.
        $this->assertSame(10, Category::where('slug', 'gold-jewellery')->firstOrFail()->children()->count());
        $this->assertSame(12, Category::where('slug', 'gold-bars')->firstOrFail()->children()->count()); // 7 original sizes + the 5 ARY sizes
        $this->assertSame(9, Category::where('slug', 'silver-bars')->firstOrFail()->children()->count()); // 7 original sizes + 5 tola and 100 tola
    }

    public function test_seo_titles_headings_banner_and_sitemap(): void
    {
        Setting::set('hide_from_search', '0');
        $html = $this->get('/gold-plated-jewellery')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Gold-Plated Jewellery in Islamabad | LAX Jewellers</title>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('class="gpb"', $html); // premium banner on the collection page
        $this->assertStringContainsString('href="'.url('/gold-plated-jewellery/bangles').'"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/gold-plated-jewellery').'">', $html);
        $this->assertStringContainsString('content="index, follow', $html);

        $rings = $this->get('/gold-plated-jewellery/rings')->assertOk()->getContent();
        $this->assertStringContainsString('<title>Gold-Plated Rings in Islamabad | LAX Jewellers</title>', $rings);
        $this->assertStringNotContainsString('class="gpb"', $rings);

        $xml = $this->get('/sitemap.xml')->getContent();
        foreach (['/gold-plated-jewellery', '/gold-plated-jewellery/rings', '/gold-plated-jewellery/anklets'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml, $path);
        }
    }

    public function test_navigation_footer_mobile_shop_home_and_about_include_gold_plated(): void
    {
        $home = $this->get('/')->assertOk()->getContent();
        $url = url('/gold-plated-jewellery');

        $this->assertMatchesRegularExpression('/<a href="'.preg_quote($url, '/').'"[^>]*nav-group-link[^>]*>Gold-Plated<\/a>/', $home); // desktop nav
        $this->assertMatchesRegularExpression('/<div class="ms-row">\s*<a href="'.preg_quote($url, '/').'">Gold-Plated<\/a>/', $home); // mobile menu
        $this->assertGreaterThanOrEqual(3, substr_count($home, 'href="'.$url.'"'));
        $this->assertStringContainsString('Gold-Plated Jewellery', $home);
        $this->assertStringContainsString('Gold, silver and gold-plated jewellery', $home); // hero slide 2
        $this->assertStringContainsString('Does LAX Jewellers sell gold-plated jewellery?', $home);

        $shop = $this->get('/gold-jewellery')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.$url.'" ', $shop); // phone chips and drawer
        $this->assertStringContainsString('<a href="'.$url.'/rings">', $this->get('/gold-plated-jewellery')->getContent());

        $this->get('/about')->assertOk()->assertSee('Gold-plated jewellery');
    }

    public function test_it_is_a_product_collection_with_no_live_rate_and_no_rate_page(): void
    {
        foreach ([['gold', 438993], ['silver', 7996]] as [$metal, $buy]) {
            MetalRate::create(['key' => "{$metal}_1_tola", 'metal' => $metal, 'label' => '1 Tola', 'unit' => 'tola', 'quantity' => 1, 'buy' => $buy, 'sell' => $buy - 1000, 'is_active' => true]);
        }
        LiveRates::forget();
        $product = $this->piece();

        $html = $this->get('/product/'.$product->slug)->assertOk()->getContent();
        $this->assertStringNotContainsString('Rate (Per Tola)', $html); // no "Today's Gold Rate" box
        $this->assertStringContainsString('Rs. 2,500', $html); // its own price, not worked out from the gold rate
        $this->assertNull($product->rateMetal());
        $this->assertFalse($product->isGoldJewellery()); // excluded from the gold-jewellery offers

        // Rates pages mention gold and silver only.
        foreach (['/rates', '/gold-rate', '/silver-rate'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match('/<main>(.*?)<\/main>/s', $html, $main); // the menu and footer link to every collection; the rate pages themselves do not
            $this->assertStringNotContainsString('plated', strtolower($main[1]), $path);
        }
        // No separate gold-plated rate page exists.
        foreach (['/gold-plated-rate', '/gold-plated-rates', '/gold-plated-jewellery-rate'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->assertSame(['gold', 'silver'], MetalRate::query()->orderBy('metal')->pluck('metal')->unique()->values()->all());
    }

    public function test_products_are_listed_and_managed_through_the_existing_admin(): void
    {
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'gp@test.com', 'password' => 'password', 'role' => 'admin']));
        $bangles = Category::where('slug', 'bangles')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-plated-jewellery'))->firstOrFail();

        // The group is offered when creating a category, and a new sub-category can be added under it.
        $this->get('/admin/categories/create')->assertOk()->assertSee('Gold-Plated Jewellery');
        $this->post('/admin/categories', ['parent_id' => $bangles->parent_id, 'name' => 'Kadas', 'is_active' => 1])->assertRedirect();
        $this->assertTrue(Category::where('parent_id', $bangles->parent_id)->where('slug', 'kadas')->exists());
        $this->get('/gold-plated-jewellery/kadas')->assertOk();

        // A fixed-price product can be added to it and appears on the collection and home pages.
        $this->post('/admin/products', [
            'name' => 'Gold-Plated Bridal Bangle', 'category_id' => $bangles->id, 'price' => 4800, 'stock' => 3, 'is_active' => 1,
            'pricing_method' => 'fixed', 'description' => 'A gold-plated bangle.',
        ])->assertRedirect();
        $product = Product::where('name', 'Gold-Plated Bridal Bangle')->firstOrFail();
        $this->assertSame('fixed', $product->pricing_method);

        $this->get('/gold-plated-jewellery')->assertSee('Gold-Plated Bridal Bangle');
        $this->get('/gold-plated-jewellery/bangles')->assertSee('Gold-Plated Bridal Bangle');
        $this->get('/')->assertSee('Gold-Plated Bridal Bangle');

        // The group is part of the menu and cannot be deleted.
        $group = Category::where('slug', 'gold-plated-jewellery')->firstOrFail();
        $this->delete('/admin/categories/'.$group->id)->assertSessionHas('error');
        $this->assertTrue(Category::whereKey($group->id)->exists());
    }

    public function test_the_migration_adds_only_this_group_and_never_restores_other_deleted_categories(): void
    {
        $group = Category::where('slug', 'gold-plated-jewellery')->firstOrFail();
        // Simulate the admin having removed a gold sub-category and the new group before the migration runs.
        $anklets = Category::where('slug', 'anklets')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->firstOrFail();
        $anklets->delete();
        $group->children()->delete();
        $group->delete();

        (require database_path('migrations/2026_12_11_000001_add_gold_plated_jewellery_collection.php'))->up();

        $this->assertTrue(Category::where('slug', 'gold-plated-jewellery')->exists());
        $this->assertSame(10, Category::where('slug', 'gold-plated-jewellery')->first()->children()->count());
        $this->assertFalse(Category::where('slug', 'anklets')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->exists()); // not brought back

        // Running it again changes nothing.
        $before = Category::count();
        (require database_path('migrations/2026_12_11_000001_add_gold_plated_jewellery_collection.php'))->up();
        $this->assertSame($before, Category::count());
    }

    public function test_diamond_page_shows_a_sourced_indicative_guide_not_live_prices(): void
    {
        $html = $this->get('/diamond-rate')->assertOk()->getContent();
        $guide = config('diamond_guide');

        $this->assertStringContainsString('Indicative diamond price guide', $html);
        $this->assertStringContainsString('No live diamond rate', $html);
        $this->assertStringContainsString('researched on 5 December 2026', $html);
        $this->assertStringContainsString('We found no reliable published price per carat for diamonds in Pakistan', $html);

        // Every source is named, linked and dated, with its currency and unit.
        foreach ($guide['sources'] as $src) {
            $this->assertStringContainsString($src['url'], $html);
            $this->assertStringContainsString(e($src['dated']), $html);
            $this->assertStringContainsString(e($src['currency']), $html);
        }
        // Figures appear exactly as configured (no conversions or averages).
        $this->assertStringContainsString('$700 – $7,500', $html);
        $this->assertStringContainsString('$2,000 – $14,000', $html);
        $this->assertStringContainsString('$350 – $2,500', $html);
        $this->assertStringContainsString('Not live prices', $html);
        $this->assertStringContainsString('the 1 carat index dropped 0.9%', $html);
        $this->assertStringNotContainsString('Rs ', substr($html, strpos($html, 'rp-guide'), 20000)); // no rupee figures in the guide

        // The figures live in one config file, so the guide can be refreshed without code changes.
        foreach (['natural', 'lab', 'sources', 'researched_on'] as $key) {
            $this->assertArrayHasKey($key, $guide);
        }
        // FAQ schema still matches the visible questions.
        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);
        $faq = collect($m[1])->flatMap(fn ($j) => json_decode($j, true)['@graph'] ?? [])->firstWhere('@type', 'FAQPage');
        $this->assertContains('Are the diamond prices on this page current or live?', collect($faq['mainEntity'])->pluck('name')->all());
    }
}
