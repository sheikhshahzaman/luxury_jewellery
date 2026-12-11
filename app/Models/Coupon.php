<?php

namespace App\Models;

use App\Services\ProductPricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A coupon code. It can be limited to categories or products, to items of a minimum weight (min_item_tola), to carts
 * with a minimum number of eligible items (min_qty), and have a minimum spend that counts ELIGIBLE items only.
 * Types: percent and fixed take money off the eligible items; packaging_percent takes a percentage off the packaging
 * charge of the eligible bars (never off the bar price).
 */
class Coupon extends Model
{
    protected $fillable = [
        'code', 'type', 'value', 'min_order', 'max_discount', 'max_uses', 'per_user_limit', 'used_count',
        'starts_at', 'expires_at', 'is_active', 'is_public', 'product_ids', 'category_ids', 'min_qty', 'min_item_tola',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'min_item_tola' => 'float',
        'product_ids' => 'array',
        'category_ids' => 'array',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'is_public' => 'boolean',
    ];

    public const TYPES = ['percent' => 'Percentage off', 'fixed' => 'Fixed amount off', 'packaging_percent' => 'Percentage off the packaging charge'];

    /** Coupons that are live right now and safe to advertise publicly. */
    public function scopePubliclyListable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('is_public', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->where(fn ($q) => $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses'));
    }

    public function isPackagingCoupon(): bool
    {
        return $this->type === 'packaging_percent';
    }

    /** True when the coupon is limited to certain products or categories. */
    public function isRestricted(): bool
    {
        return ! empty($this->product_ids) || ! empty($this->category_ids);
    }

    /** Is the product in the coupon's categories / products? (Always yes for an unrestricted coupon.) A category includes its sub-categories. */
    public function inScope(Product $product): bool
    {
        if (! $this->isRestricted()) {
            return true;
        }
        if (in_array($product->id, array_map('intval', (array) $this->product_ids), true)) {
            return true;
        }
        $categories = array_map('intval', (array) $this->category_ids);
        $product->loadMissing('category');

        return $categories !== [] && $product->category && (
            in_array((int) $product->category_id, $categories, true)
            || in_array((int) $product->category?->parent_id, $categories, true)
        );
    }

    /** Does this product qualify: in scope, and heavy enough when the coupon has a minimum item weight. */
    public function appliesTo(Product $product): bool
    {
        if (! $this->inScope($product)) {
            return false;
        }
        if ($this->min_item_tola !== null) {
            $needed = (float) $this->min_item_tola * ProductPricing::gramsPerUnit('tola');
            if ($product->weight_grams === null || $product->weight_grams + 0.005 < $needed) {
                return false;
            }
        }

        return true;
    }

    /** @param  Collection<int, array{product: Product, qty: int, line_total: float}>  $items */
    public function eligibleLines(Collection $items): Collection
    {
        return $items->filter(fn ($line) => $this->appliesTo($line['product']));
    }

    /**
     * The part of the cart this coupon can discount (and that counts towards its minimum spend): the whole subtotal for an
     * unrestricted coupon, or only the qualifying lines.
     *
     * @param  Collection<int, array{product: Product, line_total: float}>|null  $items
     */
    public function eligibleSubtotal(float $subtotal, ?Collection $items = null): float
    {
        if (! $this->isRestricted() || $items === null) {
            return $subtotal;
        }

        return round((float) $this->eligibleLines($items)->sum('line_total'), 2);
    }

    /** "Silver Jewellery", "Gold Bars" … the categories (or "selected products") the coupon is limited to. */
    public function scopeLabel(): string
    {
        $names = Category::whereIn('id', array_map('intval', (array) $this->category_ids))->orderBy('name')->pluck('name')->all();
        if ($names === [] && ! empty($this->product_ids)) {
            return 'selected products';
        }

        return $names === [] ? 'all products' : implode(' & ', $names);
    }

    /** How many times this customer has already used the code (cancelled orders do not count). */
    public function usesBy(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        return Order::where('user_id', $user->id)->where('coupon_code', $this->code)->where('status', '!=', 'cancelled')->count();
    }

    /**
     * Check whether this coupon can be applied to a cart. Returns an error message, or null when valid.
     * $items and $user are optional so a bare subtotal check still works; the cart and checkout always pass them.
     *
     * @param  Collection<int, array{product: Product, qty: int, line_total: float}>|null  $items
     */
    public function validationError(float $subtotal, ?Collection $items = null, ?User $user = null): ?string
    {
        if (! $this->is_active) {
            return 'This coupon is no longer active.';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'This coupon is not active yet.';
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'This coupon has expired.';
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return 'This coupon has reached its usage limit.';
        }

        $eligible = $items !== null ? $this->eligibleLines($items) : null;

        // Only the items the coupon covers may count towards it.
        if ($this->isRestricted() && $eligible !== null && $eligible->isEmpty()) {
            return $this->min_item_tola !== null
                ? 'This coupon applies only to '.$this->scopeLabel().' of '.self::trimNumber($this->min_item_tola).' tola or more.'
                : 'This coupon does not apply to the items in your cart.';
        }

        $counted = $this->eligibleSubtotal($subtotal, $items);
        if ($this->min_order !== null && $counted < (float) $this->min_order) {
            return $this->isRestricted()
                ? 'This coupon needs at least '.price_format($this->min_order).' of '.$this->scopeLabel().' in your cart (you have '.price_format($counted).').'
                : 'This coupon requires a minimum order of '.price_format($this->min_order).'.';
        }
        if ($this->min_qty !== null && $eligible !== null && (int) $eligible->sum('qty') < $this->min_qty) {
            return 'This coupon needs at least '.$this->min_qty.' eligible '.$this->scopeLabel().' in your cart (you have '.(int) $eligible->sum('qty').').';
        }
        if ($this->isPackagingCoupon() && $eligible !== null && $eligible->filter(fn ($l) => ($l['product']->packagingCharge() ?? 0) > 0)->isEmpty()) {
            return 'None of the eligible items in your cart carries a packaging charge, so this coupon has nothing to discount.';
        }
        if ($this->per_user_limit !== null) {
            if (! $user) {
                return 'Please sign in to use this coupon.';
            }
            if ($this->usesBy($user) >= $this->per_user_limit) {
                return $this->per_user_limit === 1
                    ? 'You have already used this coupon.'
                    : 'You have used this coupon the maximum '.$this->per_user_limit.' times.';
            }
        }

        return null;
    }

    /** Discount on the amount it applies to, capped by "maximum discount" when one is set. Packaging coupons discount the packaging instead (see Offers). */
    public function discountFor(float $subtotal): float
    {
        if ($this->isPackagingCoupon()) {
            return 0.0;
        }

        $discount = $this->type === 'percent'
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->max_discount !== null && (float) $this->max_discount > 0) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(min($discount, $subtotal), 2);
    }

    public function getSummaryAttribute(): string
    {
        if ($this->isPackagingCoupon()) {
            return self::trimNumber((float) $this->value).'% off packaging';
        }

        $text = $this->type === 'percent'
            ? self::trimNumber((float) $this->value).'% off'
            : price_format($this->value).' off';

        return $this->max_discount !== null && (float) $this->max_discount > 0 && $this->type === 'percent'
            ? $text.' (up to '.price_format($this->max_discount).')'
            : $text;
    }

    /** "Rs. 5,000 OFF", "6% OFF", "40% OFF Packaging". */
    public function badge(): string
    {
        return match ($this->type) {
            'fixed' => price_format($this->value).' OFF',
            'packaging_percent' => self::trimNumber((float) $this->value).'% OFF Packaging',
            default => self::trimNumber((float) $this->value).'% OFF',
        };
    }

    /**
     * The conditions of the offer, one short line each, for the Offers page.
     *
     * @return array<int, string>
     */
    public function termLines(): array
    {
        $scope = $this->scopeLabel();
        $lines = [];

        if ($this->min_item_tola !== null) {
            $lines[] = 'On qualifying '.self::trimNumber($this->min_item_tola).' Tola '.$scope;
        }
        if ($this->min_qty !== null) {
            $lines[] = 'When you buy '.$this->min_qty.' or more '.$scope;
        }
        if ($this->min_order !== null) {
            $lines[] = 'Minimum purchase: '.price_format($this->min_order).($this->isRestricted() ? ' of '.$scope : '');
        } elseif ($this->min_item_tola === null && $this->min_qty === null) {
            $lines[] = 'On any order';
        }
        if ($this->isPackagingCoupon()) {
            $lines[] = 'Applies to the packaging charge of '.$scope.' only, never to the gold price';
        } elseif ($this->isRestricted()) {
            $lines[] = 'Applies to '.$scope.' only';
        }
        if ($this->expires_at) {
            $lines[] = 'Ends '.$this->expires_at->format('M j, Y');
        }

        return $lines;
    }

    /** The promotional sentence shown in the cart: "Get Rs. 5,000 OFF on Silver Jewellery orders above Rs. 65,000. Use code SILVER5000." */
    public function promoSentence(): string
    {
        $scope = $this->scopeLabel();
        $off = match ($this->type) {
            'fixed' => price_format($this->value).' OFF',
            'packaging_percent' => self::trimNumber((float) $this->value).'% OFF',
            default => self::trimNumber((float) $this->value).'% OFF',
        };

        if ($this->isPackagingCoupon()) {
            $what = Str::singular($scope).' packaging';
            $when = $this->min_qty ? ' when you buy '.$this->min_qty.' or more eligible '.$scope : '';

            return "Get {$off} {$what}{$when}. Use code {$this->code}.";
        }
        if ($this->min_item_tola !== null) {
            return "Get {$off} on qualifying ".self::trimNumber($this->min_item_tola)." Tola {$scope}. Use code {$this->code}.";
        }
        if ($this->min_order !== null) {
            return "Get {$off} on {$scope} orders above ".price_format($this->min_order).". Use code {$this->code}.";
        }

        return "Get {$off} on {$scope}. Use code {$this->code}.";
    }

    public static function trimNumber(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }
}
