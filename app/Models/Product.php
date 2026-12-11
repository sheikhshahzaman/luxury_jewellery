<?php

namespace App\Models;

use App\Services\ProductPricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Product extends Model
{
    /**
     * SQL for the effective (sale-aware) price.
     * CAST keeps the comparison numeric — SQLite's COALESCE otherwise strips
     * column affinity, which makes string-bound range values compare wrong.
     */
    public const EFFECTIVE_PRICE_SQL = 'CAST(COALESCE(sale_price, price) AS DECIMAL(10,2))';

    /** Longest engraving text a shopper may request. */
    public const ENGRAVING_MAX = 24;

    protected $fillable = [
        'category_id', 'name', 'slug', 'sku', 'metal', 'purity', 'weight', 'weight_unit', 'description', 'details',
        'pricing_method', 'making_percent', 'wastage_percent', 'premium_percent',
        'price', 'sale_price', 'stock', 'image', 'tag',
        'is_featured', 'is_active', 'rating_avg', 'reviews_count',
        'metal_options', 'size_options', 'size_label', 'engraving_enabled', 'engraving_fee',
        'meta_title', 'meta_description', 'canonical_url', 'noindex', 'image_alt',
        'uses_common_premium', 'premium_override', 'packaging_fee', 'brand',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'noindex' => 'boolean',
        'uses_common_premium' => 'boolean',
        'premium_override' => 'float',
        'packaging_fee' => 'float',
        'rating_avg' => 'decimal:2',
        'engraving_fee' => 'decimal:2',
        'weight' => 'decimal:3',
        'making_percent' => 'decimal:2',
        'wastage_percent' => 'decimal:2',
        'premium_percent' => 'decimal:2',
        'metal_options' => 'array',
        'size_options' => 'array',
        'engraving_enabled' => 'boolean',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public const WEIGHT_UNITS = ['gram' => 'Gram', 'tola' => 'Tola', 'kg' => 'KG', 'oz' => 'Troy oz'];

    public const PRICING_METHODS = ['fixed' => 'Fixed price', 'live' => 'Live rate'];

    protected static function booted(): void
    {
        // A live-rate product always carries its current calculated price (and no sale price,
        // which would no longer match it). If the price can't be worked out, the last one stays.
        static::saving(function (Product $product) {
            if (! $product->usesLivePricing()) {
                return;
            }

            $price = app(ProductPricing::class)->priceFor($product);
            if ($price !== null) {
                $product->price = $price;
                $product->sale_price = null;
            } elseif ($product->price === null) {
                $product->price = 0;
            }
        });
    }

    /**
     * The premium % used when pricing this product on the live rate. The ARY gold bars follow the one common premium
     * (Admin → Settings → ARY gold bars) unless the product has its own override; every other product uses its own premium.
     */
    public function getPremiumRateAttribute(): float
    {
        if ($this->uses_common_premium) {
            return $this->premium_override !== null ? (float) $this->premium_override : (float) setting($this->commonPremiumSetting(), 0);
        }

        return (float) $this->premium_percent;
    }

    /** The brands of silver bar we sell (Admin → Settings → Silver bar brands holds one premium % per brand). */
    public const SILVER_BAR_BRANDS = ['PSL', 'RGL', 'KBE'];

    /** The setting that holds this product's common premium: the brand's own for a branded silver bar, else the ARY gold bar one. */
    public function commonPremiumSetting(): string
    {
        return in_array(strtoupper((string) $this->brand), self::SILVER_BAR_BRANDS, true)
            ? 'silver_bar_premium_'.strtolower($this->brand)
            : 'ary_bar_premium_percent';
    }

    /** The packaging charge per piece for a gold or silver bar (its own, else the store default); null for other products. */
    public function packagingCharge(): ?float
    {
        if ($this->barMetal() === null) {
            return null;
        }

        return $this->packaging_fee !== null ? (float) $this->packaging_fee : max(0.0, (float) setting('bar_packaging_fee', 3500));
    }

    /** True when the premium comes from the common ARY setting rather than from the product itself. */
    public function usesCommonPremiumNow(): bool
    {
        return (bool) $this->uses_common_premium && $this->premium_override === null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Slug of the menu group this product sits in (gold-jewellery, silver-bars …), or null. */
    public function menuGroupSlug(): ?string
    {
        $category = $this->category;

        return ($category?->isGroup() ? $category : $category?->parent)?->slug;
    }

    /** 'gold' or 'silver' for bars (products under Gold Bars / Silver Bars), else null. */
    public function barMetal(): ?string
    {
        return match ($this->menuGroupSlug()) {
            'gold-bars' => 'gold',
            'silver-bars' => 'silver',
            default => null,
        };
    }

    /** The metal whose rate belongs on this product's page: its own metal, else its menu group's. */
    public function rateMetal(): ?string
    {
        if (in_array($this->metal, ['Gold', 'Silver'], true)) {
            return $this->metal;
        }

        return match ($this->menuGroupSlug()) {
            'gold-jewellery', 'gold-bars' => 'Gold',
            'silver-jewellery', 'silver-bars' => 'Silver',
            default => null,
        };
    }

    public function isGoldJewellery(): bool
    {
        return $this->menuGroupSlug() === 'gold-jewellery';
    }

    /** True when the price follows the live gold/silver rate instead of the typed price. */
    public function usesLivePricing(): bool
    {
        return $this->pricing_method === 'live';
    }

    /** Weight in grams, whatever unit it was entered in. */
    public function getWeightGramsAttribute(): ?float
    {
        return $this->weight === null
            ? null
            : ProductPricing::weightInGrams((float) $this->weight, $this->weight_unit ?: 'gram');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('is_approved', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%");
        });
    }

    public function getCurrentPriceAttribute(): float
    {
        return (float) ($this->sale_price ?? $this->price);
    }

    public function getHasDiscountAttribute(): bool
    {
        return $this->sale_price !== null && (float) $this->sale_price < (float) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->has_discount) {
            return 0;
        }

        return (int) round((1 - ((float) $this->sale_price / (float) $this->price)) * 100);
    }

    public function getImageUrlAttribute(): string
    {
        return self::resolveImage($this->image, $this->name);
    }

    /** "4.2 g" / "1 tola" / "1 kg" — in the unit it was entered in, trailing zeros trimmed; null when no weight is set. */
    public function getWeightLabelAttribute(): ?string
    {
        if ($this->weight === null) {
            return null;
        }

        $number = rtrim(rtrim(number_format((float) $this->weight, 3, '.', ''), '0'), '.');
        $unit = match ($this->weight_unit ?: 'gram') {
            'tola' => 'tola',
            'kg' => 'kg',
            'oz' => 'troy oz',
            default => 'g',
        };

        return "{$number} {$unit}";
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0;
    }

    /**
     * All gallery URLs: main image first, then extra images.
     */
    public function getGalleryAttribute(): array
    {
        $urls = [$this->image_url];
        foreach ($this->images as $img) {
            $urls[] = self::resolveImage($img->path, $this->name);
        }

        return array_values(array_unique($urls));
    }

    // ------------------------------------------------------------------
    // Jewellery options (metal, size, engraving)
    // ------------------------------------------------------------------

    /** @return array<int, array{name: string, price: float}> */
    public function metals(): array
    {
        return collect($this->metal_options ?? [])
            ->map(fn ($m) => ['name' => trim((string) ($m['name'] ?? '')), 'price' => round((float) ($m['price'] ?? 0), 2)])
            ->filter(fn ($m) => $m['name'] !== '')
            ->values()
            ->all();
    }

    /** @return array<int, string> */
    public function sizes(): array
    {
        return collect($this->size_options ?? [])
            ->map(fn ($s) => trim((string) $s))
            ->filter(fn ($s) => $s !== '')
            ->values()
            ->all();
    }

    public function getSizeTitleAttribute(): string
    {
        return $this->size_label ?: 'Size';
    }

    /** True when the shopper must pick a metal or size before adding to cart. */
    public function requiresChoice(): bool
    {
        return $this->metals() !== [] || $this->sizes() !== [];
    }

    public function hasOptions(): bool
    {
        return $this->requiresChoice() || $this->engraving_enabled;
    }

    /**
     * Validate a shopper's choices against this product.
     *
     * @return array{metal?: string, size?: string, size_label?: string, engraving?: string}
     *
     * @throws ValidationException
     */
    public function resolveOptions(array $input): array
    {
        $options = [];
        $errors = [];

        if ($metals = $this->metals()) {
            $metal = trim((string) ($input['metal'] ?? ''));
            if (! in_array($metal, array_column($metals, 'name'), true)) {
                $errors['metal'] = 'Please choose a metal.';
            } else {
                $options['metal'] = $metal;
            }
        }

        if ($sizes = $this->sizes()) {
            $size = trim((string) ($input['size'] ?? ''));
            if (! in_array($size, $sizes, true)) {
                $errors['size'] = 'Please choose a '.Str::lower($this->size_title).'.';
            } else {
                $options['size'] = $size;
                $options['size_label'] = $this->size_title;
            }
        }

        $engraving = trim((string) ($input['engraving'] ?? ''));
        if ($engraving !== '') {
            if (! $this->engraving_enabled) {
                $errors['engraving'] = 'This piece cannot be engraved.';
            } elseif (mb_strlen($engraving) > self::ENGRAVING_MAX) {
                $errors['engraving'] = 'Engraving can be at most '.self::ENGRAVING_MAX.' characters.';
            } else {
                $options['engraving'] = $engraving;
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $options;
    }

    /** Price of one piece with the chosen options applied. */
    public function unitPriceFor(array $options): float
    {
        $price = $this->current_price;

        if (isset($options['metal'])) {
            foreach ($this->metals() as $metal) {
                if ($metal['name'] === $options['metal']) {
                    $price += $metal['price'];
                }
            }
        }

        if (isset($options['engraving']) && $this->engraving_enabled) {
            $price += (float) $this->engraving_fee;
        }

        return round(max(0, $price), 2);
    }

    /**
     * Human-readable lines for stored options, e.g. ["Rose gold", "Ring size 7", "Engraved “A & J”"].
     *
     * @return array<int, string>
     */
    public static function describeOptions(?array $options): array
    {
        $options ??= [];
        $lines = [];

        if (! empty($options['metal'])) {
            $lines[] = $options['metal'];
        }
        if (! empty($options['size'])) {
            $lines[] = ($options['size_label'] ?? 'Size').' '.$options['size'];
        }
        if (! empty($options['engraving'])) {
            $lines[] = 'Engraved “'.$options['engraving'].'”';
        }

        return $lines;
    }

    public function refreshRating(): void
    {
        $approved = $this->approvedReviews();
        $this->forceFill([
            'rating_avg' => round((float) $approved->avg('rating'), 2),
            'reviews_count' => $approved->count(),
        ])->save();
    }

    public static function resolveImage(?string $path, string $label = 'Lax Jewellers'): string
    {
        if (! $path) {
            return 'https://placehold.co/800x800?text='.urlencode($label);
        }

        // Images shipped with the site live under public/media; uploads from the admin are in storage.
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return Str::startsWith($path, 'media/') ? asset($path) : asset('storage/'.$path);
    }
}
