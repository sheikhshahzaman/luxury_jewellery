<?php

namespace App\Support;

use App\Services\Offers;
use App\Support\SeoCopy\Bars;
use App\Support\SeoCopy\GoldPlated;
use App\Support\SeoCopy\Groups;
use App\Support\SeoCopy\Jewellery;

/**
 * Hand-written SEO copy, keyed by URL path ("gold-jewellery", "gold-jewellery/rings",
 * "gold-bars/1-tola") or page name ("home", "offers" …). See SeoCopy\* for the text.
 */
class SeoCopy
{
    /** @return array<string, array<string, mixed>> */
    public static function categories(): array
    {
        return Groups::pages() + GoldPlated::pages() + Jewellery::pages() + Bars::pages();
    }

    public static function category(string $path): ?array
    {
        return self::categories()[$path] ?? null;
    }

    public static function site(string $page): ?array
    {
        return Groups::site()[$page] ?? null;
    }

    /** Fill {pkg}, {pkg_pct}, {pkg_qty}, {tola_min} and {tola_pct} from the offer settings. */
    public static function fill(string $text): string
    {
        $number = fn (float $n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');

        return strtr($text, [
            '{pkg}' => price_format(Offers::value('bar_packaging_fee')),
            '{pkg_pct}' => $number(Offers::value('offer_gold_bars_packaging_percent')),
            '{pkg_qty}' => $number(Offers::value('offer_gold_bars_qty')),
            '{tola_min}' => $number(Offers::value('offer_tola_min_weight')),
            '{tola_pct}' => $number(Offers::value('offer_tola_percent')),
        ]);
    }

    /** A copy block with its tokens filled in. */
    public static function resolve(array $copy): array
    {
        foreach (['title', 'description', 'intro', 'body_title'] as $key) {
            if (isset($copy[$key])) {
                $copy[$key] = self::fill($copy[$key]);
            }
        }
        $copy['body'] = array_map([self::class, 'fill'], $copy['body'] ?? []);
        $copy['faqs'] = array_map(fn ($qa) => [self::fill($qa[0]), self::fill($qa[1])], $copy['faqs'] ?? []);

        return $copy;
    }
}
