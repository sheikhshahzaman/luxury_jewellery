<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Orders can be collected from the shop instead of delivered. Existing orders are all deliveries. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'delivery_method')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('delivery_method', 12)->default('delivery');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'delivery_method')) {
            Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('delivery_method'));
        }
    }
};