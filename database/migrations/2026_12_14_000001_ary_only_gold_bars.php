<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Gold Bars become ARY-only.
 *
 * - 10 Tola: the real ARY 10 tola bar, shown with both of its sides (front: ARY, 10 TOLAS, 999.0, GOLD, DUBAI; back: the ARY
 *   pattern and QR code), cut out of the reference photograph onto a transparent background.
 * - 1 KG: no official ARY 1 kg bar or photo has been verified, so this is a plain "Gold Bar 1 KG" with a generic illustration
 *   that is labelled as such. It is not named or presented as an ARY product.
 * - Every other gold bar in the Gold Bars categories (the old assay card / minted / gift box listings) is switched OFF, not
 *   deleted, so orders and history stay intact and any of them can be switched back on in Admin → Products.
 * - Silver bars, jewellery, customers and orders are not touched.
 * Prices stay on the live gold rate; the premium and the stock start at 0 and are set per product in Admin → Products.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories') || ! Schema::hasTable('products')) {
            return;
        }

        $group = Category::whereNull('parent_id')->where('slug', 'gold-bars')->first();
        if (! $group) {
            return;
        }
        $tola10 = Category::where('parent_id', $group->id)->where('slug', '10-tola')->first();
        $kg = Category::where('parent_id', $group->id)->where('slug', '1-kg')->first();

        $keep = [];

        // 10 Tola: the real ARY bar.
        if ($tola10) {
            $product = Product::where('slug', 'ary-gold-bar-10-tola')->first();
            if (! $product || $product->tag === 'Sample') {
                $fields = [
                    'category_id' => $tola10->id,
                    'name' => 'ARY Gold Bar 10 Tola',
                    'description' => 'ARY Gold Bar 10 Tola: a 24K gold bar of 10 tolas (about 116.6 g) with a fineness of 999.0. The front is engraved ARY, 10 TOLAS, 999.0, GOLD and DUBAI; the back carries the ARY pattern and a QR code. Priced from today\'s gold rate on the LAX Jewellers rates board.',
                    'details' => "Specifications\n· Brand: ARY\n· Metal: Gold\n· Purity: 24K (999.0)\n· Weight: 10 tola (1 tola = 11.6638 g)\n· Front: ARY logo, 10 TOLAS, 999.0, GOLD, DUBAI\n· Back: ARY pattern with a QR code\n\nHandling\n· Keep in the original packaging\n· Handle by the edges and avoid touching the faces",
                    'metal' => 'Gold', 'purity' => '24K (999.0)', 'weight' => 10, 'weight_unit' => 'tola',
                    'pricing_method' => 'live', 'making_percent' => 0, 'wastage_percent' => 0,
                    'premium_percent' => 0, // set the ARY premium in Admin → Products
                    'stock' => 0,           // set the real quantity in Admin → Products
                    'tag' => null, 'is_active' => true,
                    'image' => 'media/ary/ARY-10-Tola-Gold-Bar.png',
                    'image_alt' => 'ARY 10 Tola gold bar: front (ARY, 10 TOLAS, 999.0, GOLD, DUBAI) and back (ARY pattern with QR code)',
                ];
                if ($product) {
                    $product->forceFill($fields + ['created_at' => now()->subSeconds(10)])->save();
                } else {
                    $product = Product::create($fields + ['slug' => 'ary-gold-bar-10-tola', 'sku' => 'LAX-GB-10-TOLA-ARY']);
                    $product->forceFill(['created_at' => now()->subSeconds(10)])->save();
                }
                $product->images()->delete();
                $product->images()->create(['path' => 'media/ary/ARY-10-Tola-Gold-Bar-Front.png', 'sort_order' => 0]);
                $product->images()->create(['path' => 'media/ary/ARY-10-Tola-Gold-Bar-Back.png', 'sort_order' => 1]);
            }
            $keep[] = $product->id;
        }

        // 1 KG: a generic bar, clearly labelled as such (no official ARY product or photo was available).
        if ($kg) {
            $product = Product::where('slug', 'gold-bar-1-kg')->first() ?? Product::where('slug', 'ary-gold-bar-1-kg')->first();
            if (! $product || $product->tag === 'Sample') {
                $fields = [
                    'category_id' => $kg->id,
                    'name' => 'Gold Bar 1 KG',
                    'description' => 'A 1 kg gold bar. The picture is a generic illustration of a gold bar and is not an official ARY product image. Please confirm the make and exact specifications with LAX Jewellers before you order. Priced from today\'s gold rate on the LAX Jewellers rates board.',
                    'details' => "Specifications\n· Metal: Gold\n· Purity: 24K (exact fineness confirmed by LAX Jewellers)\n· Weight: 1 kg\n\nAbout the picture\n· A generic illustration, not an official ARY product image\n\nHandling\n· Keep in the original packaging\n· Handle by the edges and avoid touching the faces",
                    'metal' => 'Gold', 'purity' => '24K', 'weight' => 1, 'weight_unit' => 'kg',
                    'pricing_method' => 'live', 'making_percent' => 0, 'wastage_percent' => 0,
                    'premium_percent' => 0, 'stock' => 0,
                    'tag' => 'Generic image', 'is_active' => true,
                    'image' => 'media/ary/Generic-1-KG-Gold-Bar.png',
                    'image_alt' => 'Generic illustration of a 1 kg gold bar, front and back (not an official ARY product image)',
                ];
                if ($product) {
                    $product->forceFill($fields + ['slug' => 'gold-bar-1-kg', 'sku' => 'LAX-GB-1-KG-GENERIC', 'created_at' => now()->subSeconds(11)])->save();
                } else {
                    $product = Product::create($fields + ['slug' => 'gold-bar-1-kg', 'sku' => 'LAX-GB-1-KG-GENERIC']);
                    $product->forceFill(['created_at' => now()->subSeconds(11)])->save();
                }
                $product->images()->delete();
                $product->images()->create(['path' => 'media/ary/Generic-1-KG-Gold-Bar-Front.png', 'sort_order' => 0]);
                $product->images()->create(['path' => 'media/ary/Generic-1-KG-Gold-Bar-Back.png', 'sort_order' => 1]);
            }
            $keep[] = $product->id;
        }

        // List the bars lightest first (the default Gold Bars listing is newest first), so all twelve sit together at the top in weight order.
        $order = ['ary-gold-bar-1-gram', 'ary-gold-bar-25-grams', 'ary-gold-bar-5-grams', 'ary-gold-bar-10-grams', 'ary-gold-bar-50-grams', 'ary-gold-bar-1-ounce',
            'ary-gold-bar-half-tola', 'ary-gold-bar-1-tola', 'ary-gold-bar-2-tola', 'ary-gold-bar-5-tola', 'ary-gold-bar-10-tola', 'gold-bar-1-kg'];
        foreach ($order as $position => $slug) {
            Product::where('slug', $slug)->update(['created_at' => now()->subSeconds($position)]);
        }

        // Switch off every other gold bar (only the Gold Bars categories). Nothing is deleted.
        $ids = Category::where('parent_id', $group->id)->pluck('id')->push($group->id);
        Product::whereIn('category_id', $ids)
            ->where('name', 'not like', 'ARY Gold Bar%')
            ->whereNotIn('id', $keep)
            ->update(['is_active' => false]);
    }

    public function down(): void
    {
        // Nothing is removed. Switch bars back on in Admin → Products if you want them again.
    }
};
