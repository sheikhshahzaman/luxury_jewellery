<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

/**
 * One product, shown once.
 *
 * The ARY card photos (and the KBE 10, 100 tola and 1 kg photos) each showed TWO items side by side: the front and the back of the
 * same bar. On a product page and in a listing that looked like the product appearing twice. Each photo is now split:
 *   - the main picture is the FRONT only (one card / one bar), and
 *   - the back of an ARY card is the second picture in the product's gallery.
 * The old image files are left on disk, and a product whose picture was already changed in Admin is not touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ary = [
            'ary-gold-bar-1-gram' => '1-Gram', 'ary-gold-bar-25-grams' => '2.5-Gram', 'ary-gold-bar-5-grams' => '5-Gram',
            'ary-gold-bar-10-grams' => '10-Gram', 'ary-gold-bar-50-grams' => '50-Gram', 'ary-gold-bar-1-ounce' => '1-Ounce',
            'ary-gold-bar-half-tola' => 'Half-Tola', 'ary-gold-bar-1-tola' => '1-Tola', 'ary-gold-bar-2-tola' => '2-Tola', 'ary-gold-bar-5-tola' => '5-Tola',
        ];
        foreach ($ary as $slug => $size) {
            $product = Product::where('slug', $slug)->first();
            if (! $product || $product->image !== "media/ary/ARY-{$size}-Gold-Bar.jpg") {
                continue; // missing, or its picture was already replaced by hand
            }
            $product->forceFill([
                'image' => "media/ary/ARY-{$size}-Gold-Bar.webp",
                'image_alt' => "{$product->name}: front of the card",
            ])->save();
            $product->images()->delete();
            $product->images()->create(['path' => "media/ary/ARY-{$size}-Gold-Bar-Back.webp", 'sort_order' => 0]);
        }

        // 10 tola and 1 kg already have separate front and back pictures; the main picture was a combined one.
        foreach ([
            'ary-gold-bar-10-tola' => ['media/ary/ARY-10-Tola-Gold-Bar.png', 'media/ary/ARY-10-Tola-Gold-Bar-Front.png', 'media/ary/ARY-10-Tola-Gold-Bar-Back.png', 'front of the ARY 10 tola bar'],
            'gold-bar-1-kg' => ['media/ary/Generic-1-KG-Gold-Bar.png', 'media/ary/Generic-1-KG-Gold-Bar-Front.png', 'media/ary/Generic-1-KG-Gold-Bar-Back.png', 'front of the generic 1 kg gold bar illustration (not an official ARY product image)'],
        ] as $slug => [$old, $front, $back, $alt]) {
            $product = Product::where('slug', $slug)->first();
            if (! $product || $product->image !== $old) {
                continue;
            }
            $product->forceFill(['image' => $front, 'image_alt' => ucfirst($alt)])->save();
            $product->images()->delete();
            $product->images()->create(['path' => $back, 'sort_order' => 0]);
        }
    }

    public function down(): void
    {
        // Nothing is removed. The earlier pictures are still on disk and can be chosen again in Admin -> Products.
    }
};