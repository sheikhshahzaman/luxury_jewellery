<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductPricing;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Sample products for every menu category: 4-5 per jewellery category and 4 per bar size.
 *
 * Safe to run again (matched by slug). Most products use live-rate pricing (price worked out from
 * the Live Rates board, see ProductPricing) and a few use a fixed price. The starting prices come
 * from the sample metal prices below; none of them are real LAX Jewellers prices. The ARY-branded
 * bars are clearly labelled as unverified samples.
 *
 *   php artisan db:seed --class=SampleCatalogSeeder
 */
class SampleCatalogSeeder extends Seeder
{
    /** Sample metal prices (PKR per gram, close to the demo Live Rates board) used to work out illustrative prices. */
    private const GOLD_GRAM_24K = 37300;

    private const SILVER_GRAM_999 = 600;

    /** Unsplash photo ids (checked against Unsplash's own search results for the metal and piece). */
    private const IMAGES = [
        'gold.rings' => ['1622398925373-3f91b1e275f5', '1598560917807-1bae44bd2be8', '1631982690223-8aa4be0a2497', '1784822041171-13e87aebc1bf', '1611955167811-4711904bb9f8', '1769038936714-0c0ac933c379'],
        'gold.necklaces' => ['1783541507490-edb026e2a961', '1620656798579-1984d9e87df7', '1786052337650-9e1c0dd01f5e', '1780565336527-34922b59aa57', '1721103418312-b0057a8c31c2'],
        'gold.chains' => ['1771734065116-61e16b353ded', '1721807550979-6e662d370e92', '1611107683227-e9060eccd846', '1585711715631-1e6bf224f092', '1659708701940-e60893ef03d0'],
        'gold.earrings' => ['1671644730555-916aa8d8157f', '1758995115857-2de1eb6283d0', '1590166223826-12dee1677420', '1714733831162-0a6e849141be', '1693212793204-bcea856c75fe'],
        'gold.bracelets' => ['1602173574767-37ac01994b2a', '1777999802051-f6f0296e76af', '1778000000743-87e855360c51', '1708220040856-131e4f86a1aa', '1786052347285-3ad7f12c738f', '1777817117657-d2fa6aacef06'],
        'gold.bangles' => ['1758995116383-f51775896add', '1728381031272-ba3f537feadd', '1690175867343-2af70ea57537', '1679156272446-30738eb5c4e7', '1741071520904-37ef3c0fea09', '1768359666502-306694fa6fcf'],
        'gold.pendants' => ['1758995115560-59c10d6cc28f', '1758995115518-26f90aa61b97', '1685970731194-e27b477e87ba', '1569397288884-4d43d6738fbd', '1705326454924-f6777522b030', '1773929345739-94db8a4ccd0c'],
        'gold.sets' => ['1722410180687-b05b50922362', '1694062045776-f48d9b6de57e', '1727947074642-0bd47ef70b58', '1742627032795-1dfb552448ce', '1641290748359-1d944fc8359a', '1721807644561-9efcabee5c42'],
        'silver.rings' => ['1589674781759-c21c37956a44', '1550368566-f9cc32d7392d', '1620968867360-5cda83d2bffd', '1613945407943-59cd755fd69e', '1583937443566-6fe1a1c6e400', '1565206077209-0e7e57b6c152'],
        'silver.necklaces' => ['1676329945867-01c9975aa9d1', '1588444968576-f8fe92ce56fd', '1676329947145-99145926d3eb', '1636103952204-0b738c225264', '1625627796701-e3c0911b89f3', '1585053736987-f817dc225fc5'],
        'silver.chains' => ['1605884878538-6468614df578', '1761297920433-445c827868d2', '1669303276837-b85ac024b617', '1738676455625-6cceb703c695', '1696533700445-9cc60ac4a651'],
        'silver.earrings' => ['1535632787350-4e68ef0ac584', '1713004539634-a6694a83f3d9', '1693212793204-bcea856c75fe', '1632974754836-5aec43c7e3de', '1665159882377-385d68d2bdff'],
        'silver.bracelets' => ['1676291055501-286c48bb186f', '1676120963306-8969fa6a810e', '1761222101900-9c9e34fac2ce', '1676303679145-8679f5ceeb16', '1676296227404-9a7c32bb826d', '1676301086269-e29839fbd6f6'],
        'silver.bangles' => ['1786340949739-876debb5c535', '1786340949685-6164a106b0e6', '1573408301185-9146fe634ad0', '1787769499628-cc33a6c79ad9', '1626784214765-754de4c5a77b'],
        'silver.pendants' => ['1589128777073-263566ae5e4d', '1598560917505-59a3ad559071', '1585506172580-9564a524231f', '1623449634301-5ef15c0ad98e', '1547738238-5ddb16bef15f', '1762337383928-ed5e352977d2'],
        'silver.sets' => ['1739194806935-3b4c66aee282', '1739194840257-0035eaafc61e', '1789206468589-17004622351b', '1770722272510-ef28c6f57541', '1744822220368-c380740bfc7f'],
        'gold.nose-pins' => ['1787831397676-442447671555', '1787831398108-1dca903153dd', '1710301443142-b9a3883a8b59', '1725477830971-dc793c21258e', '1760080839074-07e553b0565e'],
        'silver.nose-pins' => ['1604979037657-8806e4ec0b90', '1735954221100-1cb3447a3396', '1702034802346-1837090e3b30', '1785559628246-d1530927c2ab', '1710301443142-b9a3883a8b59'],
        'gold.anklets' => ['1744722091259-ed1cf11ac97f', '1774978237834-237b7aa7bd6c', '1764420068424-9f28e8df9ca5', '1760163287823-8786a65fd269', '1758995115643-1e8348bfde39'],
        'silver.anklets' => ['1635770607507-beb7d7972491', '1548790176-f46bb4d5ef7f', '1651395835317-d2868e8ebcac', '1676303679145-8679f5ceeb16', '1774978237834-237b7aa7bd6c'],
        'gold.bars' => ['1610375461246-83df859d849d', '1761747874830-136049dc2061', '1762463176319-8416bf1e6a8e', '1762463176312-1757d5125c85', '1610375461369-d613b564f4c4', '1624365169364-0640dd10e180', '1762463176350-baed663b310c', '1718752773283-de1f92513671'],
        'silver.bars' => ['1707783764111-502472d31ace', '1720637594911-fb18f28eb913', '1641324115253-f66c552336cb', '1641324114778-3234111fe705', '1769676391627-0e33d5ac8682', '1621862623900-832ef4dd24aa'],
    ];

    /**
     * Jewellery types: styles (name, one-line description), approximate weights in grams
     * per metal, and the size choice the shopper makes (if any).
     */
    private function types(): array
    {
        return [
            'rings' => [
                'code' => 'RNG', 'size_label' => 'Ring size', 'sizes' => ['6', '7', '8', '9', '10', '11'],
                'styles' => [
                    ['Classic Band Ring', 'A smooth, comfort-fit band with a high polish, made for everyday wear.'],
                    ['Solitaire Style Ring', 'A slim shank with a raised centre setting: simple, elegant and light on the hand.'],
                    ['Signet Ring', 'A broad flat-top signet with softly rounded shoulders.'],
                    ['Twisted Band Ring', 'Two strands twisted into one band for a textured, rope-like finish.'],
                    ['Eternity Style Ring', 'A continuous channel of small polished beads around the whole band.'],
                ],
                'gold' => [4.2, 3.6, 6.8, 5.1, 3.2], 'silver' => [3.5, 3.0, 6.0, 4.4, 2.8],
            ],
            'necklaces' => [
                'code' => 'NCK', 'size_label' => 'Length', 'sizes' => ['16 in', '18 in', '20 in'],
                'styles' => [
                    ['Floral Necklace', 'A delicate floral motif set on a fine link chain.'],
                    ['Layered Necklace', 'Two fine chains of different lengths joined at one clasp for an easy layered look.'],
                    ['Choker Necklace', 'A close-fitting choker with an adjustable extender.'],
                    ['Beaded Necklace', 'Small polished beads strung evenly along a secure link chain.'],
                    ['Classic Collar Necklace', 'A flat, graduated collar that sits neatly at the collarbone.'],
                ],
                'gold' => [18.5, 14.2, 20.8, 12.6, 24.0], 'silver' => [16.0, 12.0, 18.0, 14.0, 20.0],
            ],
            'chains' => [
                'code' => 'CHN', 'size_label' => 'Length', 'sizes' => ['18 in', '20 in', '22 in', '24 in'],
                'styles' => [
                    ['Rope Chain', 'Tightly twisted links that catch the light from every angle.'],
                    ['Curb Chain', 'Flat, interlocking links that lie smoothly against the skin.'],
                    ['Figaro Chain', 'A repeating pattern of short and long links, a long-time favourite.'],
                    ['Box Chain', 'Square links joined into a smooth, sturdy chain that resists kinking.'],
                    ['Snake Chain', 'Fine, tightly joined scales for a sleek, flexible drape.'],
                ],
                'gold' => [10.5, 8.2, 12.8, 6.4, 9.6], 'silver' => [14.0, 12.0, 16.0, 10.0, 13.0],
            ],
            'earrings' => [
                'code' => 'EAR', 'size_label' => null, 'sizes' => [],
                'styles' => [
                    ['Stud Earrings', 'Simple round studs with secure butterfly backs.'],
                    ['Hoop Earrings', 'Medium hoops with a hinged closure; light enough for all-day wear.'],
                    ['Jhumka Earrings', 'Traditional dome jhumkas with a gently scalloped edge.'],
                    ['Drop Earrings', 'A slim drop that moves softly with you.'],
                    ['Huggie Earrings', 'Small hinged huggies that sit close to the lobe.'],
                ],
                'gold' => [2.8, 3.6, 7.4, 4.2, 2.2], 'silver' => [2.4, 3.2, 6.0, 3.6, 2.0],
            ],
            'bracelets' => [
                'code' => 'BRC', 'size_label' => 'Wrist size', 'sizes' => ['S', 'M', 'L'],
                'styles' => [
                    ['Chain Bracelet', 'A classic link bracelet with a lobster clasp.'],
                    ['Charm Bracelet', 'A fine chain with a small charm and an adjustable fit.'],
                    ['Cuff Bracelet', 'An open cuff with a smooth polished face.'],
                    ['Link Bracelet', 'Chunky oval links for a bolder everyday look.'],
                    ['Beaded Bracelet', 'Polished beads on a flexible, secure chain.'],
                ],
                'gold' => [9.2, 7.5, 14.0, 11.2, 8.4], 'silver' => [12.0, 9.0, 16.0, 13.0, 10.0],
            ],
            'bangles' => [
                'code' => 'BNG', 'size_label' => 'Bangle size', 'sizes' => ['2.4', '2.6', '2.8', '2.10'],
                'styles' => [
                    ['Plain Bangle', 'A slim, smooth bangle with a mirror finish.'],
                    ['Kada Bangle', 'A heavier kada with a broad, rounded profile.'],
                    ['Textured Bangle', 'A hand-finished diamond-cut texture along the full band.'],
                    ['Filigree Bangle', 'Fine open-work patterns in a light, airy bangle.'],
                    ['Pair of Bangles', 'Two matching bangles, sold as a pair.'],
                ],
                'gold' => [14.0, 22.0, 16.5, 18.2, 28.0], 'silver' => [20.0, 34.0, 24.0, 26.0, 40.0],
            ],
            'pendants' => [
                'code' => 'PND', 'size_label' => null, 'sizes' => [],
                'styles' => [
                    ['Initial Pendant', 'A neat block-letter initial; chain sold separately.'],
                    ['Floral Pendant', 'A small open flower with softly rounded petals; chain sold separately.'],
                    ['Heart Pendant', 'A smooth, slightly domed heart; chain sold separately.'],
                    ['Coin Pendant', 'A round coin-style disc with a fine rope edge; chain sold separately.'],
                    ['Teardrop Pendant', 'A simple polished teardrop that hangs cleanly; chain sold separately.'],
                ],
                'gold' => [2.6, 3.2, 2.4, 4.0, 2.1], 'silver' => [3.0, 3.6, 2.8, 4.4, 2.5],
            ],
            'sets' => [
                'code' => 'SET', 'size_label' => null, 'sizes' => [],
                'styles' => [
                    ['Bridal Set', 'A matching necklace and earrings for weddings and big occasions.'],
                    ['Necklace and Earring Set', 'A coordinated necklace and earrings, packed together in one box.'],
                    ['Pendant Set', 'A pendant with its chain and matching studs.'],
                    ['Everyday Set', 'A light chain and studs made to be worn together daily.'],
                    ['Heritage Set (5 Tola)', 'A full heritage set of necklace, earrings and bangles, 5 tola in all, made for weddings.', [5, 'tola']],
                ],
                'gold' => [32.0, 26.5, 12.0, 15.5, 40.0], 'silver' => [38.0, 30.0, 16.0, 20.0, 46.0],
            ],
            'nose-pins' => [
                'code' => 'NSP', 'size_label' => null, 'sizes' => [],
                'styles' => [
                    ['Stud Nose Pin', 'A tiny round stud with a straight post and a flat back.'],
                    ['Wire Nose Pin', 'A fine curved wire that sits snugly without a back.'],
                    ['Floral Nose Pin', 'A small open flower on a slim post.'],
                    ['Screw Nose Pin', 'A twisted screw-style post that stays put through the day.'],
                    ['Clip-on Nose Pin', 'A light clip-on style for a pierced-free look.'],
                ],
                'gold' => [0.6, 0.5, 0.9, 0.7, 0.8], 'silver' => [0.9, 0.8, 1.2, 1.0, 1.1],
            ],
            'anklets' => [
                'code' => 'ANK', 'size_label' => 'Length', 'sizes' => ['9 in', '10 in', '11 in'],
                'styles' => [
                    ['Chain Anklet', 'A fine link chain with a lobster clasp and a small extender.'],
                    ['Charm Anklet', 'A light chain with one small charm.'],
                    ['Beaded Anklet', 'Polished beads on a secure chain.'],
                    ['Payal Anklet', 'A traditional payal with small bells that chime softly.'],
                    ['Layered Anklet', 'Two chains joined at the clasp for a layered look.'],
                ],
                'gold' => [8.5, 7.0, 9.5, 12.0, 10.0], 'silver' => [14.0, 12.0, 16.0, 22.0, 18.0],
            ],
        ];
    }

    /** How many sample products each jewellery category gets (4 or 5). */
    private const COUNTS = [
        'gold' => ['rings' => 5, 'necklaces' => 4, 'chains' => 5, 'earrings' => 5, 'bracelets' => 4, 'bangles' => 5, 'pendants' => 4, 'sets' => 5, 'nose-pins' => 4, 'anklets' => 4],
        'silver' => ['rings' => 4, 'necklaces' => 5, 'chains' => 4, 'earrings' => 5, 'bracelets' => 5, 'bangles' => 4, 'pendants' => 5, 'sets' => 4, 'nose-pins' => 4, 'anklets' => 5],
    ];

    /** Bar sizes: category slug => [weight, unit]. */
    private const BAR_SIZES = [
        '1-gram' => [1, 'gram'], '2-5-grams' => [2.5, 'gram'], '5-grams' => [5, 'gram'], '10-grams' => [10, 'gram'],
        '1-tola' => [1, 'tola'], '10-tola' => [10, 'tola'], '1-kg' => [1, 'kg'],
    ];

    /** Sample making + wastage % for live-rate jewellery (silver is worked more, so it carries more). */
    private const MAKING = ['gold' => [8, 4], 'silver' => [40, 20]];

    /** Products to feature on the home page. */
    private const FEATURED = ['gold.rings.0', 'gold.necklaces.0', 'gold.earrings.0', 'gold.bangles.0', 'silver.rings.0', 'silver.necklaces.0'];

    private const TAGS = [
        'gold.rings.0' => 'Bestseller', 'silver.rings.0' => 'Bestseller', 'gold.necklaces.1' => 'New',
        'gold.bangles.0' => 'Limited', 'silver.bracelets.2' => 'New', 'gold.sets.0' => 'Bestseller',
    ];

    public function run(): void
    {
        $this->seed();
    }

    /** @return Collection<int, Product> */
    public function seed(): Collection
    {
        $products = collect();

        foreach (['gold' => 'gold-jewellery', 'silver' => 'silver-jewellery'] as $metal => $groupSlug) {
            $group = Category::whereNull('parent_id')->where('slug', $groupSlug)->firstOrFail();
            foreach ($this->types() as $type => $spec) {
                $category = $group->children()->where('slug', $type)->firstOrFail();
                for ($i = 0; $i < self::COUNTS[$metal][$type]; $i++) {
                    $products->push($this->jewellery($metal, $type, $spec, $i, $category));
                }
            }
        }

        foreach (['gold' => 'gold-bars', 'silver' => 'silver-bars'] as $metal => $groupSlug) {
            $group = Category::whereNull('parent_id')->where('slug', $groupSlug)->firstOrFail();
            foreach (self::BAR_SIZES as $slug => [$weight, $unit]) {
                $category = $group->children()->where('slug', $slug)->firstOrFail();
                foreach ($this->bars($metal, $category, (float) $weight, $unit) as $product) {
                    $products->push($product);
                }
            }
        }

        return $products;
    }

    private function jewellery(string $metal, string $type, array $spec, int $i, Category $category): Product
    {
        [$style, $blurb] = $spec['styles'][$i];
        $grams = $spec[$metal][$i];
        // A style can fix its own weight and unit (the 5 tola gold set), for gold only.
        [$weight, $weightUnit] = $metal === 'gold' && isset($spec['styles'][$i][2]) ? $spec['styles'][$i][2] : [$grams, 'gram'];
        $grams = ProductPricing::weightInGrams($weight, $weightUnit);

        if ($metal === 'gold') {
            $purity = ['22K', '21K', '18K', '22K', '21K'][$i];
            $karat = (int) $purity;
            $label = "{$purity} Gold";
            $price = round($grams * self::GOLD_GRAM_24K * ($karat / 24) * 1.12, -2); // + making charges
        } else {
            $purity = '925';
            $label = '925 Sterling Silver';
            $price = round($grams * self::SILVER_GRAM_999 * 0.925 * 1.6, -1); // + making charges
        }

        $key = "{$metal}.{$type}.{$i}";
        $name = "{$label} {$style}";
        $metalName = ucfirst($metal);
        $weightText = $weightUnit === 'tola'
            ? rtrim(rtrim(number_format($weight, 3), '0'), '.').' tola (about '.rtrim(rtrim(number_format($grams, 1), '0'), '.').' g)'
            : rtrim(rtrim(number_format($grams, 1), '0'), '.').' g';

        // Most pieces follow the live rate; every third piece is a fixed-price (sale) example.
        $fixed = $i % 4 === 2;
        [$making, $wastage] = self::MAKING[$metal];

        return $this->save([
            'category_id' => $category->id,
            'name' => $name,
            'sku' => 'LAX-'.strtoupper($metal[0])."-{$spec['code']}-".str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
            'metal' => $metalName,
            'purity' => $purity,
            'weight' => $weight,
            'weight_unit' => $weightUnit,
            'description' => "{$blurb} Made in {$purity} {$metalName}, approximately {$weightText}.",
            'details' => "Specifications\n· Metal: {$metalName}\n· Purity: {$purity}\n· Weight: approx. {$weightText}\n\nCare\n· Store in the provided pouch, away from moisture\n· Wipe with a soft, dry cloth",
            'pricing_method' => $fixed ? 'fixed' : 'live',
            // Silver jewellery has no separate making or wastage: its mark-up is its premium (Admin - Metal pricing).
            'making_percent' => ($fixed || $metal === 'silver') ? 0 : $making,
            'wastage_percent' => ($fixed || $metal === 'silver') ? 0 : $wastage,
            'premium_percent' => 0,
            ...(! $fixed && $metal === 'silver' ? ['premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => $making + $wastage] : []),
            'price' => $price, // fixed price; for live pieces a starting value until the rates board sets it
            'sale_price' => $fixed ? round($price * 0.92, $metal === 'gold' ? -2 : -1) : null,
            'tag' => self::TAGS[$key] ?? null,
            'is_featured' => in_array($key, self::FEATURED, true),
            'size_options' => $spec['sizes'] ?: null,
            'size_label' => $spec['size_label'],
        ], "{$metal}.{$type}", $i);
    }

    /**
     * Four products per bar size: an ARY-branded placeholder plus three of the store's own.
     * All follow the live rate, with a premium % that is higher for small bars.
     *
     * @return array<int, Product>
     */
    private function bars(string $metal, Category $category, float $weight, string $unit): array
    {
        $metalName = ucfirst($metal);
        $purity = $metal === 'gold' ? '24K (999.9)' : '999';
        $perGram = $metal === 'gold' ? self::GOLD_GRAM_24K : self::SILVER_GRAM_999;
        $grams = $weight * ProductPricing::gramsPerUnit($unit);
        $smallBar = $grams <= 10;
        $size = $category->name;
        $code = strtoupper($metal[0]).'B-'.strtoupper($category->slug);

        $number = rtrim(rtrim(number_format($weight, 3), '0'), '.');
        $weightText = match ($unit) {
            'tola' => "{$number} tola (1 tola = ".config('rates.grams_per_tola').' g)',
            'kg' => "{$number} kg",
            default => "{$number} g",
        };

        $note = $metal === 'gold'
            ? 'Sample listing for an ARY-branded gold bar. Weight, purity and price are placeholder values that have not been verified with ARY'
            : 'Placeholder listing for an ARY-branded silver bar. We could not verify that ARY offers silver bars, so every value here is a placeholder';
        if ($metal === 'gold' && $category->slug === '1-kg') {
            $note = 'Placeholder listing for an ARY-branded 1 kg gold bar. We could not verify that ARY offers this size, so every value here is a placeholder';
        }

        // name, sku suffix, extra premium % on top of the size premium, tag, description
        $variants = [
            ['ARY '.$metalName." Bar {$size}", 'ARY', 0, 'Sample', "{$note}. The photo is an illustrative stock image, not an official ARY product image. Confirm availability, specifications and the current price with the seller before ordering."],
            ["{$metalName} Bar {$size} with Assay Card", 'AC', 0, null, "A {$size} {$purity} {$metalName} bar sealed in tamper-evident packaging with its assay card."],
            ["{$metalName} Minted Bar {$size}", 'MB', 1, null, "A minted {$size} {$purity} {$metalName} bar with a crisp finish and a stamped weight and purity."],
            ["{$metalName} Bar {$size} Gift Box", 'GB', 3, null, "A {$size} {$purity} {$metalName} bar presented in a gift box, ready for weddings and special occasions."],
        ];

        $products = [];
        foreach ($variants as $i => [$name, $suffix, $extra, $tag, $blurb]) {
            $premium = ($smallBar ? 6 : 2) + $extra;
            $price = round($grams * $perGram * (1 + $premium / 100), $metal === 'gold' ? -2 : -1);
            $sample = $suffix === 'ARY' ? "\n\nSample data\n· The weight, purity and price above are placeholders, not official ARY figures\n· The photo is an illustrative stock image" : '';

            $products[] = $this->save([
                'category_id' => $category->id,
                'name' => $name,
                'sku' => "LAX-{$code}-{$suffix}",
                'metal' => $metalName,
                'purity' => $purity,
                'weight' => $weight,
                'weight_unit' => $unit,
                'description' => $blurb,
                'details' => "Specifications\n· Metal: {$metalName}\n· Purity: {$purity}\n· Weight: {$weightText}\n\nHandling\n· Keep in the original sealed packaging\n· Handle by the edges and avoid touching the faces".$sample,
                'pricing_method' => 'live',
                'making_percent' => 0,
                'wastage_percent' => 0,
                'premium_percent' => 0,
                'premium_mode' => 'custom', 'premium_type' => 'percent', 'premium_value' => $premium,
                'price' => $price,
                'sale_price' => null,
                'tag' => $tag,
                'is_featured' => false,
                'size_options' => null,
                'size_label' => null,
            ], "{$metal}.bars", crc32($category->slug) % 8 + $i);
        }

        return $products;
    }
    /** Create or update one product (matched by slug) with its photo and two extra gallery photos. */
    private function save(array $data, string $imageKey, int $imageIndex): Product
    {
        $pool = self::IMAGES[$imageKey];
        $photo = fn (int $n) => 'https://images.unsplash.com/photo-'.$pool[$n % count($pool)].'?w=800&q=80';
        $slug = str($data['name'])->slug()->toString();

        // A real ARY bar (the migration that adds them, or an admin edit) is never replaced by sample data.
        $existing = Product::where('slug', $slug)->first();
        if ($existing && str_starts_with($slug, 'ary-') && $existing->tag !== 'Sample') {
            return $existing;
        }

        $product = Product::updateOrCreate(['slug' => $slug], $data + [
            'stock' => 3 + (crc32($slug) % 28),
            'image' => $photo($imageIndex),
            'is_active' => true,
        ]);

        $product->images()->delete();
        foreach ([1, 2] as $order => $offset) {
            $product->images()->create(['path' => $photo($imageIndex + $offset), 'sort_order' => $order]);
        }

        return $product;
    }
}
