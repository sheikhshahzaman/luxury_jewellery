<?php

use App\Support\BlogSeed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * News and Gold Information articles. The ten starter guides in App\Support\BlogSeed are general, evergreen
 * explainers (no prices, no market news) and are added only if their slug is not already there, so the admin's own
 * edits or deletions are never overwritten. No news articles are created: those are for the admin to publish.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->index();
            $table->string('title');
            $table->string('slug');
            $table->text('excerpt')->nullable();
            $table->longText('body');
            $table->string('image')->nullable();
            $table->string('category')->nullable();
            $table->string('author_name')->default('LAX Jewellers');
            $table->string('author_role')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
            $table->unique(['type', 'slug']);
        });

        $now = now();
        foreach (BlogSeed::articles() as $i => $a) {
            DB::table('posts')->insertOrIgnore([
                'type' => 'blog', 'title' => $a['title'], 'slug' => $a['slug'], 'excerpt' => $a['excerpt'], 'body' => $a['body'],
                'image' => $a['image'], 'category' => $a['category'], 'author_name' => 'LAX Jewellers Editorial Team',
                'author_role' => 'Jewellery guides', 'is_published' => true,
                // Staggered by a minute so the list order is stable; dated when added, not back-dated.
                'published_at' => $now->copy()->subMinutes($i), 'meta_title' => $a['meta_title'], 'meta_description' => $a['meta_description'],
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};