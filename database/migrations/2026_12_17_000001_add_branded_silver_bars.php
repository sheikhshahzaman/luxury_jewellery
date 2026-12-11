<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Silver Bars become branded-only: PSL, RGL and KBE.
 *
 * Only the brand and weight combinations that were verified against the makers' own pages or product photos are added:
 *   PSL: 1, 5, 10, 100 tola and 1 KG    RGL: 1, 5, 10 tola and 1 KG    KBE: 1, 10, 100 tola and 1 KG
 * (RGL's 1 oz is a coin, not a bar, so it is not listed. No JB bar could be verified.)
 * Prices stay on the live silver rate. Each brand has its own premium % in Admin -> Settings -> Silver bar brands (a product
 * can override it), and the packaging charge keeps the store's existing bar rule. The premium and the stock start at 0 and
 * are set in Admin.
 * The earlier silver bar listings (assay card, minted, gift box, sample "ARY" silver) are switched OFF, not deleted, and the
 * silver bar sizes that now have no product are hidden. Silver jewellery, gold bars, customers and orders are not touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasTable('categories')) {
            return;
        }

        if (! Schema::hasColumn('products', 'brand')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('brand', 40)->nullable()->index();
            });
        }
        foreach (['psl', 'rgl', 'kbe'] as $brand) {
            if (Setting::get('silver_bar_premium_'.$brand) === null) {
                Setting::set('silver_bar_premium_'.$brand, '0');
            }
        }

        $group = Category::whereNull('parent_id')->where('slug', 'silver-bars')->first();
        if (! $group) {
            return;
        }

        // Weight sections, lightest first. 5 tola and 100 tola are new for silver.
        $sections = ['1-tola' => '1 Tola', '5-tola' => '5 Tola', '10-tola' => '10 Tola', '100-tola' => '100 Tola', '1-kg' => '1 KG'];
        $categories = [];
        $position = 0;
        foreach ($sections as $slug => $name) {
            $category = Category::where('parent_id', $group->id)->where('slug', $slug)->first()
                ?? Category::create(['parent_id' => $group->id, 'name' => $name, 'slug' => $slug, 'sort_order' => $position, 'is_active' => true]);
            $category->forceFill(['sort_order' => $position, 'is_active' => true])->save();
            $categories[$slug] = $category;
            $position++;
        }
        // The other silver bar sizes have no verified branded bar, so their pages are hidden (nothing is deleted).
        Category::where('parent_id', $group->id)->whereNotIn('slug', array_keys($sections))->update(['is_active' => false]);

        // size => [category slug, label, weight, unit, grams text]
        $sizes = [
            '1-tola' => ['1-tola', '1 Tola', 1, 'tola', 'about 11.66 g'],
            '5-tola' => ['5-tola', '5 Tola', 5, 'tola', 'about 58.32 g'],
            '10-tola' => ['10-tola', '10 Tola', 10, 'tola', 'about 116.6 g'],
            '100-tola' => ['100-tola', '100 Tola', 100, 'tola', 'about 1,166 g'],
            '1-kg' => ['1-kg', '1 KG', 1, 'kg', '1,000 g'],
        ];
        // brand => [sizes, what is marked on the bar]
        $brands = [
            'PSL' => ['sizes' => ['1-tola', '5-tola', '10-tola', '100-tola', '1-kg'], 'marks' => fn ($s) => "the PSL logo, the weight ({$s}), 999.0 and FINE SILVER".($s === '100 Tola' ? '' : ' and an XRF-TESTED panel')],
            'RGL' => ['sizes' => ['1-tola', '5-tola', '10-tola', '1-kg'], 'marks' => fn ($s) => 'the RGL logo, Fine Silver 999.0, the weight ('.($s === '1 KG' ? '1000 grams' : $s).'), XRF-TESTED and PAKISTAN'],
            'KBE' => ['sizes' => ['1-tola', '10-tola', '100-tola', '1-kg'], 'marks' => fn ($s) => match ($s) {
                '1 Tola' => 'the KBE logo on its presentation card, with 1 TOLA, 999.0 and FINE SILVER on the bar',
                '10 Tola' => 'the KBE logo, 10 TOLAS FINE SILVER and 999.0 on the front, and a repeating KBE pattern on the back',
                '100 Tola' => 'the KBE logo, 100 TOLAS, SILVER 999.0 and a QR code',
                default => 'the KBE logo, 1000g, SILVER 999.0 and a QR code',
            }],
        ];

        $sort = ['1-tola' => 0, '5-tola' => 1, '10-tola' => 2, '100-tola' => 3, '1-kg' => 4];
        $keep = [];
        foreach ($sizes as $size => [$categorySlug, $label, $weight, $unit, $grams]) {
            foreach (['PSL', 'RGL', 'KBE'] as $b => $brand) {
                if (! in_array($size, $brands[$brand]['sizes'], true)) {
                    continue;
                }
                $name = "{$brand} {$label} Silver Bar";
                $slug = strtolower($brand).'-'.$size.'-silver-bar';
                $file = "{$brand}-".str_replace(' ', '-', $label)."-Silver-Bar.webp";
                $marks = ($brands[$brand]['marks'])($label);
                $fields = [
                    'category_id' => $categories[$categorySlug]->id,
                    'name' => $name, 'brand' => $brand,
                    'description' => "{$name}: a 999.0 fine silver bar of {$label} ({$grams}), marked with {$marks}. Priced from today's silver rate on the LAX Jewellers rates board.",
                    'details' => "Specifications\n· Brand: {$brand}\n· Metal: Silver\n· Purity: 999.0 fine silver\n· Weight: {$label} (1 tola = 11.6638 g; {$grams})\n· Markings: {$marks}\n\nHandling\n· Keep in the original packaging\n· Handle by the edges and avoid touching the faces",
                    'metal' => 'Silver', 'purity' => '999.0', 'weight' => $weight, 'weight_unit' => $unit,
                    'pricing_method' => 'live', 'making_percent' => 0, 'wastage_percent' => 0, 'premium_percent' => 0,
                    'uses_common_premium' => true, 'premium_override' => null, 'packaging_fee' => null,
                    'stock' => 0, 'tag' => null, 'is_active' => true,
                    'image' => 'media/silver-bars/'.$file,
                    'image_alt' => "{$name}",
                ];
                $product = Product::where('slug', $slug)->first();
                if ($product) {
                    // Never overwrite stock or prices someone has already edited; only make sure it is a live, branded bar.
                    $product->forceFill(['brand' => $brand, 'is_active' => true, 'uses_common_premium' => $product->uses_common_premium])->save();
                } else {
                    $product = Product::create($fields + ['slug' => $slug, 'sku' => 'LAX-SB-'.strtoupper($size).'-'.$brand]);
                }
                // list lightest first, then PSL, RGL, KBE (the listing is newest first)
                $product->forceFill(['created_at' => now()->subSeconds($sort[$size] * 4 + $b)])->save();
                $keep[] = $product->id;
            }
        }

        // Switch off every other silver bar listing (only inside the Silver Bars categories). Nothing is deleted.
        $ids = Category::where('parent_id', $group->id)->pluck('id')->push($group->id);
        Product::whereIn('category_id', $ids)->whereNotIn('id', $keep)->update(['is_active' => false]);
    }

    public function down(): void
    {
        // Nothing is removed. Switch listings back on in Admin -> Products if you want them again.
    }
};