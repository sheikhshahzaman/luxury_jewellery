<?php

use App\Support\CategoryTree;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('categories')->restrictOnDelete();

            // "rings" now exists under both gold-jewellery and silver-jewellery.
            $table->dropUnique(['slug']);
            $table->unique(['parent_id', 'slug']);
        });

        // Menu: Gold Jewellery, Silver Jewellery, Gold Bars, Silver Bars and their sub-categories.
        CategoryTree::sync();
    }

    public function down(): void
    {
        \App\Models\Category::whereNotNull('parent_id')->delete();
        \App\Models\Category::whereIn('slug', array_keys(CategoryTree::definition()))->delete();

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['parent_id', 'slug']);
            $table->dropConstrainedForeignId('parent_id');
            $table->unique('slug');
        });
    }
};
