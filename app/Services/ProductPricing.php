<?php

namespace App\Services;

use App\Models\Product;

/**
 * Live-rate pricing for products that are set to "live" in Admin → Products.
 *
 *   per-gram rate = the store's board price for the metal ÷ grams in that board row
 *   base value    = per-gram rate × weight in grams × purity factor (the 24K rule and the "no purity" silver option use 1)
 *   final price   = base value + premium (+ making and wastage % for the older kind of pricing), rounded once to the whole rupee
 *
 * The premium is added in one place, Admin -> Rate premium (see RatePremium): each size on the Live Rates board has its own,
 * and the board rate products are priced from already includes it. The product is priced from the board row that matches
 * its size (see pickRate), so a 1 tola bar costs what the 1 tola row shows. Only while that switch is off do the older
 * Admin -> Metal pricing premiums (see MetalPricing) apply: one default per section, an optional premium per bar weight, and
 * a product's own. Either way it is added once.
 *
 * The rate is the store's own price board (Admin → Live rates), the "buy" column, which is the price the customer pays
 * and the one the header ticker shows. Per metal it uses the 1-tola row (else the first active row); gold rows are 24K and
 * silver rows are pure silver. International spot prices are not involved, so the Live Rates API/page is untouched.
 *
 * The final price is stored in products.price, so category pages, price filters, sorting, the cart and orders keep
 * working exactly as before (an order keeps the price it was placed at). It is refreshed whenever a live product is saved,
 * whenever the rates board is saved in Admin, and whenever the premiums are saved (see repriceAll()).
 */class ProductPricing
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
    public function rateFor(string $metal, ?float $grams = null): ?array
    {
        // For a weight: the board row that matches that size (see pickRate).
        if ($grams !== null) {
            return self::pickRate($this->rateRows($metal), $grams);
        }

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
     * Every usable board row of the metal as a rate (the customer's uy price, premium included), in board order.
     *
     * @return array<int, array{per_gram: float, label: string, price: float, updated_at: ?string, grams: float, key: string, note: string}>
     */
    public function rateRows(string $metal): array
    {
        $out = [];
        foreach ($this->rates->prices()->where('metal', strtolower($metal))->where('raw', false) as $row) {
            $price = (float) ($row[self::RATE_COLUMN] ?? 0);
            $grams = self::weightInGrams((float) $row['quantity'], $row['unit']);
            if ($price <= 0 || $grams <= 0) {
                continue;
            }
            $out[] = ['per_gram' => $price / $grams, 'label' => $row['size'], 'price' => $price, 'updated_at' => $row['updated_at'] ?? null,
                'grams' => $grams, 'key' => $row['key'], 'note' => (string) ($row['note'] ?? '')];
        }

        return $out;
    }

    /**
     * The board row a weight is priced from: the largest row that is not heavier than the weight (a 1 tola bar from the
     * 1 tola row, a 10 gram bar from the 10 gram row, a 7 gram ring from the 5 gram row), or the smallest row when the
     * weight is below them all. Of two rows with the same size, one whose note says it is a packaging variant loses.
     *
     * @param  array<int, array>  $rows  from rateRows()
     */
    public static function pickRate(array $rows, float $grams): ?array
    {
        $better = function (array $a, ?array $b, bool $larger): bool {
            if ($b === null) {
                return true;
            }
            if (abs($a['grams'] - $b['grams']) > 1e-9) {
                return $larger ? $a['grams'] > $b['grams'] : $a['grams'] < $b['grams'];
            }

            return stripos($b['note'] ?? '', 'packag') !== false && stripos($a['note'] ?? '', 'packag') === false;
        };

        $best = null;
        foreach ($rows as $row) {
            if ($row['grams'] <= $grams + 1e-6 && $better($row, $best, true)) {
                $best = $row;
            }
        }
        if ($best === null) {
            foreach ($rows as $row) {
                if ($better($row, $best, false)) {
                    $best = $row;
                }
            }
        }

        return $best;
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
        // Per tola from the tola row and per gram from the 1 gram row, as the Live Rates page shows them.
        $tolaRate = $this->rateFor($metal, $tola) ?? $rate;
        $gramRate = $this->rateFor($metal, 1.0) ?? $rate;
        $updated = $tolaRate['updated_at'] ? \Illuminate\Support\Carbon::parse($tolaRate['updated_at']) : null;

        return [
            'metal' => $metal,
            'per_tola' => round($tolaRate['per_gram'] * $tola),
            'per_gram' => round($gramRate['per_gram']),
            'updated_at' => $updated,
            'stale' => $updated === null || $updated->lt(now()->subHours((int) config('rates.stale_after_hours', 24))),
            'tola_grams' => $tola,
        ];
    }

    /**
     * Step-by-step price of a product at the current rates, or null when it can't be worked out (no metal, purity or
     * weight, unrecognised purity, or no rate for the metal).
     *
     *   Gold / silver bars      base metal value (rate x weight x purity) + the premium (the weight's, the default, or the product's own)
     *   Gold jewellery          21K (or any karat switched on) under the 24K rule: weight x the 24K rate + premium, nothing else;
     *                           other karats: rate x weight x purity, plus making, wastage and the product's own premium
     *   Silver jewellery        rate x weight (x purity, if switched on) + the premium (the default or the product's own)
     *   Anything else           rate x weight x purity, plus making, wastage and the product's own premium
     *
     * The premium is added once, as a percentage of the base metal value or as a fixed amount, and the final price is
     * rounded to the whole rupee once, at the end.
     *
     * @param  array<string, array{per_gram: float, label: string, price: float}|null>|null  $rates  per-metal rates to use (batch runs)
     * @param  array<string, array>|null  $configs  section => settings, to use instead of the saved ones (preview, batch runs)
     */
    public function breakdown(Product $product, ?array $rates = null, ?array $configs = null): ?array
    {
        $metal = ucfirst(strtolower((string) $product->metal));
        if (! in_array($metal, ['Gold', 'Silver'], true) || $product->weight === null || (float) $product->weight <= 0) {
            return null;
        }

        $group = $product->pricingGroup();
        $section = ['gold_bar' => 'gold_bars', 'silver_bar' => 'silver_bars', 'gold_jewellery' => 'gold_jewellery', 'silver_jewellery' => 'silver_jewellery'][$group] ?? null;
        $config = $section ? ($configs[$section] ?? MetalPricing::get($section)) : null;

        $purity = self::purityFactor($metal, $product->purity);

        $unit = $product->weight_unit ?: 'gram';
        $grams = self::weightInGrams((float) $product->weight, $unit);

        // The rate comes from the board row that matches the product's size. $rates may hand over a single rate or the
        // list of rows (batch runs, previews).
        if ($rates !== null) {
            $given = $rates[$metal] ?? null;
            $rate = is_array($given) ? (isset($given['per_gram']) ? $given : self::pickRate($given, $grams)) : null;
        } else {
            $rate = $this->rateFor($metal, $grams);
        }

        // The 24K rule for gold jewellery: pay the live 24K rate for the weight, whatever the karat.
        $karat = MetalPricing::karatOf($product->purity);
        $rule24k = $group === 'gold_jewellery' && $config && $config['special_enabled'] && $karat !== null && in_array($karat, $config['karats'], true);
        if ($rule24k) {
            $purity = 1.0;
        } elseif ($group === 'silver_jewellery' && $config && ! $config['use_purity']) {
            $purity = 1.0;
        }

        if ($purity === null || $rate === null) {
            return null;
        }

        $base = $rate['per_gram'] * $grams * $purity;

        // Making and wastage only exist for the older kind of live pricing (gold jewellery outside the 24K rule, other products).
        $oldStyle = in_array($group, ['other'], true) || ($group === 'gold_jewellery' && ! $rule24k);
        $making = $oldStyle ? (float) $product->making_percent : 0.0;
        $wastage = $oldStyle ? (float) $product->wastage_percent : 0.0;

        // Where the premium comes from: the section's settings, except for the older kind of pricing which only has the product's own.
        // With Admin -> Rate premium switched on, the premium is already in the rate: nothing is added here (so it is never added twice).
        $premium = RatePremium::active()
            ? MetalPricing::zero() + ['source' => 'rate']
            : MetalPricing::resolve($product, $config, $grams, useSectionDefault: ! $oldStyle);
        $premiumAmount = MetalPricing::amount($premium, $base, $grams);
        $makingAmount = $base * $making / 100;
        $wastageAmount = $base * $wastage / 100;
        $extra = $makingAmount + $wastageAmount + $premiumAmount;
        $final = round($base + $extra);

        return [
            'metal' => $metal,
            'group' => $group,
            'rule_24k' => $rule24k,
            'rate_label' => $rate['label'],
            'rate_price' => $rate['price'],
            'rate_per_gram' => $rate['per_gram'],
            'grams' => $grams,
            'purity_factor' => $purity,
            'base' => $base,
            'making' => $makingAmount,
            'wastage' => $wastageAmount,
            'premium' => $premiumAmount,
            'premium_type' => $premium['type'],
            'premium_value' => $premium['value'],
            'premium_unit' => $premium['unit'],
            'premium_source' => $premium['source'],
            'premium_text' => MetalPricing::describe($premium),
            'percent' => $base > 0 ? $extra / $base * 100 : 0.0,
            'extra' => $extra,
            'final' => $final,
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
        $rates = ['Gold' => $this->rateRows('Gold'), 'Silver' => $this->rateRows('Silver')];
        $configs = collect(MetalPricing::SECTIONS)->mapWithKeys(fn ($section) => [$section => MetalPricing::get($section)])->all();
        $changed = 0;

        Product::where('pricing_method', 'live')->with('category.parent')->each(function (Product $product) use ($rates, $configs, &$changed) {
            $price = ($b = $this->breakdown($product, $rates, $configs)) ? (float) $b['final'] : null;
            if ($price === null || ((float) $product->price === $price && $product->sale_price === null)) {
                return;
            }

            Product::whereKey($product->id)->update(['price' => $price, 'sale_price' => null]);
            $changed++;
        });

        return $changed;
    }
}
