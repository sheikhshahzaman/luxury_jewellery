<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;

/**
 * Metal Pricing & Premium Management: the settings behind Admin → Metal Pricing & Premium, and the premium rules.
 *
 * Four sections, each stored as one JSON setting (metal_pricing_<section>):
 *   gold_bars, silver_bars       default premium + an optional premium per bar weight
 *   gold_jewellery               the 24K rule on/off, the karats it covers, and the premium on top of it
 *   silver_jewellery             the default premium for live-rate pieces, and whether purity is applied
 *
 * A premium is { type: percent|fixed, value, unit: piece|gram|tola } where the unit only matters for a fixed premium.
 * Each product then says whether it follows the section's premium (global), has its own (custom) or none.
 */
class MetalPricing
{
    public const SECTIONS = ['gold_bars', 'silver_bars', 'gold_jewellery', 'silver_jewellery'];

    public const TYPES = ['percent' => 'Percentage (%)', 'fixed' => 'Fixed amount (PKR)'];

    public const UNITS = ['piece' => 'per piece', 'gram' => 'per gram', 'tola' => 'per tola'];

    public const MODES = ['global' => 'Use the section premium (bars and jewellery)', 'custom' => 'Custom premium for this product', 'none' => 'No premium'];

    public const KARATS = ['24K', '22K', '21K', '18K'];

    public static function key(string $section): string
    {
        return 'metal_pricing_'.$section;
    }

    /** @return array<string, mixed> */
    public static function defaults(string $section): array
    {
        $base = ['default' => self::zero()];

        return match ($section) {
            'gold_bars', 'silver_bars' => $base + ['weights' => []],
            'gold_jewellery' => $base + ['special_enabled' => true, 'karats' => ['21K']],
            'silver_jewellery' => $base + ['use_purity' => true],
            default => throw new \InvalidArgumentException("Unknown pricing section: $section"),
        };
    }

    /** The saved settings for a section (anything missing falls back to its default). */
    public static function get(string $section): array
    {
        $stored = json_decode((string) Setting::get(self::key($section), ''), true);

        return self::normalize($section, is_array($stored) ? $stored : []);
    }

    public static function save(string $section, array $config): void
    {
        Setting::set(self::key($section), json_encode(self::normalize($section, $config)));
    }

    /** Clean up any input (saved or posted) into the exact shape the engine uses. */
    public static function normalize(string $section, array $in): array
    {
        $out = ['default' => self::premium($in['default'] ?? [])];

        if (in_array($section, ['gold_bars', 'silver_bars'], true)) {
            $weights = [];
            foreach ((array) ($in['weights'] ?? []) as $key => $tier) {
                if (is_array($tier)) {
                    $weights[(string) $key] = self::premium($tier);
                }
            }
            $out['weights'] = $weights;
        } elseif ($section === 'gold_jewellery') {
            $out['special_enabled'] = array_key_exists('special_enabled', $in) ? (bool) $in['special_enabled'] : true;
            $karats = array_values(array_intersect(self::KARATS, array_map('strtoupper', (array) ($in['karats'] ?? ['21K']))));
            $out['karats'] = $karats;
        } elseif ($section === 'silver_jewellery') {
            $out['use_purity'] = array_key_exists('use_purity', $in) ? (bool) $in['use_purity'] : true;
        }

        return $out;
    }

    /** @return array{type: string, value: float, unit: string} */
    public static function premium(array $in): array
    {
        $type = ($in['type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $unit = array_key_exists($in['unit'] ?? '', self::UNITS) ? $in['unit'] : 'piece';
        $value = is_numeric($in['value'] ?? null) ? max(0.0, (float) $in['value']) : 0.0;

        return ['type' => $type, 'value' => round($value, 6), 'unit' => $type === 'fixed' ? $unit : 'piece'];
    }

    public static function zero(): array
    {
        return ['type' => 'percent', 'value' => 0.0, 'unit' => 'piece'];
    }

    /** The weight of a bar as a stable key: grams to 4 decimals without trailing zeros (1, 2.5, 11.6638 ...). */
    public static function weightKey(float $grams): string
    {
        return rtrim(rtrim(number_format($grams, 4, '.', ''), '0'), '.');
    }

    /**
     * The premium that applies to a product, and where it comes from.
     *
     * @param  array  $config  the product's section config (bars/jewellery), or null for products outside the four sections
     * @return array{type: string, value: float, unit: string, source: string}
     */
    public static function resolve(Product $product, ?array $config, float $grams, bool $useSectionDefault = true): array
    {
        $mode = $product->premium_mode ?: 'global';

        if ($mode === 'none') {
            return self::zero() + ['source' => 'none'];
        }

        if ($mode === 'custom') {
            return self::premium(['type' => $product->premium_type, 'value' => $product->premium_value, 'unit' => $product->premium_unit]) + ['source' => 'product'];
        }

        if ($config === null || ! $useSectionDefault) {
            return self::zero() + ['source' => 'none'];
        }

        $tier = $config['weights'][self::weightKey($grams)] ?? null;
        if (is_array($tier)) {
            return self::premium($tier) + ['source' => 'weight'];
        }

        return self::premium($config['default'] ?? []) + ['source' => 'default'];
    }

    /** The money a premium adds to a base metal value (before the single rounding of the final price). */
    public static function amount(array $premium, float $base, float $grams): float
    {
        $value = (float) $premium['value'];

        if (($premium['type'] ?? 'percent') === 'percent') {
            return $base * $value / 100;
        }

        return match ($premium['unit'] ?? 'piece') {
            'gram' => $value * $grams,
            'tola' => $value * $grams / ProductPricing::gramsPerUnit('tola'),
            default => $value,
        };
    }

    /** "5%", "Rs. 500 per tola" ... for display. */
    public static function describe(array $premium): string
    {
        $value = rtrim(rtrim(number_format((float) $premium['value'], 6, '.', ','), '0'), '.') ?: '0';

        return ($premium['type'] ?? 'percent') === 'percent'
            ? $value.'%'
            : 'Rs. '.$value.' '.(self::UNITS[$premium['unit'] ?? 'piece'] ?? 'per piece');
    }

    /** "21K", "22K" ... from a purity text such as "21K" or "21 karat"; null when it is not a karat. */
    public static function karatOf(?string $purity): ?string
    {
        if (preg_match('/(\d{1,2}(?:\.\d+)?)\s*k\b/i', (string) $purity, $m)) {
            return rtrim(rtrim($m[1], '0'), '.').'K';
        }

        return null;
    }
}
