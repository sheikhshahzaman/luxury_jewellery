<?php

namespace App\Support\SeoCopy;

/**
 * Copy for the Gold-Plated Jewellery collection: the group page and its ten types.
 *
 * Gold-plated pieces have a thin layer of gold over another metal. They are a product collection, not a
 * precious-metal rate category, so nothing here quotes a price or links to the gold rate. Each type page has
 * its own paragraphs, questions and answers so no two pages share text.
 */
class GoldPlated
{
    public static function pages(): array
    {
        return ['gold-plated-jewellery' => self::group()] + self::types();
    }

    protected static function group(): array
    {
        return [
            'h1' => 'Gold-Plated Jewellery',
            'title' => 'Gold-Plated Jewellery in Islamabad | LAX Jewellers',
            'description' => 'Shop gold-plated jewellery from LAX Jewellers, Islamabad: rings, bracelets, bangles, necklaces, chains, earrings, pendants and jewellery sets.',
            'intro' => 'Discover gold-plated jewellery at LAX Jewellers in Islamabad: the warm look of gold in rings, bangles, necklaces, earrings, sets and more.',
            'body' => [
                'Gold-plated jewellery is one of the main parts of what we sell at LAX Jewellers. Each piece has a thin layer of gold over another metal, which gives the colour and shine of gold in designs that suit everyday wear, gifts and occasions. The collection covers rings, bracelets, bangles, necklaces, chains, earrings, pendants, jewellery sets, nose pins and anklets.',
                'It helps to know how plated jewellery differs from solid gold. Solid gold is gold all the way through, and its price follows the weight of gold and the day’s gold rate. A gold-plated piece is priced as a piece, with a price set by us and shown on its page, because the gold in the plating is a very small part of it. That is why gold-plated jewellery is a separate collection here and is not part of our gold rate pages.',
                'Plating is a surface layer, so a little care keeps it looking its best: keep pieces dry, put them on after perfume and lotion, and store them apart from other jewellery. LAX Jewellers is in F-7 Markaz, Islamabad, where you can see the pieces in person, or you can order online and choose how to pay at checkout.',
            ],
            'faqs' => [
                ['Which gold-plated jewellery does LAX Jewellers offer?', 'Gold-plated jewellery is one of our main collections, with rings, bracelets, bangles, necklaces, chains, earrings, pendants, jewellery sets, nose pins and anklets.'],
                ['What is gold-plated jewellery?', 'A gold-plated piece has a thin layer of gold applied over another metal. It looks like gold on the surface, but it is not gold all the way through.'],
                ['Is gold-plated jewellery priced by the gold rate?', 'No. Each gold-plated piece has a price set by LAX Jewellers and shown on its page. It does not follow the daily gold rate, which applies to solid gold jewellery and gold bars.'],
                ['How do I look after gold-plated jewellery?', 'Keep it dry, put it on after perfume and lotion, and store it in a soft pouch away from other pieces. Wipe it gently with a soft cloth after wearing.'],
                ['Where can I buy gold-plated jewellery in Islamabad?', 'LAX Jewellers is in F-7 Markaz, Islamabad. You can visit the store, or order gold-plated jewellery online from this page.'],
            ],
            'keywords' => ['Gold-Plated Jewellery', 'Gold Plated Jewellery in Islamabad', 'Gold Plated Jewellery in Pakistan', 'Buy Gold Plated Jewellery Online'],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    protected static function types(): array
    {
        $defs = [
            'rings' => [
                'h1' => 'Gold-Plated Rings', 'one' => 'ring', 'many' => 'rings',
                'styles' => 'plain bands, stacking rings, solitaire-style designs and adjustable rings',
                'worn' => 'Rings take the most knocks of any jewellery, because the hands touch water, soap and surfaces all day.',
                'care' => 'Take a plated ring off before washing your hands, cooking or exercising, and wipe it with a soft cloth afterwards.',
                'ask' => 'Which size should I choose for a gold-plated ring?',
                'answer' => 'Use the sizes listed on the product page. If you are between two sizes, the larger one is usually more comfortable, and you are welcome to try rings at our store in F-7 Markaz.',
            ],
            'bracelets' => [
                'h1' => 'Gold-Plated Bracelets', 'one' => 'bracelet', 'many' => 'bracelets',
                'styles' => 'chain bracelets, charm bracelets, cuffs and link designs',
                'worn' => 'A bracelet rubs against clothing and desks as you move, so its surface sees steady everyday contact.',
                'care' => 'Remove a plated bracelet before bathing or swimming, and store it flat or hanging so the links do not tangle or scratch.',
                'ask' => 'How do I choose the length of a gold-plated bracelet?',
                'answer' => 'Measure around your wrist and add a little for comfort. The product page lists the length or adjustable range, so you can match it to your wrist.',
            ],
            'bangles' => [
                'h1' => 'Gold-Plated Bangles', 'one' => 'bangle', 'many' => 'bangles',
                'styles' => 'plain bangles, kada styles, textured bangles and matching pairs',
                'worn' => 'Bangles are worn for celebrations and for every day, and they touch each other and the table as you move your hands.',
                'care' => 'Slip bangles on and off gently, avoid wearing them for heavy work, and keep each one in its own pouch so they do not rub together.',
                'ask' => 'Which bangle size should I order?',
                'answer' => 'Bangle sizes are chosen by the inner diameter. The product page lists the sizes available, and our team can help you pick one if you send us the measurement.',
            ],
            'necklaces' => [
                'h1' => 'Gold-Plated Necklaces', 'one' => 'necklace', 'many' => 'necklaces',
                'styles' => 'layered necklaces, chokers, collar styles and statement designs',
                'worn' => 'A necklace sits against skin and collars, so perfume, sweat and fabric all touch its surface.',
                'care' => 'Put a plated necklace on last, after perfume and cream, take it off before sleeping, and fasten the clasp before putting it away so the chain does not knot.',
                'ask' => 'What length of gold-plated necklace suits me?',
                'answer' => 'Shorter lengths sit near the collarbone and longer ones fall lower on the chest. Each product page lists the length of the design.',
            ],
            'chains' => [
                'h1' => 'Gold-Plated Chains', 'one' => 'chain', 'many' => 'chains',
                'styles' => 'rope, curb, figaro and box chains in different lengths and widths',
                'worn' => 'A chain moves constantly against the neck, so a fine link style is more delicate than a thick one.',
                'care' => 'Keep a plated chain dry, store it laid out or on a hook, and never pull it tight when you put it on or take it off.',
                'ask' => 'Can I wear a pendant on a gold-plated chain?',
                'answer' => 'Yes, as long as the pendant’s bail fits through the links. Lighter pendants suit finer chains. Our pendant collection lists the size of each design.',
            ],
            'earrings' => [
                'h1' => 'Gold-Plated Earrings', 'one' => 'pair of earrings', 'many' => 'earrings',
                'styles' => 'studs, hoops, jhumkas, drops and huggies',
                'worn' => 'Earrings sit close to hair, perfume and hairspray, which can dull a plated surface faster than you would expect.',
                'care' => 'Put plated earrings in after styling your hair, wipe the backs and posts after wearing, and keep each pair together in a small pouch.',
                'ask' => 'What kinds of gold-plated earrings are available?',
                'answer' => 'The range includes studs for daily wear, hoops, jhumkas for occasions, drops and huggie styles. Browse the page and use the price filter to narrow the list.',
            ],
            'pendants' => [
                'h1' => 'Gold-Plated Pendants', 'one' => 'pendant', 'many' => 'pendants',
                'styles' => 'initial pendants, floral designs, hearts, coins and teardrops',
                'worn' => 'A pendant hangs on the chest where clothing, perfume and sweat touch it, so a small amount of care goes a long way.',
                'care' => 'Wipe a plated pendant dry after wearing, keep it away from perfume, and hang or lay it flat rather than piling it with other pieces.',
                'ask' => 'Does a gold-plated pendant come with a chain?',
                'answer' => 'That depends on the design, and the product page says what is included. Our gold-plated chains collection has chains to match if you need one.',
            ],
            'sets' => [
                'h1' => 'Gold-Plated Jewellery Sets', 'one' => 'jewellery set', 'many' => 'jewellery sets',
                'styles' => 'necklace and earring sets, pendant sets and everyday matching sets',
                'worn' => 'A set is worn together for an occasion, so its pieces are best kept together and put on in the same order each time.',
                'care' => 'Keep every part of a plated set in one box with soft dividers, put it on after dressing, and wipe each piece before storing it.',
                'ask' => 'What comes in a gold-plated jewellery set?',
                'answer' => 'A set normally pairs a necklace or pendant with earrings, and some include a ring or bangle. The product page lists every piece in the set.',
            ],
            'nose-pins' => [
                'h1' => 'Gold-Plated Nose Pins', 'one' => 'nose pin', 'many' => 'nose pins',
                'styles' => 'stud, wire, floral and screw-style nose pins',
                'worn' => 'A nose pin is tiny and worn all day, so it needs gentle handling when it is put in or taken out.',
                'care' => 'Clean a plated nose pin with a soft dry cloth, keep it in a small box so it is not lost, and avoid pulling it out with force.',
                'ask' => 'How do I choose a gold-plated nose pin?',
                'answer' => 'Check the style and the fitting on the product page, whether stud, wire or screw. Choose the fitting you find most comfortable and secure.',
            ],
            'anklets' => [
                'h1' => 'Gold-Plated Anklets', 'one' => 'anklet', 'many' => 'anklets',
                'styles' => 'chain anklets, charm anklets, beaded styles and payal designs',
                'worn' => 'An anklet touches shoes, hems and the floor, so it picks up dust and scuffs faster than most jewellery.',
                'care' => 'Take a plated anklet off before washing or swimming, wipe it after wearing, and fasten the clasp when you store it so it does not tangle.',
                'ask' => 'What length of anklet should I pick?',
                'answer' => 'Measure around your ankle and allow a little room. The product page lists the length or the adjustable range for each design.',
            ],
        ];

        $pages = [];
        foreach ($defs as $slug => $d) {
            $pages["gold-plated-jewellery/{$slug}"] = [
                'h1' => $d['h1'],
                'title' => $d['h1'].' in Islamabad | LAX Jewellers',
                'description' => 'Shop '.strtolower($d['h1']).' at LAX Jewellers, Islamabad: '.$d['styles'].'. Order online or visit F-7 Markaz.',
                'intro' => 'Explore '.strtolower($d['h1']).' at LAX Jewellers, from '.$d['styles'].'. A thin layer of gold over another metal, with every price shown on the page.',
                'body' => [
                    'Our '.$d['h1'].' collection includes '.$d['styles'].'. Each design has a thin layer of gold over another metal, which gives the colour of gold at a price set per piece. The product page shows the price, and you can sort and filter the list to find a '.$d['one'].' that suits your budget and your occasion.',
                    $d['worn'].' '.$d['care'].' Because the gold is a surface layer, plated '.$d['many'].' are priced as pieces and not by the daily gold rate. You can see them in person at LAX Jewellers in F-7 Markaz, Islamabad, or order online.',
                ],
                'faqs' => [
                    ['Where can I buy gold-plated '.$d['many'].' in Islamabad?', 'LAX Jewellers is in F-7 Markaz, Islamabad. You can see gold-plated '.$d['many'].' in the store, or order online from this page.'],
                    ['What is the difference between gold-plated and solid gold '.$d['many'].'?', 'Solid gold '.$d['many'].' are gold all the way through. Gold-plated '.$d['many'].' have a thin gold layer over another metal, so they are priced as pieces rather than by the weight of gold.'],
                    ['How do I care for gold-plated '.$d['many'].'?', $d['care']],
                    ['Is the price of gold-plated '.$d['many'].' linked to the live gold rate?', 'No. Each gold-plated '.$d['one'].' has a price set by LAX Jewellers and shown on its page. The live gold rate applies to solid gold jewellery and gold bars.'],
                    [$d['ask'], $d['answer']],
                ],
                'keywords' => [$d['h1'], $d['h1'].' in Islamabad', 'Gold Plated '.ucfirst($d['many']).' in Pakistan'],
            ];
        }

        return $pages;
    }
}
