<?php

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock, premium and packaging for the ARY gold bars (the eleven ARY sizes and the generic 1 kg bar).
 *
 * - products.uses_common_premium: the bar follows the one common premium % (Admin → Settings → ARY gold bars) unless
 *   products.premium_override is filled in. Only these twelve bars are switched on; no other product is touched.
 * - products.packaging_fee: the packaging charge per piece for this product. Empty means "use the store default", so every
 *   other bar (silver bars and so on) keeps charging the default exactly as before.
 * - The common premium starts at 0.336175 %. It was worked out from the reference selling price, not guessed: on 11 Dec 2026
 *   the live 1 tola gold rate was Rs 406,633 and the ARY 1 tola bar sells at Rs 408,000, so 408,000 / 406,633 - 1 = 0.336175 %.
 *   It is a percentage, so it scales with each bar's weight and the live gold value.
 */
return new class extends Migration
{
    /** slug => packaging charge per piece (PKR) */
    protected function bars(): array
    {
        return [
            'ary-gold-bar-1-gram' => 3500, 'ary-gold-bar-25-grams' => 3500, 'ary-gold-bar-5-grams' => 3500, 'ary-gold-bar-10-grams' => 3500,
            'ary-gold-bar-50-grams' => 3500, 'ary-gold-bar-1-ounce' => 3500, 'ary-gold-bar-half-tola' => 3500, 'ary-gold-bar-1-tola' => 3500,
            'ary-gold-bar-2-tola' => 3500, 'ary-gold-bar-5-tola' => 3500,
            'ary-gold-bar-10-tola' => 0, 'gold-bar-1-kg' => 0,
        ];
    }

    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('uses_common_premium')->default(false);
            $table->decimal('premium_override', 9, 6)->nullable();
            $table->decimal('packaging_fee', 10, 2)->nullable();
        });

        if (setting('ary_bar_premium_percent') === null) {
            Setting::set('ary_bar_premium_percent', '0.336175');
        }

        foreach ($this->bars() as $slug => $packaging) {
            $product = Product::where('slug', $slug)->first();
            if (! $product) {
                continue;
            }
            $product->forceFill(['uses_common_premium' => true, 'packaging_fee' => $packaging, 'stock' => 10])->save(); // saving re-prices it
        }
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['uses_common_premium', 'premium_override', 'packaging_fee']));
    }
};