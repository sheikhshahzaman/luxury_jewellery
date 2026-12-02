<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders keep the automatic offers and the bar packaging charge as their own lines, apart from the
 * coupon `discount`:
 *   total = subtotal - discount - offer_discount + packaging_fee - packaging_discount + shipping + tax + payment fee
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('offer_discount', 12, 2)->default(0)->after('coupon_code');   // 4% 5-tola offer + shopping discount
            $table->json('offers')->nullable()->after('offer_discount');                  // [{key, label, amount}]
            $table->decimal('packaging_fee', 12, 2)->default(0)->after('offers');         // Rs. 3,500 per bar
            $table->decimal('packaging_discount', 12, 2)->default(0)->after('packaging_fee'); // 30% off with 5 gold bars
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['offer_discount', 'offers', 'packaging_fee', 'packaging_discount']);
        });
    }
};
