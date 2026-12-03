<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('metal', 20)->nullable()->after('sku');        // Gold or Silver
            $table->string('purity', 40)->nullable()->after('metal');     // 22K, 21K, 18K, 24K (999.9), 925 …
            $table->decimal('weight', 10, 3)->nullable()->after('purity'); // grams
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['metal', 'purity', 'weight']);
        });
    }
};
