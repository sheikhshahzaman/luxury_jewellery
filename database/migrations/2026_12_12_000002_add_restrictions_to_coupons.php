<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Coupon rules: a cap on the discount, a limit per customer, and the products / categories it applies to. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->unsignedInteger('per_user_limit')->nullable();
            $table->json('product_ids')->nullable();
            $table->json('category_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('coupons', fn (Blueprint $table) => $table->dropColumn(['max_discount', 'per_user_limit', 'product_ids', 'category_ids']));
    }
};