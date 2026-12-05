<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * The numbers on the /gold-rate and /silver-rate pages.
 *
 * They are worked out exactly like product prices are (see ProductPricing): the store's price board
 * (Admin → Live rates, "buy" column) gives a per-gram rate for the 24K / pure metal, and a lower
 * purity is that rate times its purity factor (22K = 22/24, 21K = 21/24, 18K = 18/24; silver 925 = 0.925).
 * Nothing is typed in: change the board and these pages, the product pages and the cart all follow.
 */
class RateTables
{
    /** Gold purities shown, in order. */
    public const KARATS = ['24K', '22K', '21K', '18K'];

    /** Silver purities shown: [label, purity text understood by ProductPricing::purityFactor]. */
    public const SILVER = [['Pure silver (999)', '999'], ['Sterling silver (925)', '925']];

    /** Weights the Gold Rate Calculator prices: [label, grams]. Grams of a tola come from config('rates.grams_per_tola'). */
    public static function weights(): array
    {
        $tola = ProductPricing::gramsPerUnit('tola');

        return [['10 Tola', 10 * $tola], ['1 Tola', $tola], ['10 Grams', 10.0], ['7.5 Grams', 7.5], ['5 Grams', 5.0], ['2.5 Grams', 2.5], ['1 Gram', 1.0]];
    }

    public function __construct(protected ProductPricing $pricing)
    {
    }

    /** @return array{updated_at: ?Carbon, stale: bool, source: string, rows: array<int, array>}|null  null when the board has no gold price */
    public function gold(): ?array
    {
        $rows = array_map(fn ($k) => [$k, $k.' gold', $k], self::KARATS);

        return $this->build('Gold', $rows, fn ($label, $purity) => ProductPricing::purityFactor('gold', $purity));
    }

    /** @return array{updated_at: ?Carbon, stale: bool, source: string, rows: array<int, array>}|null */
    public function silver(): ?array
    {
        $rows = array_map(fn ($s) => [$s[1], $s[0], $s[1]], self::SILVER);

        return $this->build('Silver', $rows, fn ($label, $purity) => ProductPricing::purityFactor('silver', $purity));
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
        $rows = [];
        foreach ($purities as [$key, $label, $purity]) {
            $f = $factor($label, $purity);
            if ($f === null) {
                continue;
            }
            $perGram = $rate['per_gram'] * $f;
            $rows[] = [
                'key' => $key,
                'label' => $label,
                'factor' => $f,
                'tola' => round($perGram * $tola),
                'ten_gram' => round($perGram * 10),
                'gram' => round($perGram),
                'weights' => array_map(fn ($w) => ['label' => $w[0], 'grams' => $w[1], 'price' => round($perGram * $w[1])], self::weights()),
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
