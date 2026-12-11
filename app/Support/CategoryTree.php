<?php

namespace App\Support;

use App\Models\Category;

/**
 * The storefront menu: five top-level groups, each with fixed sub-categories.
 * URLs are /{group-slug}/{child-slug}, e.g. /gold-jewellery/rings, /gold-bars/2-5-grams.
 */
class CategoryTree
{
    /**
     * Groups added after the original four. sync() with no argument leaves them out, so the older migrations (which
     * predate them and clean up any other top-level category) behave exactly as they did; they are created by their
     * own migration, which names them.
     */
    public const LATER_GROUPS = ['gold-plated-jewellery'];

    /** @return array<string, array{name: string, image: string, description: string, children: array<string, string>}> */
    public static function definition(): array
    {
        $jewellery = [
            'rings' => 'Rings',
            'necklaces' => 'Necklaces',
            'chains' => 'Chains',
            'earrings' => 'Earrings',
            'bracelets' => 'Bracelets',
            'bangles' => 'Bangles',
            'pendants' => 'Pendants',
            'sets' => 'Sets',
            'nose-pins' => 'Nose Pins',
            'anklets' => 'Anklets',
        ];

        $bars = [
            '1-gram' => '1 Gram',
            '2-5-grams' => '2.5 Grams',
            '5-grams' => '5 Grams',
            '10-grams' => '10 Grams',
            '1-tola' => '1 Tola',
            '10-tola' => '10 Tola',
            '1-kg' => '1 KG',
        ];

        // Gold bars also come in the ARY sizes (50 g, 1 oz, half tola, 2 tola, 5 tola) that silver bars do not have.
        $goldBars = [
            '1-gram' => '1 Gram',
            '2-5-grams' => '2.5 Grams',
            '5-grams' => '5 Grams',
            '10-grams' => '10 Grams',
            '50-grams' => '50 Grams',
            '1-ounce' => '1 Ounce',
            'half-tola' => 'Half Tola',
            '1-tola' => '1 Tola',
            '2-tola' => '2 Tola',
            '5-tola' => '5 Tola',
            '10-tola' => '10 Tola',
            '1-kg' => '1 KG',
        ];

        return [
            'gold-jewellery' => [
                'name' => 'Gold Jewellery',
                'image' => 'https://images.unsplash.com/photo-1605100804763-247f67b3557e?w=700&q=80',
                'description' => 'Rings, necklaces, chains, earrings, bracelets and more in gold.',
                'children' => $jewellery,
            ],
            'silver-jewellery' => [
                'name' => 'Silver Jewellery',
                'image' => 'https://images.unsplash.com/photo-1601121141461-9d6647bca1ed?w=700&q=80',
                'description' => 'Rings, necklaces, chains, earrings, bracelets and more in silver.',
                'children' => $jewellery,
            ],
            // A product collection (a thin layer of gold over another metal). It has no live rate and no rate page.
            'gold-plated-jewellery' => [
                'name' => 'Gold-Plated Jewellery',
                'image' => 'https://images.unsplash.com/photo-1742627032795-1dfb552448ce?w=700&q=80',
                'description' => 'Rings, bracelets, bangles, necklaces, chains, earrings, pendants and sets in gold-plated jewellery.',
                'children' => $jewellery,
            ],
            'gold-bars' => [
                'name' => 'Gold Bars',
                'image' => 'https://images.unsplash.com/photo-1602173574767-37ac01994b2a?w=700&q=80',
                'description' => 'Gold bars from 1 gram to 1 kg.',
                'children' => $goldBars,
            ],
            'silver-bars' => [
                'name' => 'Silver Bars',
                'image' => 'https://images.unsplash.com/photo-1590166223826-12dee1677420?w=700&q=80',
                'description' => 'Silver bars from 1 gram to 1 kg.',
                'children' => $bars,
            ],
        ];
    }

    /**
     * Create any missing groups and sub-categories. Safe to run repeatedly; never edits existing rows.
     * Pass group slugs to limit it to those groups (so a migration does not bring back anything the admin deleted elsewhere).
     *
     * @param  array<int, string>|null  $only
     */
    public static function sync(?array $only = null): void
    {
        $only ??= array_values(array_diff(array_keys(self::definition()), self::LATER_GROUPS));
        $order = (int) Category::max('sort_order');

        foreach (self::definition() as $slug => $group) {
            if ($only !== null && ! in_array($slug, $only, true)) {
                continue;
            }

            $parent = Category::whereNull('parent_id')->where('slug', $slug)->first()
                ?? Category::create([
                    'name' => $group['name'],
                    'slug' => $slug,
                    'description' => $group['description'],
                    'image' => $group['image'],
                    'sort_order' => ++$order,
                ]);

            $i = 0;
            foreach ($group['children'] as $childSlug => $childName) {
                Category::where('parent_id', $parent->id)->where('slug', $childSlug)->firstOr(
                    fn () => Category::create([
                        'parent_id' => $parent->id,
                        'name' => $childName,
                        'slug' => $childSlug,
                        'sort_order' => $i,
                    ])
                );
                $i++;
            }
        }
    }
}
