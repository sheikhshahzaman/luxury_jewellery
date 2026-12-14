<?php

namespace App\Services;

use App\Models\MetalRate;
use Illuminate\Support\Carbon;

/**
 * The numbers on the /gold-rate and /silver-rate pages.
 *
 * They are worked out exactly like product prices are (see ProductPricing): the store's price board
 * (Admin → Live rates, "buy" column) gives a per-gram rate for the 24K / pure metal, and a lower
 * purity is that rate times its purity factor (22K = 22/24, 21K = 21/24, 18K = 18/24). Silver is shown as pure silver (999) by size.
 * Nothing is typed in: change the board and these pages, the product pages and the cart all follow.
 */
class RateTables
{
    /** Gold purities shown, in order. */
    public const KARATS = ['24K', '22K', '21K', '18K'];

    /** The silver rate is shown for pure silver (999) only: [label, purity text understood by ProductPricing::purityFactor]. */
    public const SILVER = [['Pure silver (999)', '999']];

    /** Weights the Gold Rate Calculator prices: [label, grams]. Grams of a tola come from config('rates.grams_per_tola'). */
    public static function weights(): array
    {
        $tola = ProductPricing::gramsPerUnit('tola');

        return [['10 Tola', 10 * $tola], ['1 Tola', $tola], ['10 Grams', 10.0], ['7.5 Grams', 7.5], ['5 Grams', 5.0], ['2.5 Grams', 2.5], ['1 Gram', 1.0]];
    }

    /** Sizes the silver rate page lists: [label, grams]. */
    public static function silverSizes(): array
    {
        $tola = ProductPricing::gramsPerUnit('tola');

        return [['1 Gram', 1.0], ['5 Grams', 5.0], ['10 Grams', 10.0], ['1 Tola', $tola], ['10 Tola', 10 * $tola], ['1 KG', 1000.0]];
    }

    public function __construct(protected ProductPricing $pricing, protected LiveRates $rates)
    {
    }

    /**
     * The Rawa (raw 24K) gold rate from its own row on the price board (Admin -> Live rates), or null when
     * that row is switched off or has no price. It is a quote of its own: it never prices products.
     *
     * @return array{tola: float, ten_gram: float, gram: float, updated_at: ?Carbon}|null
     */
    public function rawa(): ?array
    {
        $row = $this->rates->prices()->firstWhere('key', MetalRate::RAWA_KEY);
        $price = (float) ($row[ProductPricing::RATE_COLUMN] ?? 0);
        $grams = $row ? ProductPricing::weightInGrams((float) $row['quantity'], $row['unit']) : 0;
        if ($price <= 0 || $grams <= 0) {
            return null;
        }

        $perGram = $price / $grams;
        $updated = $row['updated_at'] ?? null;

        return [
            'tola' => round($perGram * ProductPricing::gramsPerUnit('tola')),
            'ten_gram' => round($perGram * 10),
            'gram' => round($perGram),
            'updated_at' => $updated ? Carbon::parse($updated)->timezone('Asia/Karachi') : null,
        ];
    }

    /** @return array{updated_at: ?Carbon, stale: bool, source: string, rows: array<int, array>}|null  null when the board has no gold price */
    public function gold(): ?array
    {
        $rows = array_map(fn ($k) => [$k, $k.' gold', $k], self::KARATS);

        $table = $this->build('Gold', $rows, fn ($label, $purity) => ProductPricing::purityFactor('gold', $purity));
        if ($table) {
            $table['rawa'] = $this->rawa();
        }

        return $table;
    }

    /** @return array{updated_at: ?Carbon, stale: bool, source: string, rows: array<int, array>}|null */
    public function silver(): ?array
    {
        $rows = array_map(fn ($s) => [$s[1], $s[0], $s[1]], self::SILVER);

        $table = $this->build('Silver', $rows, fn ($label, $purity) => ProductPricing::purityFactor('silver', $purity));
        if ($table && $table['rows']) {
            // One price per size, from the board row of that size (the same rates products and the cart use).
            $board = $this->pricing->rateRows('Silver');
            $f = $table['rows'][0]['factor'];
            $table['sizes'] = array_map(fn ($s) => ['label' => $s[0], 'grams' => $s[1], 'price' => round((ProductPricing::pickRate($board, $s[1])['per_gram'] ?? 0) * $f * $s[1])], self::silverSizes());
        }

        return $table;
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $purities  [key, label, purity text]
     */
    protected function build(string $metal, array $purities, callable $factor): ?array
    {
        $display = $this->pricing->displayRate($metal);
        $rate = $this->pricing->rateFor($metal);
        if (! $display || ! $rate) {
            return null;
        }

        $tola = ProductPricing::gramsPerUnit('tola');
        // Each size is priced from the board row of that size (1 tola from the 1 tola row, 10 grams from the 10 gram row ...),
        // so these pages show exactly the rates on the Live Rates page and on products.
        $board = $this->pricing->rateRows($metal);
        $perGramFor = fn (float $grams, float $f) => (ProductPricing::pickRate($board, $grams) ?? $rate)['per_gram'] * $f;
        $rows = [];
        foreach ($purities as [$key, $label, $purity]) {
            $f = $factor($label, $purity);
            if ($f === null) {
                continue;
            }
            $rows[] = [
                'key' => $key,
                'label' => $label,
                'factor' => $f,
                'tola' => round($perGramFor($tola, $f) * $tola),
                'ten_gram' => round($perGramFor(10.0, $f) * 10),
                'gram' => round($perGramFor(1.0, $f)),
                'weights' => array_map(fn ($w) => ['label' => $w[0], 'grams' => $w[1], 'price' => round($perGramFor($w[1], $f) * $w[1])], self::weights()),
            ];
        }

        return [
            'metal' => $metal,
            'updated_at' => $display['updated_at']?->copy()->timezone('Asia/Karachi'),
            'stale' => $display['stale'],
            'base_label' => $rate['label'],
            'base_price' => $rate['price'],
            'tola_grams' => $tola,
            'rows' => $rows,
        ];
    }
}
