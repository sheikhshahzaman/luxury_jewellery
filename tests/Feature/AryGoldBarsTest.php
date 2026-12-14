<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MetalRate;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\LiveRates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The ARY gold bars: ten sizes, each on its own weight page and on the main Gold Bars page, priced on the live gold rate. */
class AryGoldBarsTest extends TestCase
{
    use RefreshDatabase;

    /** slug => [name, weight page, weight, unit, image file] */
    protected const BARS = [
        'ary-gold-bar-1-gram' => ['ARY Gold Bar 1 Gram', '1-gram', 1, 'gram', 'ARY-1-Gram-Gold-Bar.webp'],
        'ary-gold-bar-25-grams' => ['ARY Gold Bar 2.5 Grams', '2-5-grams', 2.5, 'gram', 'ARY-2.5-Gram-Gold-Bar.webp'],
        'ary-gold-bar-5-grams' => ['ARY Gold Bar 5 Grams', '5-grams', 5, 'gram', 'ARY-5-Gram-Gold-Bar.webp'],
        'ary-gold-bar-10-grams' => ['ARY Gold Bar 10 Grams', '10-grams', 10, 'gram', 'ARY-10-Gram-Gold-Bar.webp'],
        'ary-gold-bar-50-grams' => ['ARY Gold Bar 50 Grams', '50-grams', 50, 'gram', 'ARY-50-Gram-Gold-Bar.webp'],
        'ary-gold-bar-1-ounce' => ['ARY Gold Bar 1 Ounce', '1-ounce', 1, 'oz', 'ARY-1-Ounce-Gold-Bar.webp'],
        'ary-gold-bar-half-tola' => ['ARY Gold Bar Half Tola', 'half-tola', 0.5, 'tola', 'ARY-Half-Tola-Gold-Bar.webp'],
        'ary-gold-bar-1-tola' => ['ARY Gold Bar 1 Tola', '1-tola', 1, 'tola', 'ARY-1-Tola-Gold-Bar.webp'],
        'ary-gold-bar-2-tola' => ['ARY Gold Bar 2 Tola', '2-tola', 2, 'tola', 'ARY-2-Tola-Gold-Bar.webp'],
        'ary-gold-bar-5-tola' => ['ARY Gold Bar 5 Tola', '5-tola', 5, 'tola', 'ARY-5-Tola-Gold-Bar.webp'],
        'ary-gold-bar-10-tola' => ['ARY Gold Bar 10 Tola', '10-tola', 10, 'tola', 'ARY-10-Tola-Gold-Bar-Front.png'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        LiveRates::forget();
    }

    protected function board(): void
    {
        MetalRate::create(['key' => 'gold_1_tola', 'metal' => 'gold', 'label' => '1 Tola', 'unit' => 'tola', 'quantity' => 1, 'buy' => 400000, 'sell' => 396000, 'is_active' => true]);
        LiveRates::forget();
    }

    public function test_all_ten_ary_sizes_exist_once_with_the_right_weight_purity_category_and_image(): void
    {
        $this->assertSame(11, Product::where('name', 'like', 'ARY Gold Bar%')->count()); // the ten Millat-card sizes + the 10 tola bar

        foreach (self::BARS as $slug => [$name, $page, $weight, $unit, $image]) {
            $product = Product::where('slug', $slug)->firstOrFail();
            $this->assertSame($name, $product->name);
            $this->assertSame('Gold', $product->metal);
            $this->assertSame('24K (999.0)', $product->purity);
            $this->assertEquals($weight, (float) $product->weight, $slug);
            $this->assertSame($unit, $product->weight_unit, $slug);
            $this->assertSame('live', $product->pricing_method);
            $this->assertTrue($product->is_active);
            $this->assertNull($product->tag); // real products, not placeholders
            $this->assertSame($page, $product->category->slug, "$slug sits on its own weight page");
            $this->assertSame('gold-bars', $product->category->parent->slug);

            // The photo is a file of ours with the agreed name, and nothing in the path points at where it came from.
            $this->assertSame('media/ary/'.$image, $product->image);
            $this->assertFileExists(public_path('media/ary/'.$image), $image);
            $this->assertSame(asset('media/ary/'.$image), $product->image_url);
            $this->assertStringNotContainsStringIgnoringCase('millat', $product->image.$product->slug.$product->sku);
            $this->assertGreaterThan(20000, filesize(public_path('media/ary/'.$image)));
            $this->assertSame(str_ends_with($image, '.png') ? 'image/png' : 'image/webp', mime_content_type(public_path('media/ary/'.$image)));

            // One card per picture: the back of the card is the second gallery picture, not part of the main one.
            $back = str_replace(['.webp', '-Front.png'], ['-Back.webp', '-Back.png'], $image);
            $this->assertSame(['media/ary/'.$back], $product->images()->pluck('path')->all());
            $this->assertFileExists(public_path('media/ary/'.$back));
            [$w, $h] = getimagesize(public_path('media/ary/'.$image));
            [$bw, $bh] = getimagesize(public_path('media/ary/'.$back));
            $this->assertSame([1000, 1000], [$w, $h, ]);
            $this->assertSame([1000, 1000], [$bw, $bh]);
        }

        // Silver bars are untouched; gold bars gained the five new sizes in weight order.
        $gold = Category::where('slug', 'gold-bars')->firstOrFail()->children()->orderBy('sort_order')->pluck('slug')->all();
        $this->assertSame(['1-gram', '2-5-grams', '5-grams', '10-grams', '50-grams', '1-ounce', 'half-tola', '1-tola', '2-tola', '5-tola', '10-tola', '1-kg'], $gold);
        $this->assertCount(9, Category::where('slug', 'silver-bars')->firstOrFail()->children); // the 7 original sizes + 5 tola and 100 tola for the branded bars
    }

    public function test_each_bar_is_on_its_weight_page_and_the_main_gold_bars_page_with_a_working_link(): void
    {
        $main = $this->get('/gold-bars')->assertOk()->getContent();

        foreach (self::BARS as $slug => [$name, $page, $weight, $unit, $image]) {
            $weightPage = $this->get('/gold-bars/'.$page)->assertOk()->assertSee($name)->getContent();
            $this->assertStringContainsString('media/ary/'.$image, $weightPage, "$page shows its own photo");
            $this->assertStringContainsString('href="'.route('product.show', $slug).'"', $weightPage);

            // Not on the wrong weight pages.
            foreach (self::BARS as $otherSlug => [$otherName, $otherPage]) {
                if ($otherPage !== $page) {
                    $this->assertStringNotContainsString($otherName.'<', $weightPage, "$otherName must not appear on $page");
                }
            }

            // On the main page too, and the product page opens.
            $this->assertStringContainsString($name, $main, "$name on the main Gold Bars page");
            $this->assertStringContainsString('media/ary/'.$image, $main);

            $product = $this->get(route('product.show', $slug))->assertOk()->assertSee($name)->assertSee('ARY')->assertSee('999.0')->getContent();
            $this->assertStringContainsString('media/ary/'.$image, $product);
            $this->assertStringNotContainsStringIgnoringCase('millatgold', $product);
        }
        $this->assertStringNotContainsStringIgnoringCase('millatgold', $main);
    }

    public function test_the_new_weight_pages_have_proper_titles_articles_and_faqs(): void
    {
        foreach (['50-grams' => ['50 Gram', '50 Grams'], '1-ounce' => ['1 Ounce', '1 Ounce'], 'half-tola' => ['Half Tola', 'Half Tola'], '2-tola' => ['2 Tola', '2 Tola'], '5-tola' => ['5 Tola', '5 Tola']] as $slug => [$titleLabel, $h1Label]) {
            $html = $this->get('/gold-bars/'.$slug)->assertOk()->getContent();
            $this->assertStringContainsString("<title>{$titleLabel} Gold Bar Price in Pakistan | LAX Jewellers</title>", $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString("{$h1Label} Gold Bars", $html);
            $this->assertStringContainsString('Frequently asked questions', $html);
            $this->assertStringContainsString('<script type="application/ld+json">', $html);
        }
        $this->assertStringContainsString('/gold-bars/half-tola', $this->get('/sitemap.xml')->getContent());
    }

    public function test_prices_follow_the_live_gold_rate_and_each_weight(): void
    {
        $this->board();
        foreach (Product::where('name', 'like', 'ARY Gold Bar%')->get() as $product) {
            $product->save(); // live-rate products are priced when saved
        }
        $price = fn (string $slug) => (float) Product::where('slug', $slug)->first()->price;

        $perGram = 400000 / 11.6638 * 1.00336175; // gold value plus the common ARY premium
        $this->assertEqualsWithDelta($perGram * 1, $price('ary-gold-bar-1-gram'), 2);
        $this->assertEqualsWithDelta($perGram * 50, $price('ary-gold-bar-50-grams'), 2);
        $this->assertEqualsWithDelta(400000 * 1.00336175, $price('ary-gold-bar-1-tola'), 2);
        $this->assertEqualsWithDelta(200000 * 1.00336175, $price('ary-gold-bar-half-tola'), 2);
        $this->assertEqualsWithDelta(800000 * 1.00336175, $price('ary-gold-bar-2-tola'), 2);
        $this->assertEqualsWithDelta(2000000 * 1.00336175, $price('ary-gold-bar-5-tola'), 2);
        $this->assertEqualsWithDelta($perGram * 31.1035, $price('ary-gold-bar-1-ounce'), 2); // a troy ounce

        // A new rate re-prices them; nothing is stored as a fixed figure.
        MetalRate::where('key', 'gold_1_tola')->update(['buy' => 500000]);
        LiveRates::forget();
        Product::where('slug', 'ary-gold-bar-1-tola')->first()->save();
        $this->assertEqualsWithDelta(500000 * 1.00336175, $price('ary-gold-bar-1-tola'), 2);
    }

    public function test_every_ary_bar_can_be_managed_in_the_admin(): void
    {
        Storage::fake('public');
        $this->board();
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'password', 'role' => 'admin']);
        $this->actingAs($admin);

        foreach (self::BARS as $slug => [$name]) {
            $this->get('/admin/products/'.$slug.'/edit')->assertOk()->assertSee($name);
        }
        $this->get('/admin/products?q=ARY')->assertOk()->assertSee('ARY Gold Bar 50 Grams')->assertSee('ARY Gold Bar 5 Tola');

        $slug = 'ary-gold-bar-5-grams';
        $product = Product::where('slug', $slug)->firstOrFail();
        $base = [
            'name' => 'ARY Gold Bar 5 Grams', 'category_id' => $product->category_id, 'metal' => 'Gold', 'purity' => '24K (999.0)', 'weight' => 5, 'weight_unit' => 'gram',
            'pricing_method' => 'live', 'stock' => 0, 'is_active' => 1, 'making_percent' => 0, 'wastage_percent' => 0, 'premium_percent' => 0,
        ];

        // Premium and stock drive what customers can buy and pay.
        $this->put('/admin/products/'.$slug, ['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => 2, 'stock' => 7, 'name' => 'ARY Gold Bar 5 Grams (updated)'] + $base)->assertRedirect();
        $product->refresh();
        $this->assertSame(7, $product->stock);
        $this->assertSame('ARY Gold Bar 5 Grams (updated)', $product->name);
        $this->assertSame('ary-gold-bar-5-grams-updated', $product->slug); // renaming also renames the address
        $slug = $product->slug;
        $base['name'] = $product->name;
        $this->assertEqualsWithDelta(400000 / 11.6638 * 5 * 1.02, (float) $product->price, 3);

        // Change the photo from the admin.
        $this->put('/admin/products/'.$slug, ['image_file' => UploadedFile::fake()->image('new.jpg', 600, 600)] + $base)->assertRedirect();
        $this->assertStringStartsWith('products/', $product->fresh()->image);
        $this->assertStringContainsString('/storage/products/', $product->fresh()->image_url);

        // Quick stock edit and unpublish.
        $this->post('/admin/products/'.$slug.'/quick', ['stock' => 3, 'is_active' => 1])->assertSessionHas('success');
        $this->assertSame(3, $product->fresh()->stock);
        $this->post('/admin/products/'.$slug.'/quick', ['stock' => 3])->assertSessionHas('success');
        $this->get('/product/'.$slug)->assertNotFound();
        $this->assertStringNotContainsString('ARY Gold Bar 5 Grams', $this->get('/gold-bars/5-grams')->getContent());
        $this->post('/admin/products/'.$slug.'/quick', ['stock' => 3, 'is_active' => 1]);
        $this->get('/product/'.$slug)->assertOk();
    }

    public function test_the_migration_converts_placeholders_without_duplicates_and_leaves_edited_products_alone(): void
    {
        $migration = require database_path('migrations/2026_12_13_000001_add_ary_gold_bars.php');
        $category = Category::where('slug', '1-gram')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-bars'))->firstOrFail();

        // Start from the old placeholder state: a "Sample" ARY 1 gram bar with a stock photo, premium and stock.
        Product::where('name', 'like', 'ARY Gold Bar%')->delete();
        $sample = Product::create(['category_id' => $category->id, 'name' => 'ARY Gold Bar 1 Gram', 'slug' => 'ary-gold-bar-1-gram', 'sku' => 'LAX-GB-1-GRAM-ARY', 'metal' => 'Gold', 'purity' => '24K (999.9)', 'weight' => 1, 'weight_unit' => 'gram', 'pricing_method' => 'live', 'premium_percent' => 6, 'stock' => 10, 'tag' => 'Sample', 'image' => 'https://images.unsplash.com/x.jpg', 'is_active' => true, 'price' => 1]);
        $edited = Product::create(['category_id' => Category::where('slug', '1-tola')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-bars'))->firstOrFail()->id, 'name' => 'ARY Gold Bar 1 Tola', 'slug' => 'ary-gold-bar-1-tola', 'metal' => 'Gold', 'purity' => '24K (999.9)', 'weight' => 1, 'weight_unit' => 'tola', 'pricing_method' => 'live', 'premium_percent' => 3, 'stock' => 4, 'tag' => null, 'image' => 'products/mine.jpg', 'is_active' => true, 'price' => 1]);

        $migration->up();
        $migration->up(); // running it twice changes nothing more

        $this->assertSame(10, Product::where('name', 'like', 'ARY Gold Bar%')->count()); // this migration adds the ten Millat-card sizes (the 10 tola bar comes from the next one)
        $sample->refresh();
        $this->assertSame('media/ary/ARY-1-Gram-Gold-Bar.jpg', $sample->image);
        $this->assertNull($sample->tag);
        $this->assertSame('24K (999.0)', $sample->purity);
        $this->assertSame(0, $sample->stock); // the invented placeholder quantity is not kept

        $edited->refresh();
        $this->assertSame('products/mine.jpg', $edited->image);
        $this->assertSame(4, $edited->stock);
        $this->assertEquals(3.0, (float) $edited->premium_percent);
    }
}
