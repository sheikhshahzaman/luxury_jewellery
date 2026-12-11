<?php

namespace App\Services;

use App\Models\Coupon;
use Illuminate\Support\Collection;

/**
 * The store's automatic offers and the bar packaging charge. Every number is a setting
 * (Admin → Settings → Offers & packaging); the defaults below are used until it is saved.
 *
 *  Packaging     Gold and silver bars carry a packaging charge (Rs. 3,500 per bar), shown as its
 *                own line and never added to the bar's price.
 *  Packaging     Buying 5 or more gold bars takes 30% off the *packaging* of those gold bars. The
 *  offer         bar price itself is never discounted.
 *  5 Tola offer  Gold jewellery weighing at least 5 tola gets 4% off that piece. Silver jewellery
 *                and bars never get it.
 *  Shopping      Rs. 5,000 off shopping of Rs. 65,000 or more, or 6% off shopping of Rs. 100,000 or
 *  discount      more: the better of the two, never both. The amount is tested on the merchandise
 *                total before discounts; the % is taken from the eligible amount (merchandise minus
 *                the 4% offer; packaging, shipping and tax are never part of it).
 *  Coupon codes  One order-level discount only: the shopping discount or the coupon, whichever is
 *                larger. They are not combined.
 *
 * Money is rounded to 2 decimals at every step.
 */
class Offers
{
    public const DEFAULTS = [
        // Every promotion is now a coupon code (Admin → Coupons). The automatic offers below stay available but start switched off (0).
        'offer_spend_flat_min' => 65000,
        'offer_spend_flat_amount' => 0,
        'offer_spend_percent_min' => 100000,
        'offer_spend_percent' => 0,
        'offer_tola_percent' => 0,
        'offer_tola_min_weight' => 5,
        'bar_packaging_fee' => 3500,
        'bar_packaging_per_bar' => 1,
        'offer_gold_bars_qty' => 5,
        'offer_gold_bars_packaging_percent' => 0,
    ];

    public static function value(string $key): float
    {
        return (float) setting($key, self::DEFAULTS[$key]);
    }

    /** Every offer setting, for change detection. */
    public static function settings(): array
    {
        return collect(array_keys(self::DEFAULTS))->mapWithKeys(fn ($k) => [$k => self::value($k)])->all();
    }

    /**
     * Price everything extra for a cart.
     *
     * @param  Collection<int, array{key: string, product: \App\Models\Product, qty: int, line_total: float}>  $items
     */
    public function evaluate(Collection $items, ?Coupon $enteredCoupon = null): array
    {
        $subtotal = round($items->sum('line_total'), 2);

        // 1. Product offer: 4% off gold jewellery of 5 tola or more.
        $lineOffers = [];
        $tolaPercent = self::value('offer_tola_percent');
        $minGrams = self::value('offer_tola_min_weight') * ProductPricing::gramsPerUnit('tola');
        if ($tolaPercent > 0) {
            $names = [];
            $amount = 0.0;
            foreach ($items as $line) {
                $product = $line['product'];
                if ($product->isGoldJewellery() && $product->metal === 'Gold'
                    && $product->weight_grams !== null && $product->weight_grams + 0.005 >= $minGrams) {
                    $amount += round($line['line_total'] * $tolaPercent / 100, 2);
                    $names[] = $product->name;
                }
            }
            if ($amount > 0) {
                $lineOffers[] = [
                    'key' => 'tola',
                    'label' => self::trim(self::value('offer_tola_min_weight')).' Tola Gold Jewellery — '.self::trim($tolaPercent).'% off',
                    'amount' => round($amount, 2),
                    'products' => $names,
                ];
            }
        }
        $lineDiscount = round(array_sum(array_column($lineOffers, 'amount')), 2);
        $eligible = round(max(0, $subtotal - $lineDiscount), 2);

        // 2. Shopping discount: the better of Rs. X off or Y% off, if the cart qualifies.
        $shopping = null;
        $flatAmount = self::value('offer_spend_flat_amount');
        if ($flatAmount > 0 && $subtotal >= self::value('offer_spend_flat_min')) {
            $shopping = [
                'key' => 'spend_flat',
                'label' => 'Shopping discount — '.price_format($flatAmount).' off',
                'amount' => round(min($flatAmount, $eligible), 2),
            ];
        }
        $percent = self::value('offer_spend_percent');
        if ($percent > 0 && $subtotal >= self::value('offer_spend_percent_min')) {
            $candidate = [
                'key' => 'spend_percent',
                'label' => 'Shopping discount — '.self::trim($percent).'% off',
                'amount' => round($eligible * $percent / 100, 2),
            ];
            if ($shopping === null || $candidate['amount'] > $shopping['amount']) {
                $shopping = $candidate;
            }
        }
        if ($shopping && $shopping['amount'] <= 0) {
            $shopping = null;
        }

        // 3. One order-level discount: the shopping discount or the coupon, whichever is larger.
        // A coupon limited to certain products / categories only discounts those lines (after their own offers).
        $couponBase = $enteredCoupon && $enteredCoupon->isRestricted()
            ? min($eligible, $enteredCoupon->eligibleSubtotal($subtotal, $items))
            : $eligible;
        $couponDiscount = $enteredCoupon ? $enteredCoupon->discountFor($couponBase) : 0.0;
        // A packaging coupon saves on the packaging line instead of the items, so its saving is measured there.
        $packagingCoupon = $enteredCoupon && $enteredCoupon->isPackagingCoupon() ? $enteredCoupon : null;
        $packaging = $this->packaging($items, $packagingCoupon);
        $couponBenefit = $packagingCoupon ? $packaging['coupon_discount'] : $couponDiscount;
        $couponApplied = $enteredCoupon !== null && $couponBenefit > 0 && ($shopping === null || $couponBenefit >= $shopping['amount']);
        if ($packagingCoupon && ! $couponApplied) {
            $packaging = $this->packaging($items);
        }
        $shoppingApplied = $shopping !== null && ! $couponApplied ? $shopping : null;

        $offers = $lineOffers;
        if ($shoppingApplied) {
            $offers[] = ['key' => $shoppingApplied['key'], 'label' => $shoppingApplied['label'], 'amount' => $shoppingApplied['amount']];
        }
        $offerDiscount = round(array_sum(array_column($offers, 'amount')), 2);
        $couponAmount = $couponApplied && ! $packagingCoupon ? $couponDiscount : 0.0;

        return [
            'subtotal' => $subtotal,
            'line_offers' => $lineOffers,
            'eligible' => $eligible,
            'offers' => $offers,
            'offer_discount' => $offerDiscount,
            'coupon' => $enteredCoupon,
            'coupon_applied' => $couponApplied,
            'coupon_discount' => $couponAmount,
            'shopping_skipped' => $shopping !== null && $couponApplied ? $shopping : null,
            'packaging' => $packaging,
        ];
    }

    /**
     * Bar packaging: the charge, the gold-bar offer, and what is left to pay.
     *
     * @return array{fee: float, discount: float, net: float, bars: int, gold_bars: int, silver_bars: int, per_bar: float, label: string, offer_label: ?string}
     */
    public function packaging(Collection $items, ?Coupon $packagingCoupon = null): array
    {
        $isBar = fn ($l) => $l['product']->barMetal() !== null;
        $perBar = max(0, self::value('bar_packaging_fee')); // the store default; a product's own packaging charge replaces it
        $fee = fn ($l) => $l['product']->packaging_fee !== null ? max(0.0, (float) $l['product']->packaging_fee) : $perBar;

        $goldLines = $items->filter(fn ($l) => $l['product']->barMetal() === 'gold');
        $gold = (int) $goldLines->sum('qty');
        $silver = (int) $items->filter(fn ($l) => $l['product']->barMetal() === 'silver')->sum('qty');
        $bars = $gold + $silver;
        $chargedPerBar = self::value('bar_packaging_per_bar') > 0;

        $barLines = $items->filter($isBar);
        $charged = $barLines->filter(fn ($l) => $fee($l) > 0);
        $chargedBars = (int) $charged->sum('qty'); // bars that actually carry a packaging charge

        // Per-bar: every piece carries its product's charge (some bars, such as the 10 tola, carry none).
        // Once-per-order: a single charge, the largest one in the cart.
        $total = $chargedPerBar
            ? $barLines->sum(fn ($l) => $fee($l) * $l['qty'])
            : ($charged->isEmpty() ? 0.0 : (float) $charged->max($fee));

        // 30% off the packaging of the gold bars once enough of them are bought (never the bar price).
        $discount = 0.0;
        $label = null;
        $needed = (int) max(1, self::value('offer_gold_bars_qty'));
        $percent = self::value('offer_gold_bars_packaging_percent');
        if ($percent > 0 && $gold >= $needed) {
            $goldPackaging = $chargedPerBar
                ? $goldLines->sum(fn ($l) => $fee($l) * $l['qty'])
                : (float) ($goldLines->filter(fn ($l) => $fee($l) > 0)->max($fee) ?? 0);
            $discount = round($goldPackaging * $percent / 100, 2);
            $label = self::trim($percent).'% off packaging — '.$needed.' or more gold bars';
        }

        // A packaging coupon (e.g. GOLDPACK40): a percentage off the packaging of the bars it covers, only once enough of them
        // are bought. Never the bar price. If the store-wide gold bars offer is also on, the larger saving is used, not both.
        $couponDiscount = 0.0;
        if ($packagingCoupon && $packagingCoupon->isPackagingCoupon()) {
            $covered = $barLines->filter(fn ($l) => $packagingCoupon->appliesTo($l['product']));
            $coveredCharged = $covered->filter(fn ($l) => $fee($l) > 0);
            if ($coveredCharged->isNotEmpty() && (int) $covered->sum('qty') >= (int) ($packagingCoupon->min_qty ?? 1)) {
                $coveredPackaging = $chargedPerBar
                    ? $coveredCharged->sum(fn ($l) => $fee($l) * $l['qty'])
                    : (float) $coveredCharged->max($fee);
                $couponDiscount = round($coveredPackaging * (float) $packagingCoupon->value / 100, 2);
                if ($couponDiscount > $discount) {
                    $discount = $couponDiscount;
                    $label = 'Coupon '.$packagingCoupon->code.' — '.self::trim((float) $packagingCoupon->value).'% off packaging';
                }
            }
        }

        $total = round($total, 2);
        $fees = $charged->map($fee)->unique();

        return [
            'fee' => $total,
            'discount' => min($discount, $total),
            'net' => round($total - min($discount, $total), 2),
            'bars' => $bars,
            'gold_bars' => $gold,
            'silver_bars' => $silver,
            'per_bar' => $perBar,
            'label' => $chargedPerBar && $chargedBars > 1 && $fees->count() === 1
                ? 'Packaging charge ('.$chargedBars.' bars × '.price_format($fees->first()).')'
                : 'Packaging charge',
            'offer_label' => $discount > 0 ? $label : null,
            'coupon_discount' => min($couponDiscount, $total),
        ];
    }
    /**
     * The offer cards on the Offers & Coupons page, in the same shape as coupon cards.
     *
     * @return array<int, array{badge: string, terms: array<int, string>}>
     */
    public static function cards(): array
    {
        $cards = [];

        if (self::value('offer_spend_flat_amount') > 0) {
            $cards[] = [
                'badge' => price_format(self::value('offer_spend_flat_amount')).' OFF',
                'terms' => ['On shopping of '.price_format(self::value('offer_spend_flat_min')).'+'],
            ];
        }
        if (self::value('offer_spend_percent') > 0) {
            $cards[] = [
                'badge' => self::trim(self::value('offer_spend_percent')).'% OFF',
                'terms' => ['On shopping of '.price_format(self::value('offer_spend_percent_min')).'+'],
            ];
        }
        if (self::value('offer_tola_percent') > 0) {
            $cards[] = [
                'badge' => self::trim(self::value('offer_tola_percent')).'% OFF',
                'terms' => ['On qualifying '.self::trim(self::value('offer_tola_min_weight')).' Tola Gold Jewellery'],
            ];
        }
        if (self::value('offer_gold_bars_packaging_percent') > 0) {
            $cards[] = [
                'badge' => self::trim(self::value('offer_gold_bars_packaging_percent')).'% OFF Packaging',
                'terms' => ['When buying '.self::trim(self::value('offer_gold_bars_qty')).' Gold Bars'],
            ];
        }

        return $cards;
    }

    /** "5" / "4.5" — no trailing zeros. */
    protected static function trim(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }
}
