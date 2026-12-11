<?php

namespace App\Support;

/** The wording of the home page's three opening slides. Admin → Settings overrides each line; empty means "use this". */
class HomeCopy
{
    public const DEFAULTS = [
        'hero1_eyebrow' => 'F-7 Markaz, Islamabad • Certified Purity',
        'hero1_title' => 'Jewellery That Makes Every *Moment* Last',
        'hero1_text' => 'Shop certified gold, gold-plated and 925 sterling silver jewellery, diamonds, and bullion bars at Lax Jewellers—with zero making charges.',
        'hero1_button1' => 'Explore Collections',
        'hero1_button2' => 'Check Live Rates',
        'hero2_eyebrow' => 'One platform',
        'hero2_title' => 'Gold, silver and gold-plated jewellery, *one place.*',
        'hero2_text' => 'Gold, silver and gold-plated jewellery, gold and silver bars, and diamond pieces, together in one Islamabad store.',
        'hero2_button1' => 'Shop the collection',
        'hero2_button2' => 'Live rates',
        'hero3_eyebrow' => 'Live now',
        'hero3_title' => 'Live gold & silver rates, *to the paisa.*',
        'hero3_text' => 'Accurate, international rates on LAX Jewellers, updated continuously, with 100% accuracy.',
        'hero3_button1' => 'See all rates',
    ];

    public static function get(string $key): string
    {
        return (string) setting($key, self::DEFAULTS[$key] ?? '');
    }
}