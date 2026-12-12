<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * One article. News ("/news") and the Gold Information blog ("/blogs") are the same thing with a different
 * `type`, managed together in Admin → News & Blog. The body is Markdown (## = H2, ### = H3); raw HTML is stripped.
 */
class Post extends Model
{
    public const NEWS = 'news';

    public const BLOG = 'blog';

    protected static function booted(): void
    {
        // A translation never outlives its article.
        static::deleting(fn (self $post) => $post->translations()->delete());
    }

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

    /** Set on a localized copy (see localizedTo): the URL and the English category the copy belongs to. */
    public ?string $localeUrl = null;

    public ?string $englishCategory = null;

    public function translations(): HasMany
    {
        return $this->hasMany(PostTranslation::class);
    }

    /** The Roman Urdu row, whether or not it is published. */
    public function translation(string $locale = PostTranslation::UR): ?PostTranslation
    {
        return $this->translations->firstWhere('locale', $locale);
    }

    /**
     * A copy of this blog article with its text in another language, or null when there is no published translation. The copy is for
     * showing only (it is never saved): title, text, SEO fields and URL come from the translation, the rest from the article.
     */
    public function localizedTo(string $locale): ?static
    {
        if ($this->type !== self::BLOG) {
            return null;
        }
        $t = $this->translation($locale);
        if (! $t || ! $t->is_published) {
            return null;
        }

        $copy = clone $this;
        $copy->setRawAttributes(array_merge($this->getAttributes(), array_filter([
            'title' => $t->title, 'excerpt' => $t->excerpt, 'body' => $t->body, 'category' => $t->category,
            'meta_title' => $t->meta_title, 'meta_description' => $t->meta_description, 'image_alt' => $t->image_alt,
        ], fn ($v) => $v !== null && $v !== '')));
        $copy->englishCategory = $this->category;
        $copy->localeUrl = route('blog.show.ur', $this->slug);

        return $copy;
    }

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
        if ($this->localeUrl) {
            return $this->localeUrl;
        }

        return route($this->type === self::NEWS ? 'news.show' : 'blog.show', $this->slug);
    }

    public function getCategorySlugAttribute(): ?string
    {
        $category = $this->englishCategory ?? $this->category; // the filter always uses the English category

        return $category ? Str::slug($category) : null;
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