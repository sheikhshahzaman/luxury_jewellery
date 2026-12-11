<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer Reviews page: reviews (for example from Google) that the store owner adds by hand in Admin -> Customer reviews.
 * Nothing is fetched or imported automatically, and the table starts empty. The old per-product reviews table is left as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('body');
            $table->date('reviewed_on')->nullable();
            $table->string('photo')->nullable();
            $table->string('source', 40)->default('Google');
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_reviews');
    }
};