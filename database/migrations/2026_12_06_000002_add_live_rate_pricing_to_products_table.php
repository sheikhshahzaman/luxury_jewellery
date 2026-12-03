<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Live-rate pricing: a product can follow the store's gold/silver board instead of a typed price.
 *
 * Every existing product stays "fixed" (pricing_method) with its weight in grams (weight_unit),
 * so nothing changes until an admin switches a product to live-rate pricing.
 * `price` keeps holding the final price either way (for live products it is recalculated).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('weight_unit', 10)->default('gram')->after('weight');        // gram, tola, kg, oz
            $table->string('pricing_method', 10)->default('fixed')->after('weight_unit'); // fixed or live
            $table->decimal('making_percent', 6, 2)->default(0)->after('pricing_method');
            $table->decimal('wastage_percent', 6, 2)->default(0)->after('making_percent');
            $table->decimal('premium_percent', 6, 2)->default(0)->after('wastage_percent');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['weight_unit', 'pricing_method', 'making_percent', 'wastage_percent', 'premium_percent']);
        });
    }
};
