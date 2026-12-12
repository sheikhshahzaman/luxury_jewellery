<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Roman Urdu versions of the Gold Information blog articles.
 *
 * A translation is one row per article and language, linked to the article by post_id, so the English article and its Roman Urdu
 * version are one record with two languages (same slug, /blogs/{slug} and /ur/blogs/{slug}) and are edited independently in Admin.
 * Only blog articles get translations; News and every other page are untouched.
 *
 * The starter translations in database/translations/blog-ur/{slug}.md are added only for articles that exist and have no Roman Urdu
 * version yet, so anything edited or removed in Admin is never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('post_translations')) {
            Schema::create('post_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('post_id');
                $table->string('locale', 12);
                $table->string('title');
                $table->text('excerpt')->nullable();
                $table->longText('body');
                $table->string('category')->nullable();
                $table->string('meta_title')->nullable();
                $table->string('meta_description', 400)->nullable();
                $table->string('image_alt')->nullable();
                $table->boolean('is_published')->default(true);
                $table->timestamps();
                $table->unique(['post_id', 'locale']);
                $table->foreign('post_id')->references('id')->on('posts')->cascadeOnDelete();
            });
        }

        // One file per article: a header (slug, title, excerpt, category, meta_title, meta_description, image_alt) between two "---" lines,
        // then the Markdown body.
        foreach (glob(database_path('translations/blog-ur').'/*.md') ?: [] as $file) {
            if (! preg_match('/\A---\R(.*?)\R---\R(.*)\z/s', (string) file_get_contents($file), $m)) {
                continue;
            }
            $data = ['body' => trim($m[2])];
            foreach (preg_split('/\R/', $m[1]) as $line) {
                if (preg_match('/^([a-z_]+):\s*(.*)$/', $line, $kv)) {
                    $data[$kv[1]] = trim($kv[2]) !== '' ? trim($kv[2]) : null;
                }
            }
            if (empty($data['slug']) || empty($data['title']) || $data['body'] === '') {
                continue;
            }
            $post = DB::table('posts')->where('type', 'blog')->where('slug', $data['slug'])->first();
            if (! $post || DB::table('post_translations')->where('post_id', $post->id)->where('locale', 'ur')->exists()) {
                continue;
            }
            DB::table('post_translations')->insert([
                'post_id' => $post->id, 'locale' => 'ur',
                'title' => $data['title'], 'excerpt' => $data['excerpt'] ?? null, 'body' => $data['body'], 'category' => $data['category'] ?? null,
                'meta_title' => $data['meta_title'] ?? null, 'meta_description' => $data['meta_description'] ?? null, 'image_alt' => $data['image_alt'] ?? null,
                'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('post_translations');
    }
};