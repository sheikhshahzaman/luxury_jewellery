<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per-page SEO the admin can set: title, description, canonical URL, noindex and image alt text. All optional. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['products', 'categories'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->string('meta_title')->nullable();
                $table->string('meta_description', 320)->nullable();
                $table->string('canonical_url', 500)->nullable();
                $table->boolean('noindex')->default(false);
                $table->string('image_alt')->nullable();
            });
        }

        Schema::table('posts', function (Blueprint $table) {
            $table->string('canonical_url', 500)->nullable();
            $table->boolean('noindex')->default(false);
            $table->string('image_alt')->nullable();
            $table->boolean('is_featured')->default(false);
        });
    }

    public function down(): void
    {
        foreach (['products', 'categories'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['meta_title', 'meta_description', 'canonical_url', 'noindex', 'image_alt']));
        }
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn(['canonical_url', 'noindex', 'image_alt', 'is_featured']));
    }
};