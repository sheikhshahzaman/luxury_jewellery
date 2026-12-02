<?php

namespace App\Support\SeoCopy;

/**
 * Copy for the fourteen bar pages (seven weights, gold and silver). Each weight has its own
 * paragraphs for each metal, and the titles, descriptions and FAQ questions carry the weight,
 * so nothing is shared between pages. {pkg}, {pkg_pct} and {pkg_qty} are filled in from the
 * packaging settings by Seo::fill().
 *
 * Nothing here quotes a price, a brand's specification or a certificate: the product pages hold
 * the weight and purity, and the day's rate comes from the Live Rates board.
 */
class Bars
{
    /** slug => [title label, h1 label, spoken size, grams text] */
    protected const SIZES = [
        '1-gram' => ['1 Gram', '1 Gram', '1 gram', '1 g'],
        '2-5-grams' => ['2.5 Gram', '2.5 Grams', '2.5 gram', '2.5 g'],
        '5-grams' => ['5 Gram', '5 Grams', '5 gram', '5 g'],
        '10-grams' => ['10 Gram', '10 Grams', '10 gram', '10 g'],
        '1-tola' => ['1 Tola', '1 Tola', '1 tola', 'about 11.66 g'],
        '10-tola' => ['10 Tola', '10 Tola', '10 tola', 'about 116.6 g'],
        '1-kg' => ['1 KG', '1 KG', '1 kg', '1,000 g'],
    ];

    public static function pages(): array
    {
        $pages = [];
        foreach (['gold', 'silver'] as $metal) {
            foreach (self::SIZES as $slug => $size) {
                $pages["{$metal}-bars/{$slug}"] = self::page($metal, $slug, $size);
            }
        }

        return $pages;
    }

    protected static function page(string $metal, string $slug, array $size): array
    {
        [$titleSize, $h1Size, $spoken, $grams] = $size;
        $Metal = ucfirst($metal);
        $gold = $metal === 'gold';

        $descriptions = [
            'gold' => [
                '1-gram' => 'Buy 1 gram gold bars at LAX Jewellers, Islamabad. Compare 24K gold bar options, check today’s gold rate and order online with weight and purity listed.',
                '2-5-grams' => 'Looking for 2.5 gram gold bars in Pakistan? See 24K options at LAX Jewellers, Islamabad, with weight, purity and today’s gold rate on each product page.',
                '5-grams' => 'Shop 5 gram gold bars at LAX Jewellers in Islamabad. 24K bars with weight and purity listed, priced from today’s gold rate and ready to order online.',
                '10-grams' => 'Buy 10 gram gold bars online from LAX Jewellers, Islamabad. See 24K bar options, today’s gold rate and the packaging charge before you place an order.',
                '1-tola' => 'Order 1 tola gold bars at LAX Jewellers in Islamabad. 24K bars of about 11.66 g with purity listed, and today’s gold rate per tola on every page.',
                '10-tola' => 'Buy 10 tola gold bars from LAX Jewellers, Islamabad. Bars of about 116.6 g, with the current gold rate, weight and purity shown before you order.',
                '1-kg' => 'See 1 kg gold bars at LAX Jewellers in Islamabad. Check weight, purity and today’s gold rate, then order online or visit F-7 Markaz to discuss it.',
            ],
            'silver' => [
                '1-gram' => 'Buy 1 gram silver bars at LAX Jewellers, Islamabad. See 999 silver bar options with weight and purity listed, and today’s silver rate on every page.',
                '2-5-grams' => 'Shop 2.5 gram silver bars in Pakistan at LAX Jewellers, Islamabad. Weight, purity and today’s silver rate are shown on each product page.',
                '5-grams' => 'Order 5 gram silver bars from LAX Jewellers in Islamabad. 999 silver with weight and purity listed, and a packaging charge shown before checkout.',
                '10-grams' => 'Buy 10 gram silver bars online from LAX Jewellers, Islamabad. Compare 999 silver bar options with today’s silver rate and weight on each page.',
                '1-tola' => 'Shop 1 tola silver bars at LAX Jewellers in Islamabad. Bars of about 11.66 g with purity listed, and today’s silver rate per tola on every page.',
                '10-tola' => 'Buy 10 tola silver bars from LAX Jewellers, Islamabad. Bars of about 116.6 g, with the day’s silver rate, weight and purity shown before you order.',
                '1-kg' => 'See 1 kg silver bars at LAX Jewellers in Islamabad. Check the weight, purity and today’s silver rate, then order online or call in at F-7 Markaz.',
            ],
        ];

        $first = [
            'gold' => [
                '1-gram' => 'The 1 gram bar is the smallest way to own gold in bar form. It is a common first purchase, a small gift, and a way to build up gold a little at a time.',
                '2-5-grams' => 'A 2.5 gram bar sits between the smallest bars and the 5 gram size. It suits people who want to add to what they own in small steps, without buying a full 5 grams at once.',
                '5-grams' => 'At 5 grams a gold bar is large enough to feel substantial, and still easy to store and give as a gift. It is a popular size for weddings and for regular saving.',
                '10-grams' => 'The 10 gram bar is one of the most widely traded small sizes. Gold in Pakistan is also quoted per 10 grams, so this bar is easy to compare against the rate.',
                '1-tola' => 'The tola is the traditional unit for gold in Pakistan, and one tola is about 11.66 grams. A 1 tola bar is the size many buyers have in mind when they ask for the day’s rate.',
                '10-tola' => 'A 10 tola gold bar weighs about 116.6 grams. It is a substantial purchase, usually made for saving, and it is kept in its sealed packaging until it is needed.',
                '1-kg' => 'A 1 kg bar is the largest size we list. It is bought by people moving a considerable amount into gold, and it is worth talking through in person before you decide.',
            ],
            'silver' => [
                '1-gram' => 'A 1 gram silver bar is a tiny, inexpensive piece of bullion. It is a gentle way to start, and it works as a small keepsake or a gift for someone beginning a collection.',
                '2-5-grams' => 'The 2.5 gram silver bar is a small step up from 1 gram. It is easy to hold, light to post, and a practical size for gifting at weddings and Eid.',
                '5-grams' => 'A 5 gram silver bar is a handy size for collectors who like to buy several at a time. At this weight a few bars quickly add up to a meaningful amount of silver.',
                '10-grams' => 'The 10 gram silver bar balances size and cost well. Silver is also quoted per 10 grams in many price lists, so it is simple to check against the day’s rate.',
                '1-tola' => 'One tola of silver is about 11.66 grams, the same traditional unit used for gold in Pakistan. The 1 tola silver bar is the size most local rate lists are written around.',
                '10-tola' => 'A 10 tola silver bar weighs about 116.6 grams. It is a larger piece of silver for people who prefer to hold a few heavier bars rather than many small ones.',
                '1-kg' => 'A 1 kg silver bar is our largest silver size. Because silver costs far less per gram than gold, a kilogram is within reach of many savers and collectors.',
            ],
        ];

        $second = [
            'gold' => [
                '1-gram' => 'A gold bar’s price follows the day’s gold rate and its weight, plus a premium; small bars carry a larger premium per gram because they cost more to make. Each page shows the weight, the 24K purity and the rate used. Bars also carry a packaging charge of {pkg}, shown separately in your cart.',
                '2-5-grams' => 'The price comes from today’s gold rate, multiplied by the 2.5 grams in the bar, with a premium added. The rate and the purity are shown on the product page. A packaging charge of {pkg} per bar is added separately, so you can always see what you pay for the bar and what you pay for the packaging.',
                '5-grams' => 'Pricing at this size is the gold rate for 5 grams plus a premium, and the product page shows the rate it uses. Gold bars also have a packaging charge of {pkg} each. If you buy {pkg_qty} or more gold bars, {pkg_pct}% comes off the packaging charge; the bar price itself is not discounted.',
                '10-grams' => 'The price of a 10 gram bar is ten times the per-gram gold rate plus a premium. The weight, purity and rate are on the page. Each bar has a {pkg} packaging charge, and with {pkg_qty} or more gold bars the packaging charge is reduced by {pkg_pct}%.',
                '1-tola' => 'A 1 tola bar is priced from the gold rate per tola, which we show on the page, plus a premium. The packaging charge of {pkg} is separate from the bar. Larger gold bars carry a smaller premium per gram than the tiny ones, which is worth keeping in mind when you compare sizes.',
                '10-tola' => 'The price is ten times the per-tola gold rate plus a premium, which is smaller per gram than on the little bars. Packaging is {pkg} per bar and is listed on its own line. If you want to see a bar of this size first, you can visit us in F-7 Markaz, Islamabad.',
                '1-kg' => 'The price is the gold rate for 1,000 grams plus a premium. The packaging charge of {pkg} is added separately. For a purchase of this size we suggest contacting us or visiting F-7 Markaz, Islamabad, so we can confirm stock, the day’s rate and payment details with you.',
            ],
            'silver' => [
                '1-gram' => 'Silver bars are priced from the day’s silver rate and the bar’s weight, with a premium added. For a 1 gram bar the premium is a large share of the price, because small bars are costly to make. The weight, purity and rate are on each page, and a {pkg} packaging charge is listed separately.',
                '2-5-grams' => 'The price is today’s silver rate for 2.5 grams plus a premium. We show the rate on the product page and keep the packaging charge of {pkg} on its own line, so the bar and the packaging are never mixed together.',
                '5-grams' => 'A 5 gram silver bar is priced from the silver rate, its weight and a premium. Weight and purity are on each page. Packaging adds {pkg} per bar, listed separately in the cart; the gold bar packaging offer does not apply to silver bars.',
                '10-grams' => 'Silver bars of 10 grams are priced at ten times the per-gram silver rate plus a premium. Packaging is {pkg} per bar. The rate used is shown on each product page so you can follow how the price is built.',
                '1-tola' => 'The 1 tola silver bar is priced from the silver rate per tola, shown on the page, plus a premium. The {pkg} packaging charge is separate. Compare the price per gram with the larger bars to see how the premium falls with size.',
                '10-tola' => 'The price is ten times the per-tola silver rate plus a premium that is smaller per gram than on small bars. A packaging charge of {pkg} applies per bar and is shown separately. You can ask about stock at our store in F-7 Markaz, Islamabad.',
                '1-kg' => 'A 1 kg silver bar is priced from the silver rate for 1,000 grams plus a premium. The packaging charge of {pkg} is listed on its own line. For a bar of this size, contact us or visit F-7 Markaz, Islamabad, to confirm stock and the day’s rate.',
            ],
        ];

        $faqs = $gold
            ? [
                ["Where can I buy {$spoken} gold bars in Islamabad?", "LAX Jewellers is in F-7 Markaz, Islamabad, and the {$spoken} gold bars on this page can also be ordered online."],
                ["How is the price of a {$spoken} gold bar calculated?", "It is the day’s gold rate for {$grams}, based on the rate shown on the product page, plus a premium. The packaging charge of {pkg} is added as a separate line."],
                ["What is the purity of a {$spoken} gold bar?", "The purity is listed on each product page. Our bars are listed as 24K gold, which is the purest standard used for bullion."],
                ["Is there an offer on {$spoken} gold bars?", "Buying {pkg_qty} or more gold bars, in any sizes, takes {pkg_pct}% off the packaging charge. The bar price itself is not discounted. See the Offers page for all current offers."],
                ["Does the price of a {$spoken} gold bar change with the gold rate?", "A {$spoken} bar priced on the live rate follows the gold rate saved on our Live Rates board. That rate is shown on the product page, and the bar’s price is worked out from it."],
            ]
            : [
                ["Where can I buy {$spoken} silver bars in Islamabad?", "At LAX Jewellers in F-7 Markaz, Islamabad, or online through this page."],
                ["How is the price of a {$spoken} silver bar calculated?", "It is the day’s silver rate for {$grams} plus a premium, with the packaging charge of {pkg} on its own line. The rate used is shown on each product page."],
                ["What is the purity of a {$spoken} silver bar?", "The purity is shown on each product page. Our silver bars are listed as 999 silver, which is the fineness commonly used for bullion."],
                ["Is there a packaging charge on {$spoken} silver bars?", "Yes. Every silver bar, including the {$spoken} size, has a packaging charge of {pkg}, shown separately from the bar’s price."],
            ];

        $keywords = $gold
            ? ["{$titleSize} Gold Bar Price in Pakistan", "Buy {$spoken} Gold Bar", 'Gold Bars in Islamabad', '24K Gold Bars', 'Gold Bullion']
            : ["{$titleSize} Silver Bar Price in Pakistan", "Buy {$spoken} Silver Bar", 'Silver Bars in Islamabad', 'Silver Bullion'];

        return [
            'h1' => "{$h1Size} {$Metal} Bars",
            'title' => "{$titleSize} {$Metal} Bar Price in Pakistan | LAX Jewellers",
            'description' => $descriptions[$metal][$slug],
            'intro' => $gold
                ? "Browse {$spoken} gold bars at LAX Jewellers in Islamabad. Weight, purity and the day’s gold rate are shown on every bar."
                : "Browse {$spoken} silver bars at LAX Jewellers in Islamabad. Weight, purity and the day’s silver rate are shown on every bar.",
            'body' => [$first[$metal][$slug], $second[$metal][$slug]],
            'faqs' => $faqs,
            'keywords' => $keywords,
        ];
    }
}
