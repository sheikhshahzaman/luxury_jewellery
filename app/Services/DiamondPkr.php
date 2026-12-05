<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * The diamond guide in rupees. It is NOT a Pakistani price list: it takes the published USD ranges of ONE source whose
 * currency is stated as USD (Diamond Pro, see config/diamond_guide.php) and multiplies them by today's USD/PKR rate from
 * the same rates feed the Live Rates page uses. Nothing else is added, so import costs, taxes, margins and
 * certification are not in the figures. Rounded to the nearest Rs 1,000 for readability.
 */
class DiamondPkr
{
    public function __construct(protected SpotRates $spot)
    {
    }

    /** @return array<string, mixed>|null  null when there is no USD/PKR rate (no PKR figures are then shown) */
    public function table(): ?array
    {
        $fx = $this->spot->current()['USDPKR'] ?? null;
        if (! $fx || empty($fx['mid'])) {
            return null;
        }

        $rate = (float) $fx['mid'];
        $round = fn (float $usd) => (int) (round($usd * $rate / 1000) * 1000);
        $range = fn (array $r) => [$round($r[0]), $round($r[1])];

        $rows = [];
        foreach (config('diamond_guide.natural') as $row) {
            $rows[] = ['carat' => $row['carat'], 'per_ct' => $range($row['dp_per_ct']), 'total' => $range($row['dp_total'])];
        }

        return [
            'rate' => $rate,
            'rate_at' => ! empty($fx['updated_at']) ? Carbon::parse($fx['updated_at'])->timezone('Asia/Karachi') : null,
            'rate_source' => $fx['source'] ?? null,
            'guide' => config('diamond_guide.sources.dp'),
            'researched_on' => Carbon::parse(config('diamond_guide.researched_on'))->format('j F Y'),
            'rows' => $rows,
        ];
    }
}