<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Category extends Model
{
    /** Top-level menu groups; these slugs are the first segment of /{group}/{sub-category}. */
    public const GROUP_SLUGS = ['gold-jewellery', 'silver-jewellery', 'gold-plated-jewellery', 'gold-bars', 'silver-bars'];

    protected $fillable = [
        'parent_id', 'name', 'slug', 'description', 'image', 'is_active', 'sort_order',
        'meta_title', 'meta_description', 'canonical_url', 'noindex', 'image_alt',
    ];

    protected $casts = [
        'noindex' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** One of the five menu groups (Gold, Silver and Gold-Plated Jewellery, Gold Bars, Silver Bars). */
    public function isGroup(): bool
    {
        return $this->parent_id === null && in_array($this->slug, self::GROUP_SLUGS, true);
    }

    /** Ids whose products belong on this category's page: itself plus, for a group, its sub-categories. */
    public function productCategoryIds(): array
    {
        return $this->isGroup()
            ? $this->children()->pluck('id')->push($this->id)->all()
            : [$this->id];
    }

    /** Route parameters for the clean URL: ['parent' => 'gold-jewellery'] or [..., 'child' => 'rings']. */
    public function pathParams(): ?array
    {
        if ($this->isGroup()) {
            return ['parent' => $this->slug];
        }

        if ($this->parent_id && $this->parent?->isGroup()) {
            return ['parent' => $this->parent->slug, 'child' => $this->slug];
        }

        return null;
    }

    /** Public page, e.g. /gold-jewellery/rings. */
    public function getUrlAttribute(): string
    {
        $params = $this->pathParams();

        return $params ? route('shop.category', $params) : route('home');
    }

    /** "Gold Jewellery › Rings" — sub-category names repeat across groups. */
    public function getFullNameAttribute(): string
    {
        return $this->parent_id && $this->parent ? $this->parent->name.' › '.$this->name : $this->name;
    }

    /** The four menu groups, in menu order. */
    public function scopeGroups(Builder $query): Builder
    {
        return $query->whereNull('parent_id')
            ->whereIn('slug', self::GROUP_SLUGS)
            ->orderByRaw('case slug '.collect(self::GROUP_SLUGS)->map(fn ($s, $i) => "when '{$s}' then {$i}")->implode(' ').' end');
    }

    /**
     * The category menu: the four groups with their active sub-categories (and piece counts),
     * loaded once per request for the header, footer and shop sidebar.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function menuTree()
    {
        $attributes = request()->attributes;

        if (! $attributes->has('menuTree')) {
            $groups = static::active()->groups()
                ->with(['children' => fn ($q) => $q->active()->ordered()
                    ->withCount(['products as count' => fn ($p) => $p->where('is_active', true)])])
                ->get()
                ->each(fn (self $group) => $group->children->each->setRelation('parent', $group));

            $attributes->set('menuTree', static::fillGroupCounts($groups));
        }

        return $attributes->get('menuTree');
    }

    /**
     * Piece count for each group: its own products plus those of its sub-categories.
     *
     * @param  \Illuminate\Support\Collection<int, self>  $groups
     */
    public static function fillGroupCounts($groups)
    {
        if ($groups->isEmpty()) {
            return $groups;
        }

        $totals = DB::table('products')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->where('products.is_active', true)
            ->selectRaw('coalesce(categories.parent_id, categories.id) as group_id, count(*) as total')
            ->groupBy(DB::raw('coalesce(categories.parent_id, categories.id)'))
            ->pluck('total', 'group_id');

        foreach ($groups as $group) {
            $group->count = (int) ($totals[$group->id] ?? 0);
        }

        return $groups;
    }

    public function activeProducts(): HasMany
    {
        return $this->products()->where('is_active', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /** Small version for menus (Unsplash URLs are resized server-side by their CDN). */
    public function getThumbUrlAttribute(): string
    {
        return preg_replace('/([?&])w=\d+/', '${1}w=96', $this->image_url);
    }

    public function getImageUrlAttribute(): string
    {
        if (! $this->image) {
            return 'https://placehold.co/700x900?text='.urlencode($this->name);
        }

        return Str::startsWith($this->image, ['http://', 'https://'])
            ? $this->image
            : asset('storage/'.$this->image);
    }
}
