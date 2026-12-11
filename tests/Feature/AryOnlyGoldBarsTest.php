<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Gold Bars are ARY-only: the 10 tola bar with both sides, a clearly generic 1 kg bar, and every older gold bar switched off. */
class AryOnlyGoldBarsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    protected function category(string $group, string $slug): Category
    {
        return Category::where('slug', $slug)->whereHas('parent', fn ($q) => $q->where('slug', $group))->firstOrFail();
    }

    protected function migration()
    {
        return require database_path('migrations/2026_12_14_000001_ary_only_gold_bars.php');
    }

    public function test_the_10_tola_bar_shows_both_sides_on_transparent_backgrounds(): void
    {
        $bar = Product::where('slug', 'ary-gold-bar-10-tola')->firstOrFail();
        $this->assertSame('ARY Gold Bar 10 Tola', $bar->name);
        $this->assertSame('10-tola', $bar->category->slug);
        $this->assertSame('24K (999.0)', $bar->purity);
        $this->assertEquals(10, (float) $bar->weight);
        $this->assertSame('tola', $bar->weight_unit);
        $this->assertNull($bar->tag);
        $this->assertSame('media/ary/ARY-10-Tola-Gold-Bar-Front.png', $bar->image); // the front only: one bar per picture
        $this->assertSame(['media/ary/ARY-10-Tola-Gold-Bar-Back.png'], $bar->images()->orderBy('sort_order')->pluck('path')->all());

        // The cut-outs are real PNGs with a transparent background (no photographic backdrop left).
        foreach (['ARY-10-Tola-Gold-Bar.png', 'ARY-10-Tola-Gold-Bar-Front.png', 'ARY-10-Tola-Gold-Bar-Back.png'] as $file) {
            $path = public_path('media/ary/'.$file);
            $this->assertSame('image/png', mime_content_type($path), $file);
            [$w, $h] = getimagesize($path);
            $this->assertSame([1000, 1000], [$w, $h], $file);
            if (function_exists('imagecreatefrompng')) {
                $img = imagecreatefrompng($path);
                foreach ([[3, 3], [996, 3], [3, 996], [996, 996], [500, 40]] as [$x, $y]) {
                    $this->assertSame(127, (imagecolorat($img, $x, $y) >> 24) & 0x7F, "$file ($x,$y) is fully transparent");
                }
                imagedestroy($img);
            }
        }

        // The product page opens on the front, with the back as the second picture (the combined picture is no longer used).
        $html = $this->get('/product/ary-gold-bar-10-tola')->assertOk()->assertSee('ARY Gold Bar 10 Tola')->assertSee('999.0')->getContent();
        foreach (['ARY-10-Tola-Gold-Bar-Front.png', 'ARY-10-Tola-Gold-Bar-Back.png'] as $file) {
            $this->assertStringContainsString('media/ary/'.$file, $html);
        }
        $this->assertStringNotContainsString('media/ary/ARY-10-Tola-Gold-Bar.png', $html);
        $this->assertStringNotContainsStringIgnoringCase('millatgold', $html);
    }

    public function test_the_1_kg_bar_is_shown_as_a_generic_bar_and_never_as_an_ary_product(): void
    {
        $kg = Product::where('slug', 'gold-bar-1-kg')->firstOrFail();
        $this->assertSame('Gold Bar 1 KG', $kg->name);
        $this->assertStringNotContainsStringIgnoringCase('ary', $kg->name.$kg->slug.$kg->sku);
        $this->assertSame('1-kg', $kg->category->slug);
        $this->assertSame('Generic image', $kg->tag);
        $this->assertSame('kg', $kg->weight_unit);
        $this->assertSame('media/ary/Generic-1-KG-Gold-Bar-Front.png', $kg->image);
        $this->assertFileExists(public_path('media/ary/Generic-1-KG-Gold-Bar-Front.png'));

        $page = $this->get('/product/gold-bar-1-kg')->assertOk()->assertSee('generic illustration')->assertSee('not an official ARY product image')->getContent();
        $this->assertStringContainsString('media/ary/Generic-1-KG-Gold-Bar-Front.png', $page);
        $this->get('/gold-bars/1-kg')->assertOk()->assertSee('Gold Bar 1 KG')->assertSee('Generic image');
    }

    public function test_the_main_gold_bars_page_lists_all_twelve_denominations_in_weight_order(): void
    {
        $html = $this->get('/gold-bars')->assertOk()->getContent();
        $names = ['ARY Gold Bar 1 Gram', 'ARY Gold Bar 2.5 Grams', 'ARY Gold Bar 5 Grams', 'ARY Gold Bar 10 Grams', 'ARY Gold Bar 50 Grams', 'ARY Gold Bar 1 Ounce', 'ARY Gold Bar Half Tola', 'ARY Gold Bar 1 Tola', 'ARY Gold Bar 2 Tola', 'ARY Gold Bar 5 Tola', 'ARY Gold Bar 10 Tola', 'Gold Bar 1 KG'];
        $last = -1;
        foreach ($names as $name) {
            $pos = strpos($html, '>'.$name.'<');
            $this->assertNotFalse($pos, "$name is on the main Gold Bars page");
            $this->assertGreaterThan($last, $pos, "$name comes after the lighter bars");
            $last = $pos;
        }
        $this->assertStringContainsString('12 pieces', $html);
        foreach (['10-tola' => 'ARY Gold Bar 10 Tola', '1-kg' => 'Gold Bar 1 KG'] as $page => $name) {
            $this->get('/gold-bars/'.$page)->assertOk()->assertSee($name);
        }
    }

    public function test_older_gold_bars_are_switched_off_everywhere_but_nothing_else_changes_or_is_deleted(): void
    {
        $oneGram = $this->category('gold-bars', '1-gram');
        $old = Product::create(['category_id' => $oneGram->id, 'name' => 'Gold Bar 1 Gram with Assay Card', 'slug' => 'gold-bar-1-gram-with-assay-card', 'metal' => 'Gold', 'purity' => '24K (999.9)', 'weight' => 1, 'weight_unit' => 'gram', 'pricing_method' => 'live', 'stock' => 9, 'is_active' => true, 'price' => 1]);
        $oldKg = Product::create(['category_id' => $this->category('gold-bars', '1-kg')->id, 'name' => 'Gold Minted Bar 1 KG', 'slug' => 'gold-minted-bar-1-kg', 'metal' => 'Gold', 'purity' => '24K (999.9)', 'weight' => 1, 'weight_unit' => 'kg', 'pricing_method' => 'live', 'stock' => 9, 'is_active' => true, 'price' => 1]);
        $silver = Product::create(['category_id' => $this->category('silver-bars', '1-gram')->id, 'name' => 'Silver Bar 1 Gram with Assay Card', 'slug' => 'silver-bar-1-gram-ac', 'metal' => 'Silver', 'purity' => '999', 'weight' => 1, 'weight_unit' => 'gram', 'stock' => 9, 'is_active' => true, 'price' => 5]);
        $ring = Product::create(['category_id' => $this->category('gold-jewellery', 'rings')->id, 'name' => 'Test Gold Ring', 'slug' => 'test-gold-ring', 'stock' => 9, 'is_active' => true, 'price' => 100]);
        $this->assertStringContainsString('Assay Card', $this->get('/gold-bars/1-gram')->getContent()); // visible before

        $this->migration()->up();

        $this->assertFalse($old->fresh()->is_active);
        $this->assertFalse($oldKg->fresh()->is_active);
        $this->assertTrue($silver->fresh()->is_active);
        $this->assertTrue($ring->fresh()->is_active);
        $this->assertTrue(Product::whereKey([$old->id, $oldKg->id, $silver->id, $ring->id])->count() === 4); // nothing deleted
        $this->assertTrue(Product::where('slug', 'ary-gold-bar-1-gram')->first()->is_active);

        foreach (['/gold-bars', '/gold-bars/1-gram', '/gold-bars/1-kg', '/search?q=Assay', '/sitemap.xml', '/gold-rate', '/rates'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('Gold Bar 1 Gram with Assay Card', $html, $url);
            $this->assertStringNotContainsString('Gold Minted Bar 1 KG', $html, $url);
        }
        $this->get('/product/gold-bar-1-gram-with-assay-card')->assertNotFound();
        $this->get('/silver-bars')->assertOk(); // silver bars are a separate collection (branded PSL / RGL / KBE bars)
        $this->assertStringNotContainsString('/product/gold-bar-1-gram-with-assay-card', $this->get('/sitemap.xml')->getContent());

        // The rate pages show only the ARY bars now.
        $gold = $this->get('/gold-rate')->getContent();
        $this->assertStringContainsString('ARY Gold Bar 1 Gram', $gold);

        // Running it again is harmless, and the admin can bring any old bar back.
        $this->migration()->up();
        $admin = User::create(['name' => 'Admin', 'email' => 'a@t.com', 'password' => 'password', 'role' => 'admin']);
        $this->actingAs($admin)->post('/admin/products/'.$old->slug.'/quick', ['stock' => 9, 'is_active' => 1])->assertSessionHas('success');
        $this->get('/product/gold-bar-1-gram-with-assay-card')->assertOk();
    }

    public function test_placeholders_become_the_real_10_tola_and_generic_1_kg_without_duplicates(): void
    {
        Product::whereIn('slug', ['ary-gold-bar-10-tola', 'gold-bar-1-kg'])->delete();
        $tolaCat = $this->category('gold-bars', '10-tola');
        $kgCat = $this->category('gold-bars', '1-kg');
        $a = Product::create(['category_id' => $tolaCat->id, 'name' => 'ARY Gold Bar 10 Tola', 'slug' => 'ary-gold-bar-10-tola', 'sku' => 'LAX-GB-10-TOLA-ARY', 'metal' => 'Gold', 'purity' => '24K (999.9)', 'weight' => 10, 'weight_unit' => 'tola', 'pricing_method' => 'live', 'stock' => 12, 'tag' => 'Sample', 'image' => 'https://images.unsplash.com/x.jpg', 'is_active' => true, 'price' => 1]);
        $b = Product::create(['category_id' => $kgCat->id, 'name' => 'ARY Gold Bar 1 KG', 'slug' => 'ary-gold-bar-1-kg', 'sku' => 'LAX-GB-1-KG-ARY', 'metal' => 'Gold', 'purity' => '24K (999.9)', 'weight' => 1, 'weight_unit' => 'kg', 'pricing_method' => 'live', 'stock' => 5, 'tag' => 'Sample', 'image' => 'https://images.unsplash.com/y.jpg', 'is_active' => true, 'price' => 1]);

        $this->migration()->up();
        $this->migration()->up();

        $this->assertSame(1, Product::where('name', 'ARY Gold Bar 10 Tola')->count());
        $this->assertSame(1, Product::where('weight_unit', 'kg')->whereHas('category', fn ($q) => $q->where('slug', '1-kg')->whereHas('parent', fn ($p) => $p->where('slug', 'gold-bars')))->count());
        $this->assertSame($a->id, Product::where('slug', 'ary-gold-bar-10-tola')->first()->id);
        $kg = $b->fresh();
        $this->assertSame('Gold Bar 1 KG', $kg->name);
        $this->assertSame('gold-bar-1-kg', $kg->slug);
        $this->assertSame(0, $kg->stock);
        $this->assertSame('media/ary/ARY-10-Tola-Gold-Bar.png', $a->fresh()->image);
        $this->assertSame(0, Product::where('name', 'like', 'ARY%')->where('tag', 'Sample')->count());
    }
}