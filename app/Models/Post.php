<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One article. News ("/news") and the Gold Information blog ("/blogs") are the same thing with a different
 * `type`, managed together in Admin → News & Blog. The body is Markdown (## = H2, ### = H3); raw HTML is stripped.
 */
class Post extends Model
{
    public const NEWS = 'news';

    public const BLOG = 'blog';

    protected $fillable = [
        'type', 'title', 'slug', 'excerpt', 'body', 'image', 'category', 'author_name', 'author_role',
        'is_published', 'published_at', 'meta_title', 'meta_description',
        'canonical_url', 'noindex', 'image_alt', 'is_featured',
    ];

    protected $casts = [
        'noindex' => 'boolean',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->where('published_at', '<=', now());
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }


    public function getUrlAttribute(): string
    {
        return route($this->type === self::NEWS ? 'news.show' : 'blog.show', $this->slug);
    }

    public function getCategorySlugAttribute(): ?string
    {
        return $this->category ? Str::slug($this->category) : null;
    }

    /** Featured image: an uploaded file, a full URL, or null (cards then show the brand mark). */
    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return Str::startsWith($this->image, ['http://', 'https://']) ? $this->image : asset('storage/'.$this->image);
    }

    public function getHtmlAttribute(): string
    {
        return Str::markdown((string) $this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function getReadingMinutesAttribute(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 200));
    }

    /** A unique slug for this type, from the title (or a hand-typed slug). */
    public static function uniqueSlug(string $type, string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'article';
        $slug = $base;
        for ($i = 2; static::where('type', $type)->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}