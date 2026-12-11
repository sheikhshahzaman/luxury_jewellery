<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Session based shopping cart.
 *
 * Session shape:
 *   cart => [line_key => ['product_id' => int, 'qty' => int, 'options' => array]]
 *   coupon_code => string|null
 *
 * The same product with different options (e.g. two ring sizes) is two lines.
 * Stock is tracked per product, so all lines of one product share its stock.
 */
class CartService
{
    protected const CART_KEY = 'cart';

    protected const COUPON_KEY = 'coupon_code';

    /**
     * Memo of hydrated items, valid only for the exact session contents it
     * was built from (the service can outlive a request, e.g. in tests/Octane).
     */
    protected ?Collection $itemsCache = null;

    protected ?string $itemsCacheFor = null;

    /** Memo of the offers/packaging worked out for the cart it was built from. */
    protected ?array $pricingCache = null;

    protected ?string $pricingCacheFor = null;

    /**
     * Raw cart lines. Upgrades the legacy [product_id => qty] shape on the fly.
     *
     * @return array<string, array{product_id: int, qty: int, options: array}>
     */
    public function raw(): array
    {
        $lines = [];

        foreach (session(self::CART_KEY, []) as $key => $line) {
            if (! is_array($line)) {
                $line = ['product_id' => (int) $key, 'qty' => (int) $line, 'options' => []];
                $key = self::lineKey((int) $key, []);
            }

            $lines[(string) $key] = [
                'product_id' => (int) ($line['product_id'] ?? 0),
                'qty' => (int) ($line['qty'] ?? 0),
                'options' => (array) ($line['options'] ?? []),
            ];
        }

        return $lines;
    }

    public static function lineKey(int $productId, array $options): string
    {
        if ($options === []) {
            return 'p'.$productId;
        }

        ksort($options);

        return 'p'.$productId.'-'.substr(sha1(json_encode($options)), 0, 10);
    }

    /**
     * Hydrated cart rows. Silently drops products that were deleted or
     * deactivated, and clamps quantities to the product's stock.
     *
     * @return Collection<int, array{key: string, product: Product, qty: int, options: array, option_lines: array, unit_price: float, line_total: float}>
     */
    public function items(): Collection
    {
        $fingerprint = serialize(session(self::CART_KEY, []));
        if ($this->itemsCache !== null && $this->itemsCacheFor === $fingerprint) {
            return $this->itemsCache;
        }

        $raw = $this->raw();
        if (empty($raw)) {
            return collect();
        }

        $products = Product::with('category.parent')
            ->where('is_active', true)
            ->whereIn('id', array_unique(array_column($raw, 'product_id')))
            ->get()
            ->keyBy('id');

        $items = collect();
        $stockLeft = [];
        $clean = [];

        foreach ($raw as $key => $line) {
            $product = $products->get($line['product_id']);
            if (! $product) {
                continue;
            }

            $left = $stockLeft[$product->id] ??= (int) $product->stock;
            $qty = min(max(1, $line['qty']), $left);
            if ($qty <= 0) {
                continue;
            }
            $stockLeft[$product->id] -= $qty;

            $unit = $product->unitPriceFor($line['options']);
            $items->push([
                'key' => $key,
                'product' => $product,
                'qty' => $qty,
                'options' => $line['options'],
                'option_lines' => Product::describeOptions($line['options']),
                'unit_price' => $unit,
                'line_total' => round($unit * $qty, 2),
            ]);
            $clean[$key] = ['product_id' => $product->id, 'qty' => $qty, 'options' => $line['options']];
        }

        if ($clean !== session(self::CART_KEY, [])) {
            session([self::CART_KEY => $clean]);
        }

        $this->itemsCacheFor = serialize($clean);

        return $this->itemsCache = $items;
    }

    /** Units of a product already in the cart, across all its option lines. */
    public function quantityOf(int $productId, ?string $exceptKey = null): int
    {
        return collect($this->raw())
            ->filter(fn ($line, $key) => $line['product_id'] === $productId && $key !== $exceptKey)
            ->sum('qty');
    }

    /** Adds up to $qty units; returns how many were actually added. */
    public function add(Product $product, int $qty = 1, array $options = []): int
    {
        $raw = $this->raw();
        $key = self::lineKey($product->id, $options);

        $room = max(0, (int) $product->stock - $this->quantityOf($product->id));
        $added = min(max(1, $qty), $room);
        if ($added <= 0) {
            return 0;
        }

        $raw[$key] = [
            'product_id' => $product->id,
            'qty' => ($raw[$key]['qty'] ?? 0) + $added,
            'options' => $options,
        ];
        $this->write($raw);

        return $added;
    }

    /**
     * Set a line's quantity (0 removes it). Returns the quantity kept,
     * which may be lower than requested when stock is short, or null
     * when the line doesn't exist.
     */
    public function update(string $key, int $qty): ?int
    {
        $raw = $this->raw();
        if (! isset($raw[$key])) {
            return null;
        }

        if ($qty <= 0) {
            unset($raw[$key]);
            $this->write($raw);

            return 0;
        }

        $product = Product::find($raw[$key]['product_id']);
        $room = $product ? max(0, (int) $product->stock - $this->quantityOf($product->id, $key)) : 0;
        $kept = min($qty, $room);

        if ($kept <= 0) {
            unset($raw[$key]);
        } else {
            $raw[$key]['qty'] = $kept;
        }
        $this->write($raw);

        return $kept;
    }

    public function remove(string $key): void
    {
        $raw = $this->raw();
        unset($raw[$key]);
        $this->write($raw);
    }

    /** The raw line for a key, or null. */
    public function line(string $key): ?array
    {
        return $this->raw()[$key] ?? null;
    }

    public function clear(): void
    {
        session()->forget([self::CART_KEY, self::COUPON_KEY]);
        $this->itemsCache = null;
    }

    public function count(): int
    {
        return (int) array_sum(array_column($this->raw(), 'qty'));
    }

    public function subtotal(): float
    {
        return round($this->items()->sum('line_total'), 2);
    }

    protected function write(array $raw): void
    {
        session([self::CART_KEY => $raw]);
        $this->itemsCache = null;
    }

    // ------------------------------------------------------------------
    // Coupon
    // ------------------------------------------------------------------

    public function applyCoupon(string $code): void
    {
        session([self::COUPON_KEY => strtoupper(trim($code))]);
    }

    public function removeCoupon(): void
    {
        session()->forget(self::COUPON_KEY);
    }

    /** The applied coupon, revalidated against the current subtotal. */
    public function coupon(): ?Coupon
    {
        $code = session(self::COUPON_KEY);
        if (! $code) {
            return null;
        }

        $coupon = Coupon::where('code', $code)->first();
        if (! $coupon || $coupon->validationError($this->subtotal(), $this->items(), auth()->user()) !== null) {
            $this->removeCoupon();

            return null;
        }

        return $coupon;
    }

    // ------------------------------------------------------------------
    // Totals
    // ------------------------------------------------------------------

    /**
     * Every automatic offer, the coupon and the bar packaging for the current cart, worked out once
     * (see Offers for the rules). Memoised for the exact cart, coupon and offer settings.
     */
    public function pricing(): array
    {
        $items = $this->items();
        $coupon = $this->coupon();
        $fingerprint = md5(serialize([
            $items->map(fn ($i) => [$i['key'], $i['qty'], $i['line_total']])->all(),
            $coupon?->id, $coupon?->type, $coupon?->value, $coupon?->min_order, $coupon?->min_qty, $coupon?->min_item_tola, $coupon?->max_discount, $coupon?->product_ids, $coupon?->category_ids, Offers::settings(),
        ]));

        if ($this->pricingCache !== null && $this->pricingCacheFor === $fingerprint) {
            return $this->pricingCache;
        }

        $this->pricingCacheFor = $fingerprint;

        return $this->pricingCache = app(Offers::class)->evaluate($items, $coupon);
    }

    /**
     * The public coupon offers that are relevant to what is in the cart right now, for the cart page. An offer is only listed
     * when at least one item in the cart is covered by it. Each entry says whether the cart qualifies, what is still missing
     * if not, what it would save, and which qualifying offer saves the most (only one discount is ever applied).
     *
     * @return array<int, array{coupon: Coupon, sentence: string, qualifies: bool, applied: bool, benefit: float, shortfall: ?string, best: bool}>
     */
    public function couponOffers(): array
    {
        $items = $this->items();
        if ($items->isEmpty()) {
            return [];
        }

        $subtotal = $this->subtotal();
        $applied = session(self::COUPON_KEY);
        $rows = [];

        foreach (Coupon::publiclyListable()->orderBy('id')->get() as $coupon) {
            $eligible = $coupon->eligibleLines($items);
            if ($eligible->isEmpty()) {
                continue; // nothing in the cart is covered by this offer
            }

            $error = $coupon->validationError($subtotal, $items, auth()->user());
            $counted = $coupon->eligibleSubtotal($subtotal, $items);
            $shortfall = null;
            if ($coupon->min_order !== null && $counted < (float) $coupon->min_order) {
                $shortfall = 'Add '.price_format((float) $coupon->min_order - $counted).' more of '.$coupon->scopeLabel().' to unlock this offer.';
            } elseif ($coupon->min_qty !== null && (int) $eligible->sum('qty') < $coupon->min_qty) {
                $need = $coupon->min_qty - (int) $eligible->sum('qty');
                $shortfall = 'Add '.$need.' more eligible '.$coupon->scopeLabel().' to unlock this offer.';
            }
            if ($error !== null && $shortfall === null) {
                continue; // not usable for another reason (expired, used up, per-customer limit): do not advertise it
            }

            $benefit = 0.0;
            if ($error === null) {
                $benefit = $coupon->isPackagingCoupon()
                    ? (float) app(Offers::class)->packaging($items, $coupon)['coupon_discount']
                    : $coupon->discountFor($counted);
            }

            $rows[] = [
                'coupon' => $coupon,
                'sentence' => $coupon->promoSentence(),
                'qualifies' => $error === null && $benefit > 0,
                'applied' => $applied === $coupon->code && $this->coupon()?->id === $coupon->id,
                'benefit' => round($benefit, 2),
                'shortfall' => $shortfall,
                'best' => false,
            ];
        }

        $qualifying = array_keys(array_filter($rows, fn ($r) => $r['qualifies']));
        if (count($qualifying) > 1) {
            $top = max(array_map(fn ($i) => $rows[$i]['benefit'], $qualifying));
            foreach ($qualifying as $i) {
                $rows[$i]['best'] = $rows[$i]['benefit'] === $top;
            }
        }

        return $rows;
    }

    /** Coupon discount actually taken off (0 when a larger shopping discount is used instead). */
    public function discount(): float
    {
        return $this->pricing()['coupon_discount'];
    }

    /** Automatic offers taken off: the 5 tola offer and the shopping discount. */
    public function offerDiscount(): float
    {
        return $this->pricing()['offer_discount'];
    }

    /** Bar packaging charge after any packaging offer. */
    public function packagingFee(): float
    {
        return $this->pricing()['packaging']['net'];
    }

    public function shippingFee(): float
    {
        $subtotal = $this->subtotal();
        if ($subtotal <= 0) {
            return 0.0;
        }

        $freeMin = (float) setting('free_shipping_min', 150);
        if ($freeMin > 0 && $subtotal >= $freeMin) {
            return 0.0;
        }

        return round((float) setting('shipping_fee', 15), 2);
    }

    public function tax(): float
    {
        $rate = (float) setting('tax_rate', 0);
        if ($rate <= 0) {
            return 0.0;
        }

        $taxable = $this->subtotal() - $this->discount() - $this->offerDiscount() + $this->packagingFee();

        return round($taxable * $rate / 100, 2);
    }

    public function total(): float
    {
        return round(
            $this->subtotal() - $this->discount() - $this->offerDiscount() + $this->packagingFee() + $this->shippingFee() + $this->tax(),
            2
        );
    }
    /** Extra fee charged for cash on delivery (0 when COD is off). */
    public static function codFee(): float
    {
        return round(max(0, (float) setting('cod_fee', 0)), 2);
    }

    public static function codEnabled(): bool
    {
        return (string) setting('cod_enabled', '1') === '1';
    }

    /** Everything the cart/checkout pages need in one call. */
    public function summary(): array
    {
        $items = $this->items();
        $pricing = $this->pricing();

        return [
            'items' => $items,
            'subtotal' => $this->subtotal(),
            // The coupon the customer entered, and whether it is the discount in use
            // (a larger shopping discount replaces it: they are not combined).
            'coupon' => $pricing['coupon'],
            'coupon_applied' => $pricing['coupon_applied'],
            'discount' => $this->discount(),
            'offers' => $pricing['offers'],
            'offer_discount' => $pricing['offer_discount'],
            'shopping_skipped' => $pricing['shopping_skipped'],
            'coupon_offers' => $this->couponOffers(),
            'packaging' => $pricing['packaging'],
            'packaging_fee' => $pricing['packaging']['fee'],
            'packaging_discount' => $pricing['packaging']['discount'],
            'shipping' => $this->shippingFee(),
            'tax' => $this->tax(),
            'total' => $this->total(),
        ];
    }
}