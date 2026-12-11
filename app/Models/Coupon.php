<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'type', 'value', 'min_order', 'max_discount', 'max_uses', 'per_user_limit', 'used_count',
        'starts_at', 'expires_at', 'is_active', 'is_public', 'product_ids', 'category_ids',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'product_ids' => 'array',
        'category_ids' => 'array',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'is_public' => 'boolean',
    ];

    /** Coupons that are live right now and safe to advertise publicly. */
    public function scopePubliclyListable(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_active', true)
            ->where('is_public', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->where(fn ($q) => $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses'));
    }

    /** True when the coupon is limited to certain products or categories. */
    public function isRestricted(): bool
    {
        return ! empty($this->product_ids) || ! empty($this->category_ids);
    }

    /** Does this product qualify? (Always yes for an unrestricted coupon.) A category match includes its sub-categories. */
    public function appliesTo(Product $product): bool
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

    /**
     * The part of the cart this coupon can discount: the whole subtotal, or only the qualifying lines.
     *
     * @param  Collection<int, array{product: Product, line_total: float}>|null  $items
     */
    public function eligibleSubtotal(float $subtotal, ?Collection $items = null): float
    {
        if (! $this->isRestricted() || $items === null) {
            return $subtotal;
        }

        return round((float) $items->filter(fn ($line) => $this->appliesTo($line['product']))->sum('line_total'), 2);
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
     * @param  Collection<int, array{product: Product, line_total: float}>|null  $items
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
        if ($this->min_order !== null && $subtotal < (float) $this->min_order) {
            return 'This coupon requires a minimum order of '.price_format($this->min_order).'.';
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
        if ($this->isRestricted() && $items !== null && $this->eligibleSubtotal($subtotal, $items) <= 0) {
            return 'This coupon does not apply to the items in your cart.';
        }

        return null;
    }

    /** Discount on the amount it applies to, capped by "maximum discount" when one is set. */
    public function discountFor(float $subtotal): float
    {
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
        $text = $this->type === 'percent'
            ? rtrim(rtrim((string) $this->value, '0'), '.').'% off'
            : price_format($this->value).' off';

        return $this->max_discount !== null && (float) $this->max_discount > 0 && $this->type === 'percent'
            ? $text.' (up to '.price_format($this->max_discount).')'
            : $text;
    }
}