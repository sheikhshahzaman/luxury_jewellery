<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The ARY gold bars: ten sizes, each under its own weight page in Gold Bars (and so on the main Gold Bars page too).
 *
 * - Adds the five gold-bar sizes that did not exist yet (50 grams, 1 ounce, half tola, 2 tola, 5 tola) and puts the
 *   gold-bar sizes in weight order. Silver bars are untouched.
 * - Turns the five existing ARY placeholder listings (tagged "Sample": 1 g, 2.5 g, 5 g, 10 g, 1 tola) into the real
 *   products, and adds the five missing ones. A product an admin has already edited (no "Sample" tag) is left alone.
 * - Prices stay on the live gold rate: the metal, purity and weight drive the price, so nothing is hard-coded. The
 *   ARY premium is NOT assumed: it starts at 0% and, like stock (which starts at 0 until the real quantity is entered),
 *   is set per product in Admin → Products.
 * - Images are the ARY product photos, stored under public/media/ary/.
 */
return new class extends Migration
{
    /** slug => [name, category slug, weight, unit, size label, image file, sku] */
    protected function bars(): array
    {
        return [
            'ary-gold-bar-1-gram' => ['ARY Gold Bar 1 Gram', '1-gram', 1, 'gram', '1 gram', 'ARY-1-Gram-Gold-Bar.jpg', 'LAX-GB-1-GRAM-ARY'],
            'ary-gold-bar-25-grams' => ['ARY Gold Bar 2.5 Grams', '2-5-grams', 2.5, 'gram', '2.5 grams', 'ARY-2.5-Gram-Gold-Bar.jpg', 'LAX-GB-2-5-GRAMS-ARY'],
            'ary-gold-bar-5-grams' => ['ARY Gold Bar 5 Grams', '5-grams', 5, 'gram', '5 grams', 'ARY-5-Gram-Gold-Bar.jpg', 'LAX-GB-5-GRAMS-ARY'],
            'ary-gold-bar-10-grams' => ['ARY Gold Bar 10 Grams', '10-grams', 10, 'gram', '10 grams', 'ARY-10-Gram-Gold-Bar.jpg', 'LAX-GB-10-GRAMS-ARY'],
            'ary-gold-bar-50-grams' => ['ARY Gold Bar 50 Grams', '50-grams', 50, 'gram', '50 grams', 'ARY-50-Gram-Gold-Bar.jpg', 'LAX-GB-50-GRAMS-ARY'],
            'ary-gold-bar-1-ounce' => ['ARY Gold Bar 1 Ounce', '1-ounce', 1, 'oz', '1 ounce', 'ARY-1-Ounce-Gold-Bar.jpg', 'LAX-GB-1-OUNCE-ARY'],
            'ary-gold-bar-half-tola' => ['ARY Gold Bar Half Tola', 'half-tola', 0.5, 'tola', 'half a tola', 'ARY-Half-Tola-Gold-Bar.jpg', 'LAX-GB-HALF-TOLA-ARY'],
            'ary-gold-bar-1-tola' => ['ARY Gold Bar 1 Tola', '1-tola', 1, 'tola', '1 tola', 'ARY-1-Tola-Gold-Bar.jpg', 'LAX-GB-1-TOLA-ARY'],
            'ary-gold-bar-2-tola' => ['ARY Gold Bar 2 Tola', '2-tola', 2, 'tola', '2 tola', 'ARY-2-Tola-Gold-Bar.jpg', 'LAX-GB-2-TOLA-ARY'],
            'ary-gold-bar-5-tola' => ['ARY Gold Bar 5 Tola', '5-tola', 5, 'tola', '5 tola', 'ARY-5-Tola-Gold-Bar.jpg', 'LAX-GB-5-TOLA-ARY'],
        ];
    }

    /** Weight order of every gold-bar size. */
    protected function order(): array
    {
        return ['1-gram', '2-5-grams', '5-grams', '10-grams', '50-grams', '1-ounce', 'half-tola', '1-tola', '2-tola', '5-tola', '10-tola', '1-kg'];
    }

    public function up(): void
    {
        if (! Schema::hasTable('categories') || ! Schema::hasTable('products')) {
            return;
        }

        $group = Category::whereNull('parent_id')->where('slug', 'gold-bars')->first();
        if (! $group) {
            return;
        }

        // 1. The missing sizes, then weight order for all of them.
        $names = ['50-grams' => '50 Grams', '1-ounce' => '1 Ounce', 'half-tola' => 'Half Tola', '2-tola' => '2 Tola', '5-tola' => '5 Tola'];
        foreach ($names as $slug => $name) {
            Category::where('parent_id', $group->id)->where('slug', $slug)->firstOr(fn () => Category::create([
                'parent_id' => $group->id, 'name' => $name, 'slug' => $slug, 'sort_order' => 0, 'is_active' => true,
            ]));
        }
        foreach ($this->order() as $position => $slug) {
            Category::where('parent_id', $group->id)->where('slug', $slug)->update(['sort_order' => $position]);
        }

        // 2. The products. Listed as new, lightest first at the top of the default (newest first) Gold Bars listing.
        $position = 0;
        foreach ($this->bars() as $slug => [$name, $categorySlug, $weight, $unit, $size, $image, $sku]) {
            $category = Category::where('parent_id', $group->id)->where('slug', $categorySlug)->first();
            if (! $category) {
                continue;
            }
            $listedAt = now()->subSeconds($position++);

            $product = Product::where('slug', $slug)->first() ?? Product::where('sku', $sku)->first();

            // An ARY product the admin has already edited (no longer a placeholder) is theirs: leave it.
            if ($product && $product->tag !== 'Sample') {
                continue;
            }

            $fields = [
                'category_id' => $category->id,
                'name' => $name,
                'description' => "{$name}: a 24K gold bar of {$size} with a fineness of 999.0, presented on its original ARY card (Millat by ARY) with the weight, fineness and ARY certification printed on it. Priced from today's gold rate on the LAX Jewellers rates board.",
                'details' => "Specifications\n· Brand: ARY (Millat by ARY)\n· Metal: Gold\n· Purity: 24K (999.0)\n· Weight: {$size}\n· Certified by: ARY\n\nHandling\n· Keep in the original packaging\n· Handle by the edges and avoid touching the faces",
                'metal' => 'Gold',
                'purity' => '24K (999.0)',
                'weight' => $weight,
                'weight_unit' => $unit,
                'pricing_method' => 'live',
                'making_percent' => 0,
                'wastage_percent' => 0,
                'premium_percent' => 0,   // set the ARY premium per product in Admin → Products
                'stock' => 0,             // set the real quantity per product in Admin → Products
                'tag' => null,
                'is_active' => true,
                'image' => 'media/ary/'.$image,
                'image_alt' => "{$name}: the bar and its ARY card",
            ];

            if ($product) {
                $product->forceFill($fields + ['created_at' => $listedAt])->save();
            } else {
                Product::create($fields + ['slug' => $slug, 'sku' => $sku])->forceFill(['created_at' => $listedAt])->save();
            }
        }
    }

    public function down(): void
    {
        // Added data is kept: removing products or categories that may now hold orders is never done automatically.
    }
};
