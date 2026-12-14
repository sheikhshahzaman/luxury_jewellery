<?php

namespace App\Services;

use App\Models\Setting;

/**
 * The one place premium is added: Admin -> Rate premium.
 *
 * Every size on the Live Rates board (gold 1 gram, 10 gram, 1 tola ... silver 1 tola, 10 tola, 1 kg ...) can have a
 * premium on top of its live rate: a percentage or a fixed amount for that size, plus or minus. The rate shown on the
 * Live Rates page, the gold and silver rate pages and every product is that rate with the premium already in it.
 *
 * Setting "premium_source" is "rates" once this is switched on. While it is anything else ("legacy", the default) the
 * board rate is the plain live rate and the older Metal pricing premiums apply instead, exactly as before. Switching
 * back is a one-line change: set premium_source to legacy.
 */
class RatePremium
{
    public const SETTING = 'premium_source';

    public const TYPES = ['percent' => 'Percent (%)', 'fixed' => 'Fixed (Rs)'];

    public static function active(): bool
    {
        return Setting::get(self::SETTING, 'legacy') === 'rates';
    }

    /** What a premium adds to a live rate (negative when it lowers it). A fixed premium is for the size of that board row. */
    public static function amount(?string $type, float $value, float $base): float
    {
        return $type === 'fixed' ? $value : $base * $value / 100;
    }

    /** The rate with its premium, to the whole rupee, never below zero. */
    public static function apply(float $base, ?string $type, float $value): float
    {
        return max(0.0, round($base + self::amount($type, $value, $base)));
    }

    /** "+0.336175%", "-2%", "+Rs. 500", "none" ... for display. */
    public static function describe(?string $type, float $value): string
    {
        if (abs($value) < 1e-9) {
            return 'none';
        }
        $text = rtrim(rtrim(number_format(abs($value), 6, '.', ','), '0'), '.');
        $sign = $value < 0 ? '-' : '+';

        return $type === 'fixed' ? $sign.'Rs. '.$text : $sign.$text.'%';
    }
}