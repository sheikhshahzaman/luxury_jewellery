<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Prices are shown as "Rs. 1,500" instead of "$1,500". Only values that still match the original
 * demo setup are changed (shipping fee, free-shipping threshold, announcement text, demo coupons);
 * anything the admin has set themselves is left alone.
 */
return new class extends Migration
{
    /** key => [old demo value, new value] */
    protected array $settings = [
        'currency_symbol' => ['$', 'Rs.'],
        'shipping_fee' => ['15', '500'],
        'free_shipping_min' => ['150', '50000'],
        'announcement' => [
            'Complimentary shipping on orders over $150 ✦ Easy 30 day returns',
            'Complimentary shipping on orders over Rs. 50,000 ✦ Easy 30 day returns',
        ],
        'value_2_text' => [
            'Insured express delivery on all orders over $150.',
            'Insured express delivery on all orders over Rs. 50,000.',
        ],
    ];

    /** code => [[column, old, new], ...] */
    protected array $coupons = [
        'WELCOME10' => [['min_order', 100, 10000]],
        'GILDED50' => [['value', 50, 5000], ['min_order', 500, 50000]],
        'VIP15' => [['min_order', 300, 30000]],
    ];

    public function up(): void
    {
        foreach ($this->settings as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $old)->update(['value' => $new]);
        }

        foreach ($this->coupons as $code => $changes) {
            foreach ($changes as [$column, $old, $new]) {
                DB::table('coupons')->where('code', $code)->where($column, $old)->update([$column => $new]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->settings as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $new)->update(['value' => $old]);
        }

        foreach ($this->coupons as $code => $changes) {
            foreach ($changes as [$column, $old, $new]) {
                DB::table('coupons')->where('code', $code)->where($column, $new)->update([$column => $old]);
            }
        }
    }
};
