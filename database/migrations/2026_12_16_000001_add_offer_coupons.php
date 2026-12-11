<?php

use App\Models\Category;
use App\Models\Coupon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The five offers on the Offers page, as coupon codes (no automatic discounts):
 *   SILVER5000   Rs. 5,000 off Silver Jewellery orders from Rs. 65,000
 *   SILVER6      6% off Silver Jewellery orders from Rs. 100,000
 *   GOLD3        3% off qualifying 5 tola Gold Jewellery
 *   GOLDPACK40   40% off the packaging of Gold Bars when buying 5 or more
 *   SILVER10     10% off Silver Jewellery orders from Rs. 1,000,000
 * Each coupon is limited to its own category, and the minimum is counted on that category's items only.
 * Older public coupons are taken off the Offers page (they stay in Admin → Coupons; switch them off there if you want).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->unsignedInteger('min_qty')->nullable();      // at least this many eligible items in the cart
            $table->decimal('min_item_tola', 8, 3)->nullable();  // only items weighing at least this many tola qualify
        });

        $group = fn (string $slug) => Category::whereNull('parent_id')->where('slug', $slug)->value('id');
        $silver = $group('silver-jewellery');
        $gold = $group('gold-jewellery');
        $bars = $group('gold-bars');

        $offers = [
            'SILVER5000' => ['fixed', 5000, 65000, [$silver], null, null],
            'SILVER6' => ['percent', 6, 100000, [$silver], null, null],
            'GOLD3' => ['percent', 3, null, [$gold], null, 5],
            'GOLDPACK40' => ['packaging_percent', 40, null, [$bars], 5, null],
            'SILVER10' => ['percent', 10, 1000000, [$silver], null, null],
        ];

        foreach ($offers as $code => [$type, $value, $minOrder, $categories, $minQty, $minTola]) {
            Coupon::updateOrCreate(['code' => $code], [
                'type' => $type, 'value' => $value, 'min_order' => $minOrder, 'min_qty' => $minQty, 'min_item_tola' => $minTola,
                'category_ids' => array_values(array_filter($categories)) ?: null, 'product_ids' => null,
                'max_discount' => null, 'max_uses' => null, 'per_user_limit' => null, 'starts_at' => null, 'expires_at' => null,
                'is_active' => true, 'is_public' => true,
            ]);
        }

        Coupon::whereNotIn('code', array_keys($offers))->update(['is_public' => false]);
    }

    public function down(): void
    {
        Schema::table('coupons', fn (Blueprint $table) => $table->dropColumn(['min_qty', 'min_item_tola']));
    }
};