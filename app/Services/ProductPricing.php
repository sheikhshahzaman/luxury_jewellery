<?php

namespace App\Services;

use App\Models\Product;

/**
 * Live-rate pricing for products that are set to "live" in Admin → Products.
 *
 *   per-gram rate  = the store's board price for the metal ÷ grams in that board row
 *   metal value    = per-gram rate × weight in grams × purity factor
 *   final price    = metal value × (1 + (making + wastage + premium) ÷ 100), to the whole rupee
 *
 * The rate is the store's own price board (Admin → Live rates), the "buy" column, which is the
 * price the customer pays and the one the header ticker shows. Per metal it uses the 1-tola
 * row (else the first active row); gold rows are 24K and silver rows are pure silver.
 * International spot prices are not involved, so the Live Rates API/page is untouched.
 *
 * The final price is stored in products.price, so category pages, price filters, sorting, the
 * cart and orders keep working exactly as before. It is refreshed whenever a live product is
 * saved and whenever the rates board is saved in Admin (see repriceAll()).
 */
class ProductPricing
{
    /** Which board column is the customer's price. */
    public const RATE_COLUMN = 'buy';

    public function __construct(protected LiveRates $rates)
    {
    }

    /** Grams in one weight unit (gram, tola, kg, oz = troy ounce). */
    public static function gramsPerUnit(string $unit): float
    {
        return match (strtolower($unit)) {
            'tola' => (float) config('rates.grams_per_tola'),
            'kg' => 1000.0,
            'oz' => (float) config('rates.grams_per_troy_ounce'),
            default => 1.0,
        };
    }

    public static function weightInGrams(float $weight, string $unit): float
    {
        return $weight * self::gramsPerUnit($unit);
    }

    /**
     * Share of the rate's metal in the piece: 22K → 22/24, 21K → 21/24, 18K → 18/24, 24K → 1;
     * 925 → 0.925, 999 / 999.9 → 1. Null when the purity text isn't recognised.
     */
    public static function purityFactor(string $metal, ?string $purity): ?float
    {
        $purity = trim((string) $purity);
        if ($purity === '') {
            return null;
        }

        if (strtolower($metal) === 'gold' && preg_match('/(\d{1,2}(?:\.\d+)?)\s*k\b/i', $purity, $m)) {
            $karat = (float) $m[1];

            return $karat > 0 && $karat <= 24 ? $karat / 24 : null;
        }

        // Fineness (parts per thousand): 925, 916, 999, 999.9
        if (preg_match('/(?<![\d.])(\d{3}(?:\.\d+)?)(?![\d.])/', $purity, $m)) {
            $fineness = (float) $m[1];
            if ($fineness < 100 || $fineness > 1000) {
                return null;
            }

            return $fineness >= 999 ? 1.0 : $fineness / 1000;
        }

        return null;
    }

    /**
     * Current rate per gram for 'Gold' / 'Silver', with the board row it comes from; null when
     * the board has no usable price for that metal.
     *
     * @return array{per_gram: float, label: string, price: float}|null
     */
    public function rateFor(string $metal): ?array
    {
        $row = $this->rates->headline(strtolower($metal));
        if (! $row) {
            return null;
        }

        $price = (float) ($row[self::RATE_COLUMN] ?? 0);
        $grams = self::weightInGrams((float) $row['quantity'], $row['unit']);
        if ($price <= 0 || $grams <= 0) {
            return null;
        }

        return ['per_gram' => $price / $grams, 'label' => $row['size'], 'price' => $price, 'updated_at' => $row['updated_at'] ?? null];
    }

    /**
     * The "Today's Gold/Silver Rate" box on a product page: the board's rate per tola and per
     * gram for the product's metal, when it was last saved, and whether that is old enough to
     * need a "may not be current" note. Null when the product has no metal or the board has no
     * price for it (nothing is ever made up).
     *
     * @return array{metal: string, per_tola: float, per_gram: float, updated_at: ?\Carbon\Carbon, stale: bool, tola_grams: float}|null
     */
    public function displayRate(?string $metal): ?array
    {
        $metal = ucfirst(strtolower((string) $metal));
        if (! in_array($metal, ['Gold', 'Silver'], true) || ! ($rate = $this->rateFor($metal))) {
            return null;
        }

        $tola = self::gramsPerUnit('tola');
        $updated = $rate['updated_at'] ? \Illuminate\Support\Carbon::parse($rate['updated_at']) : null;

        return [
            'metal' => $metal,
            'per_tola' => round($rate['per_gram'] * $tola),
            'per_gram' => round($rate['per_gram']),
            'updated_at' => $updated,
            'stale' => $updated === null || $updated->lt(now()->subHours((int) config('rates.stale_after_hours', 24))),
            'tola_grams' => $tola,
        ];
    }

    /**
     * Step-by-step price of a product at the current rates, or null when it can't be worked
     * out (no metal, purity or weight, unrecognised purity, or no rate for the metal).
     *
     * @param  array<string, array{per_gram: float, label: string, price: float}|null>|null  $rates  per-metal rates to use (batch runs)
     */
    public function breakdown(Product $product, ?array $rates = null): ?array
    {
        $metal = ucfirst(strtolower((string) $product->metal));
        if (! in_array($metal, ['Gold', 'Silver'], true) || $product->weight === null || (float) $product->weight <= 0) {
            return null;
        }

        $purity = self::purityFactor($metal, $product->purity);
        $rate = $rates !== null ? ($rates[$metal] ?? null) : $this->rateFor($metal);
        if ($purity === null || $rate === null) {
            return null;
        }

        $unit = $product->weight_unit ?: 'gram';
        $grams = self::weightInGrams((float) $product->weight, $unit);
        $base = $rate['per_gram'] * $grams * $purity;

        $making = (float) $product->making_percent;
        $wastage = (float) $product->wastage_percent;
        $premium = $product->premium_rate; // the product's own premium, or the common ARY gold bar premium
        $percent = $making + $wastage + $premium;
        $extra = $base * $percent / 100;

        return [
            'metal' => $metal,
            'rate_label' => $rate['label'],
            'rate_price' => $rate['price'],
            'rate_per_gram' => $rate['per_gram'],
            'grams' => $grams,
            'purity_factor' => $purity,
            'base' => $base,
            'making' => $base * $making / 100,
            'wastage' => $base * $wastage / 100,
            'premium' => $base * $premium / 100,
            'percent' => $percent,
            'extra' => $extra,
            'final' => round($base + $extra),
        ];
    }

    /** Final price at the current rates, or null when it can't be worked out. */
    public function priceFor(Product $product): ?float
    {
        return ($b = $this->breakdown($product)) ? (float) $b['final'] : null;
    }

    /**
     * Recalculate every live-rate product from the current rates. Fixed-price products are never
     * touched. Returns how many prices changed. Products whose price can't be calculated keep
     * their last price.
     */
    public function repriceAll(): int
    {
        $rates = ['Gold' => $this->rateFor('Gold'), 'Silver' => $this->rateFor('Silver')];
        $changed = 0;

        Product::where('pricing_method', 'live')->each(function (Product $product) use ($rates, &$changed) {
            $price = ($b = $this->breakdown($product, $rates)) ? (float) $b['final'] : null;
            if ($price === null || ((float) $product->price === $price && $product->sale_price === null)) {
                return;
            }

            Product::whereKey($product->id)->update(['price' => $price, 'sale_price' => null]);
            $changed++;
        });

        return $changed;
    }
}
