<?php

namespace App\Support\SeoCopy;

/**
 * Meta titles/descriptions, intros, articles and FAQs for the ten jewellery types, written
 * separately for gold and silver so no two pages share a paragraph. Facts used here are the
 * store's own: karats and fineness are the standard definitions, weights and lengths are
 * those listed on the product pages, and pricing is described the way the store works
 * (live-rate or fixed price, set per product).
 *
 * Tokens: {pkg} {pkg_pct} {pkg_qty} are filled in by Seo::fill().
 */
class Jewellery
{
    public static function pages(): array
    {
        return self::gold() + self::silver();
    }

    protected static function gold(): array
    {
        return [
            'gold-jewellery/rings' => [
                'h1' => 'Gold Rings',
                'title' => 'Gold Rings in Islamabad | LAX Jewellers',
                'description' => 'Shop gold rings at LAX Jewellers in Islamabad: bands, signet and twisted rings in 22K, 21K and 18K gold, with weight and purity on every page.',
                'intro' => 'Explore beautifully crafted gold rings at LAX Jewellers. Discover elegant designs in different styles and gold purities, with options for every occasion.',
                'body' => [
                    'Our gold rings run from slim bands to broad signets, with twisted and eternity-style designs in between. Every ring page lists the purity, the weight in grams and the sizes on offer, so you can compare one ring with another on the same terms instead of guessing from a photo.',
                    'Purity changes both the look and the wear. A 22K ring has the deep yellow colour people expect for weddings and gifts, while 21K and 18K rings are a little harder and keep their shape better when worn every day. A heavier ring costs more because its price follows the weight of gold in it, plus the making charge. If you are unsure of your size, visit us in F-7 Markaz, Islamabad, or write to us before you order.',
                ],
                'faqs' => [
                    ['Where can I buy gold rings in Islamabad?', 'LAX Jewellers is in F-7 Markaz, Islamabad. You can see the collection in person, or order any ring on this page online.'],
                    ['What gold purities are available for gold rings?', 'Our rings are listed in 22K, 21K and 18K gold. The purity and the weight are shown on each product page.'],
                    ['How is the price of a gold ring calculated?', 'A ring priced on the live rate takes the day’s gold rate per gram, multiplies it by the ring’s weight and purity, then adds making and wastage charges. A fixed-price ring simply has a set price. The product page tells you which applies.'],
                    ['Does gold ring pricing change with live gold rates?', 'For rings priced on the live rate, yes. The price follows the gold rate saved on our Live Rates board, which is also shown on the product page. Fixed-price rings do not change with the rate.'],
                    ['Can I find different gold ring designs at LAX Jewellers?', 'Yes. The range includes plain bands, solitaire-style, signet, twisted and eternity-style rings. The sort and price filters help you narrow the list.'],
                ],
                'keywords' => ['Gold Rings', 'Gold Ring Shop in Pakistan', 'Gold Rings in Islamabad', 'Buy Gold Rings in Pakistan', 'Gold Jewellery Shop in Islamabad'],
            ],
            'gold-jewellery/necklaces' => [
                'h1' => 'Gold Necklaces',
                'title' => 'Gold Necklaces in Pakistan | LAX Jewellers',
                'description' => 'Buy gold necklaces online from LAX Jewellers, Islamabad. Floral, layered, choker and collar necklaces in 22K, 21K and 18K gold, weights listed.',
                'intro' => 'Find gold necklaces at LAX Jewellers, from light layered chains to a statement collar. Each piece lists its karat and weight, so choosing is simple.',
                'body' => [
                    'The collection includes floral necklaces, layered designs, chokers, beaded styles and flat collars. Lighter necklaces suit daily wear and office outfits, while heavier ones are made for weddings and family occasions. Where a necklace comes in more than one length, the options are listed on its page.',
                    'A necklace sits close to the skin, so it is worth checking the clasp, the length and the weight before you decide. The weight in grams tells you how much gold you are buying and the karat tells you how pure it is; we show both on every page, along with today’s gold rate for comparison. For help with fit, visit LAX Jewellers in F-7 Markaz, Islamabad.',
                ],
                'faqs' => [
                    ['Which necklace length should I choose?', 'Most of our necklaces list lengths such as 16, 18 and 20 inches. A 16 inch length sits near the collarbone and 20 inches falls lower on the chest. The product page shows what is available for each design.'],
                    ['Are gold necklaces available in 22K?', 'Yes. Many of our gold necklaces are 22K, and some designs come in 21K or 18K. The karat is written on every product page.'],
                    ['How is the price of a gold necklace worked out?', 'Necklaces on the live rate are priced from the day’s gold rate, the weight in grams, the purity and the making charge. Fixed-price necklaces carry a set price instead.'],
                    ['Can I order a gold necklace online from LAX Jewellers?', 'Yes. Add it to your cart, choose a payment option at checkout and we will confirm your order. You are also welcome to visit our store in F-7 Markaz, Islamabad.'],
                ],
                'keywords' => ['Gold Necklaces', 'Buy Gold Necklace in Pakistan', 'Gold Necklace Designs', 'Gold Jewellery Shop in Islamabad'],
            ],
            'gold-jewellery/chains' => [
                'h1' => 'Gold Chains',
                'title' => 'Gold Chains in Islamabad | LAX Jewellers',
                'description' => 'Browse gold chains at LAX Jewellers in Islamabad. Rope, curb, figaro, box and snake chains in 22K, 21K and 18K gold, with length and weight listed.',
                'intro' => 'Discover gold chains at LAX Jewellers in rope, curb, figaro, box and snake styles. Every chain lists its karat, length options and weight.',
                'body' => [
                    'A chain is judged by its link style, its length and its weight. Rope chains catch the light from every angle, curb chains lie flat against the skin, figaro chains alternate short and long links, box chains are smooth and hard to kink, and snake chains drape like fabric. Pick the style that suits how you will wear it, alone or with a pendant.',
                    'Weight matters more with chains than with most jewellery, because a longer or thicker chain holds noticeably more gold. We list the weight in grams and the length choices on each page. Chains in 22K gold are the traditional choice, while 21K and 18K versions are firmer and can suit everyday use. Our store in F-7 Markaz, Islamabad, can also help you match a chain to a pendant.',
                ],
                'faqs' => [
                    ['What is the difference between a rope chain and a curb chain?', 'A rope chain is made of twisted links that give it a textured, sparkling surface. A curb chain has flat, interlocking links that sit smoothly against the neck.'],
                    ['What lengths do gold chains come in?', 'Our chains typically list lengths from 18 to 24 inches. The available lengths are shown on each product page.'],
                    ['How heavy are the gold chains?', 'It varies by style and length. Each page gives the exact weight in grams, so you know what you are paying for.'],
                    ['Will my gold chain price change with the gold rate?', 'If the chain is priced on the live rate, yes. It follows the gold rate saved on our Live Rates board. A fixed-price chain keeps its set price.'],
                    ['Can I wear a gold chain with a pendant?', 'Yes. Many pendants at LAX Jewellers are sold separately from chains, and a medium-weight chain such as a box or curb chain carries a pendant well.'],
                ],
                'keywords' => ['Gold Chains', 'Gold Chain Shop in Pakistan', 'Gold Chains in Islamabad', 'Buy Gold Chain Online'],
            ],
            'gold-jewellery/earrings' => [
                'h1' => 'Gold Earrings',
                'title' => 'Gold Earrings in Islamabad | LAX Jewellers',
                'description' => 'Shop gold earrings at LAX Jewellers in Islamabad. Studs, hoops, jhumkas, drops and huggies in 22K, 21K and 18K gold, with weights on every page.',
                'intro' => 'See gold earrings at LAX Jewellers, from simple studs to traditional jhumkas. Purity and weight are listed for every pair.',
                'body' => [
                    'Earrings are the easiest piece to wear every day, and the range reflects that. Studs and huggies are light and quiet, hoops sit between casual and dressy, drops move gently with you, and jhumkas bring the traditional look that suits weddings and festive dinners.',
                    'Because earrings are sold as pairs, the weight we list is for the pair. Lighter pairs are comfortable for long wear, and the karat decides how soft or firm the gold is. If you are buying as a gift, look at the stud and huggie styles first, since they suit most people. You can see the pairs in person at LAX Jewellers, F-7 Markaz, Islamabad.',
                ],
                'faqs' => [
                    ['Which gold earrings are best for daily wear?', 'Studs and huggies are the lightest and easiest to wear through the day. Small hoops are a good step up when you want something a little more noticeable.'],
                    ['Is the listed weight for one earring or the pair?', 'Earrings are sold as pairs, and the weight shown is for the pair.'],
                    ['Do you have traditional jhumka earrings in gold?', 'Yes. Gold jhumkas with a dome shape and a scalloped edge are part of the range. They are usually heavier than studs, and the weight is on each page.'],
                    ['What purity are your gold earrings?', 'They are listed in 22K, 21K or 18K gold. The purity appears on the product page next to the weight.'],
                ],
                'keywords' => ['Gold Earrings', 'Gold Earrings in Islamabad', 'Buy Gold Earrings in Pakistan', 'Gold Jhumka Earrings'],
            ],
            'gold-jewellery/bracelets' => [
                'h1' => 'Gold Bracelets',
                'title' => 'Gold Bracelets in Pakistan | LAX Jewellers',
                'description' => 'Buy gold bracelets from LAX Jewellers, Islamabad. Chain, charm, cuff and link bracelets in 22K, 21K and 18K gold, with sizes and weights listed.',
                'intro' => 'Explore gold bracelets at LAX Jewellers, from fine chain styles to a solid cuff. Size, karat and weight are shown for each one.',
                'body' => [
                    'Our gold bracelets include chain bracelets with a lobster clasp, charm bracelets, open cuffs and chunkier link styles. A fine chain is easy to layer with a watch, while a cuff or link bracelet works well on its own.',
                    'Fit is the main thing to check. Most bracelets list small, medium and large sizes, and a cuff is usually adjustable by a little. Measure your wrist with a strip of paper if you are ordering online, or try a few on at our store in F-7 Markaz, Islamabad. The weight and purity on each page let you compare designs fairly.',
                ],
                'faqs' => [
                    ['How do I choose a bracelet size?', 'Measure your wrist with a strip of paper and add a little room for comfort. Our bracelets list small, medium and large options on the product page.'],
                    ['What is the difference between a gold cuff and a chain bracelet?', 'A cuff is a solid open band that slips onto the wrist, while a chain bracelet is made of links and closes with a clasp. Cuffs are usually heavier.'],
                    ['Are gold bracelets suitable as gifts?', 'Yes. Simple chain and charm bracelets are popular gifts because they are easy to wear and easy to fit.'],
                    ['Does LAX Jewellers sell gold bracelets in 22K?', 'Yes. Bracelets are available in 22K as well as 21K and 18K gold, and the purity is shown on each page.'],
                ],
                'keywords' => ['Gold Bracelets', 'Buy Gold Bracelet in Pakistan', 'Gold Bracelets in Islamabad', 'Gold Cuff Bracelet'],
            ],
            'gold-jewellery/bangles' => [
                'h1' => 'Gold Bangles',
                'title' => 'Gold Bangles in Islamabad | LAX Jewellers',
                'description' => 'Shop gold bangles at LAX Jewellers in Islamabad. Plain, kada, textured and filigree bangles in 22K, 21K and 18K gold, with sizes and weights.',
                'intro' => 'Browse gold bangles at LAX Jewellers, from slim plain bangles to a broad kada. Sizes, karat and weight are listed on every page.',
                'body' => [
                    'Gold bangles are bought for weddings, Eid and family gifts, and the range covers all of them: slim plain bangles for stacking, a broad kada, textured and filigree designs, and matching pairs. A bangle’s weight can run into tens of grams, so we show it clearly, along with the size in the traditional 2.4 to 2.10 scale where it applies.',
                    'Choosing the right size matters more than anything else. A bangle should pass over the widest part of your hand without force and then sit comfortably near the wrist. If you are not sure, come to LAX Jewellers in F-7 Markaz, Islamabad, and try the sizes in person. Bangles in 22K gold are the classic choice for brides; 21K and 18K are firmer for daily wear.',
                ],
                'faqs' => [
                    ['What bangle sizes do you have?', 'Bangle sizes are listed on each product page, using the usual 2.4, 2.6, 2.8 and 2.10 scale where a bangle comes in more than one size.'],
                    ['How do I find my bangle size?', 'Fold your thumb and little finger together and measure around the widest part of your hand. Compare that with the inner width of a bangle you already wear, or try sizes at our store in Islamabad.'],
                    ['Are gold bangles sold individually or in pairs?', 'Both. Most designs are single bangles, and some are sold as a matching pair. The product title says which one you are buying.'],
                    ['What is a kada?', 'A kada is a broad, heavy bangle, usually worn singly or as a pair on the wrist. Ours are among the heavier pieces in the collection.'],
                    ['How is the price of gold bangles decided?', 'A live-rate bangle is priced from the day’s gold rate, its weight, its purity and the making charge. Fixed-price bangles carry a set price.'],
                ],
                'keywords' => ['Gold Bangles', 'Gold Bangles in Islamabad', 'Buy Gold Bangles in Pakistan', 'Gold Kada'],
            ],
            'gold-jewellery/pendants' => [
                'h1' => 'Gold Pendants',
                'title' => 'Gold Pendants in Pakistan | LAX Jewellers',
                'description' => 'Buy gold pendants from LAX Jewellers in Islamabad. Initial, floral, heart, coin and teardrop pendants in 22K, 21K and 18K gold, weights listed.',
                'intro' => 'Shop gold pendants at LAX Jewellers, including initial, floral, heart, coin and teardrop designs. Karat and weight are shown on each page.',
                'body' => [
                    'A pendant is often the most personal piece in a collection. An initial pendant is a thoughtful gift, a heart or floral design suits birthdays and anniversaries, a coin pendant has a traditional feel and a teardrop keeps things simple. Our pendants are small, light pieces that are easy to wear daily.',
                    'Our gold pendants are sold without a chain, so you can pair them with one you already own or choose a chain from our collection. A box or curb chain of medium weight usually carries a pendant best. The weight and purity are listed on each page, and you can find us in F-7 Markaz, Islamabad, if you would like to see a pendant before buying.',
                ],
                'faqs' => [
                    ['Do gold pendants come with a chain?', 'Our pendants are sold separately from chains. You can pair a pendant with a chain you already have, or browse our gold chains.'],
                    ['Can I buy an initial pendant for a gift?', 'Yes. The initial pendants are a popular gift. Check the product page for the available letters and weight.'],
                    ['What purity are your gold pendants?', 'They are listed in 22K, 21K or 18K gold, shown on each product page.'],
                    ['Which chain should I choose for a small pendant?', 'A fine to medium box or curb chain sits well with a small pendant. Very heavy chains can overpower a light design.'],
                ],
                'keywords' => ['Gold Pendants', 'Buy Gold Pendant in Pakistan', 'Gold Pendants in Islamabad', 'Gold Initial Pendant'],
            ],
            'gold-jewellery/sets' => [
                'h1' => 'Gold Jewellery Sets',
                'title' => 'Gold Jewellery Sets in Islamabad | LAX Jewellers',
                'description' => 'Browse gold jewellery sets at LAX Jewellers in Islamabad: bridal, necklace and earring, pendant and festive sets in 22K, 21K and 18K gold.',
                'intro' => 'Choose a matching gold jewellery set at LAX Jewellers, from a light everyday pairing to a full bridal set, with weight and purity listed.',
                'body' => [
                    'A set saves you from matching pieces one by one. Our gold sets pair a necklace with earrings, add a pendant and studs, or bring together a necklace, earrings and bangles for a wedding. Lighter sets suit daily wear and gifts, while the bridal and heritage sets are made for the biggest days.',
                    'The weight of a set is the total of all its pieces, and it is the figure that mostly decides the price. Check the karat as well, since 22K is the usual choice for bridal sets. Some sets are sold by weight in tola, so the product page shows the weight in the unit it is sold in. You are welcome to see them at our store in F-7 Markaz, Islamabad.',
                ],
                'faqs' => [
                    ['What is included in a gold jewellery set?', 'It depends on the set. Most pair a necklace with earrings; larger sets add bangles or a pendant. The product page describes what each set contains.'],
                    ['Do you have gold sets for weddings?', 'Yes. The bridal and heritage sets are the heaviest and are made with weddings in mind.'],
                    ['How is the weight of a set shown?', 'It is the total weight of all pieces in the set, in grams or tola, whichever the set is sold in.'],
                    ['Is there an offer on larger gold sets?', 'Gold jewellery weighing {tola_min} tola or more can qualify for our {tola_min} Tola Gold Jewellery offer. The Offers page has the current terms.'],
                ],
                'keywords' => ['Gold Jewellery Sets', 'Bridal Gold Set', 'Gold Sets in Islamabad', 'Buy Gold Jewellery Set in Pakistan'],
            ],
            'gold-jewellery/nose-pins' => [
                'h1' => 'Gold Nose Pins',
                'title' => 'Gold Nose Pins in Islamabad | LAX Jewellers',
                'description' => 'Shop gold nose pins at LAX Jewellers in Islamabad. Stud, wire, floral, screw and clip-on styles in 22K, 21K and 18K gold with weight shown.',
                'intro' => 'Find gold nose pins at LAX Jewellers in stud, wire, floral, screw and clip-on styles. Purity and weight are shown for every pin.',
                'body' => [
                    'Nose pins are small, so details matter. A stud is the simplest, a wire pin sits close to the nostril, a floral pin adds a little decoration, a screw pin stays secure through the day and a clip-on suits anyone without a piercing. Most weigh around a gram or less, which keeps them comfortable.',
                    'Because the pieces are so light, the making and finish are a larger part of the price than with heavier jewellery, which is why we show the weight, the karat and the price clearly. Gold nose pins make a good wedding gift and a good first piece of gold. See the collection at LAX Jewellers, F-7 Markaz, Islamabad.',
                ],
                'faqs' => [
                    ['Which nose pin style is best if I do not have a piercing?', 'A clip-on nose pin is made for that. It holds with a light clip, so no piercing is needed.'],
                    ['How much does a gold nose pin weigh?', 'Most weigh around a gram or less. The exact weight is on each product page.'],
                    ['Are gold nose pins available in 22K?', 'Yes, along with 21K and 18K. The karat is listed on every page.'],
                    ['Can I buy a gold nose pin as a gift?', 'Yes. A stud or floral pin is a simple, light gift that most people can wear.'],
                ],
                'keywords' => ['Gold Nose Pins', 'Gold Nose Pin in Pakistan', 'Gold Nose Pin Designs', 'Gold Jewellery Shop in Islamabad'],
            ],
            'gold-jewellery/anklets' => [
                'h1' => 'Gold Anklets',
                'title' => 'Gold Anklets in Pakistan | LAX Jewellers',
                'description' => 'Buy gold anklets from LAX Jewellers, Islamabad. Chain, charm, beaded, payal and layered anklets in 22K, 21K and 18K gold, lengths and weights listed.',
                'intro' => 'Shop gold anklets at LAX Jewellers, from a fine chain to a traditional payal. Lengths, karat and weight are listed on each page.',
                'body' => [
                    'Anklets range from a single fine chain to charm and beaded designs, a layered anklet that joins two chains at one clasp, and a payal with small bells. A fine chain is easy to wear daily, while a payal is a more traditional choice for celebrations.',
                    'Length is the detail to check. Our anklets list lengths of around 9, 10 and 11 inches where there is a choice, and a small extender helps with fit. Gold anklets are usually light, but the weight in grams is shown on every page so you know exactly what you are buying. Visit LAX Jewellers in F-7 Markaz, Islamabad, to try a length.',
                ],
                'faqs' => [
                    ['What length should I pick for a gold anklet?', 'Most people choose between 9 and 11 inches. Measure around your ankle and add a little room; the product page lists the lengths for each design.'],
                    ['What is a payal?', 'A payal is a traditional anklet with small bells that chime as you walk. We list payal-style anklets in the range.'],
                    ['Are gold anklets safe for daily wear?', 'A light chain anklet in 22K, 21K or 18K gold is fine for daily wear. Heavier pieces suit special occasions better.'],
                    ['Do you sell silver anklets too?', 'Yes. You can see them on our silver anklets page.'],
                ],
                'keywords' => ['Gold Anklets', 'Gold Payal', 'Gold Anklets in Pakistan', 'Buy Gold Anklet Online'],
            ],
        ];
    }

    protected static function silver(): array
    {
        return [
            'silver-jewellery/rings' => [
                'h1' => 'Silver Rings',
                'title' => 'Silver Rings in Islamabad | LAX Jewellers',
                'description' => 'Shop 925 sterling silver rings at LAX Jewellers in Islamabad. Band, solitaire-style, signet and twisted rings with weight and purity listed.',
                'intro' => 'Discover 925 sterling silver rings at LAX Jewellers, in band, signet and twisted designs, with the weight listed on every page.',
                'body' => [
                    'Silver rings are an easy way to add a piece you can wear all week without worrying about the price. Ours are made in 925 sterling silver, which means 92.5% silver blended with other metals for strength, and they come in plain bands, solitaire-style settings, signets and twisted designs.',
                    'Sterling silver darkens slowly with air and skin contact, so a soft cloth and a dry pouch go a long way. Check the ring size on the product page before you order, and compare the weight if you prefer a heavier feel. Silver rings also make a good first gift. They are available online and at LAX Jewellers, F-7 Markaz, Islamabad.',
                ],
                'faqs' => [
                    ['What does 925 mean on a silver ring?', 'It means the ring is sterling silver: 92.5% pure silver, mixed with a small amount of another metal to make it hard enough for jewellery.'],
                    ['How do I keep a silver ring from tarnishing?', 'Wipe it with a soft dry cloth after wearing and keep it in a dry pouch. Avoid wearing it while swimming or using strong cleaners.'],
                    ['Are silver rings from LAX Jewellers suitable as gifts?', 'Yes. Plain bands and signets are simple to gift. Check the size options on the product page.'],
                    ['Where can I buy silver rings in Islamabad?', 'At LAX Jewellers in F-7 Markaz, Islamabad, or online through this page.'],
                ],
                'keywords' => ['Silver Rings', 'Silver Rings in Islamabad', '925 Sterling Silver Rings', 'Buy Silver Rings in Pakistan'],
            ],
            'silver-jewellery/necklaces' => [
                'h1' => 'Silver Necklaces',
                'title' => 'Silver Necklaces in Pakistan | LAX Jewellers',
                'description' => 'Buy 925 sterling silver necklaces from LAX Jewellers in Islamabad. Floral, layered, choker, beaded and collar designs, with lengths and weights listed.',
                'intro' => 'Browse 925 sterling silver necklaces at LAX Jewellers, from delicate layers to a flat collar, with length and weight listed.',
                'body' => [
                    'Silver necklaces give you room to try styles without a big commitment. The range covers floral designs, layered chains, chokers, beaded necklaces and a flat collar, all in 925 sterling silver. Lengths are listed where a design comes in more than one.',
                    'Silver suits both bright and muted outfits and pairs well with the silver earrings and sets in the same collection. A heavier necklace has a more substantial look, and the weight is on the product page. Store a necklace flat or hanging, away from damp, and it will stay bright for longer. You can also see our necklaces in person at F-7 Markaz, Islamabad.',
                ],
                'faqs' => [
                    ['Is 925 silver good for necklaces?', 'Yes. Sterling silver is the standard for silver jewellery: it is strong enough to hold a chain and clasp, and it polishes well.'],
                    ['Will a silver necklace turn my skin dark?', 'Silver can leave a faint mark on some people’s skin, especially in humid weather. Wiping the necklace with a dry cloth after wearing it helps.'],
                    ['Which silver necklace is best for everyday wear?', 'A layered or beaded necklace in a lighter weight is easy to wear daily. Chokers and collars suit dressier outfits.'],
                    ['Can I buy a matching silver set?', 'Yes. Our silver jewellery sets pair necklaces with earrings; see the silver sets page.'],
                ],
                'keywords' => ['Silver Necklaces', '925 Sterling Silver Necklaces', 'Silver Necklace in Pakistan', 'Buy Silver Jewellery'],
            ],
            'silver-jewellery/chains' => [
                'h1' => 'Silver Chains',
                'title' => 'Silver Chains in Islamabad | LAX Jewellers',
                'description' => 'Shop 925 sterling silver chains at LAX Jewellers in Islamabad. Rope, curb, figaro and box chains, with length and weight listed for each chain.',
                'intro' => 'See 925 sterling silver chains at LAX Jewellers in rope, curb, figaro and box styles, with length and weight listed.',
                'body' => [
                    'A chain is easiest to judge on its length and its weight. We list both on every page, so a longer curb chain and a shorter box chain can be compared properly, and you can see how much metal each one contains.',
                    'Rope and curb chains suit a bolder look, box chains are smooth and tidy, and figaro chains give a classic rhythm of links. All are in 925 sterling silver. A chain that is worn often will pick up a little tarnish, which a silver polishing cloth removes in seconds. They are available at LAX Jewellers, F-7 Markaz, Islamabad, and online.',
                ],
                'faqs' => [
                    ['How long are the silver chains?', 'Lengths are listed on each product page, typically between 18 and 24 inches.'],
                    ['Which silver chain is strongest?', 'A thicker curb or box chain tends to hold up best. The weight on the product page gives a good idea of how substantial a chain is.'],
                    ['Can I wear a silver chain with a pendant?', 'Yes. Silver pendants and chains are sold separately, so you can pick a pair that suits you.'],
                    ['Is silver chain pricing based on the silver rate?', 'If a chain is priced on the live rate, it follows the silver rate saved on our Live Rates board, with making charges added. Fixed-price chains keep their price.'],
                ],
                'keywords' => ['Silver Chains', 'Silver Chain in Islamabad', '925 Sterling Silver Chain', 'Buy Silver Chain Online'],
            ],
            'silver-jewellery/earrings' => [
                'h1' => 'Silver Earrings',
                'title' => 'Silver Earrings in Islamabad | LAX Jewellers',
                'description' => 'Buy 925 sterling silver earrings at LAX Jewellers, Islamabad. Studs, hoops, jhumkas, drops and huggies, with weights listed for every pair.',
                'intro' => 'Shop 925 sterling silver earrings at LAX Jewellers, from small studs to jhumkas. Weight is listed for each pair.',
                'body' => [
                    'Silver earrings are light on the budget and easy to wear every day. Studs and huggies are discreet, hoops add a little presence, drops sway softly and jhumkas bring the traditional look in silver. All are 925 sterling silver.',
                    'Weights shown are for the pair. If you have sensitive ears, wipe earrings after wearing them and keep them dry between uses. A few pairs in different styles cover almost every outfit. Visit LAX Jewellers in F-7 Markaz, Islamabad, or order online.',
                ],
                'faqs' => [
                    ['Are silver earrings from LAX Jewellers 925 sterling silver?', 'Yes. They are listed as 925 sterling silver on each product page.'],
                    ['Which silver earrings suit daily wear?', 'Studs and huggies are the lightest and easiest for everyday use.'],
                    ['How can I look after silver earrings?', 'Wipe them with a soft cloth after wearing and store them dry, ideally in a pouch.'],
                    ['Do you have silver jhumkas?', 'Yes, in the traditional dome shape. Their weight is listed on each page.'],
                ],
                'keywords' => ['Silver Earrings', '925 Sterling Silver Earrings', 'Silver Earrings in Islamabad', 'Silver Jhumkas'],
            ],
            'silver-jewellery/bracelets' => [
                'h1' => 'Silver Bracelets',
                'title' => 'Silver Bracelets in Pakistan | LAX Jewellers',
                'description' => 'Shop 925 sterling silver bracelets at LAX Jewellers in Islamabad. Chain, charm, cuff, link and beaded bracelets with sizes and weights listed.',
                'intro' => 'Explore 925 sterling silver bracelets at LAX Jewellers, from a fine chain to a broad cuff. Sizes and weights are shown on every page.',
                'body' => [
                    'Our silver bracelets cover chain and charm styles, an open cuff, chunky links and a beaded design. They are easy to stack, and silver goes with a watch as well as with other jewellery.',
                    'Most bracelets list small, medium and large sizes. Measure your wrist before ordering, and allow a little room if you like a looser fit. Sterling silver can be polished at home with a soft cloth. If you prefer to try on first, visit LAX Jewellers in F-7 Markaz, Islamabad.',
                ],
                'faqs' => [
                    ['Which size silver bracelet should I order?', 'Measure your wrist and compare it with the sizes on the product page. Choose the larger size if you are between two.'],
                    ['Can I stack silver bracelets?', 'Yes. Slim chain and charm bracelets stack well, and a cuff works as the single standout piece.'],
                    ['Are silver bracelets good gifts?', 'Yes. They are easy to size and simple to wear, so they suit most gifts.'],
                    ['How do I clean a silver bracelet?', 'Use a soft polishing cloth and avoid harsh chemicals. Dry it fully before storing.'],
                ],
                'keywords' => ['Silver Bracelets', 'Silver Bracelets in Pakistan', '925 Sterling Silver Bracelet', 'Buy Silver Jewellery'],
            ],
            'silver-jewellery/bangles' => [
                'h1' => 'Silver Bangles',
                'title' => 'Silver Bangles in Islamabad | LAX Jewellers',
                'description' => 'Buy silver bangles at LAX Jewellers in Islamabad. Plain, kada, textured and filigree bangles in 925 sterling silver, with sizes and weights listed.',
                'intro' => 'Shop 925 sterling silver bangles at LAX Jewellers, including plain, kada, textured and filigree designs with sizes listed.',
                'body' => [
                    'Silver bangles let you build a stack that would be costly in gold. The range includes slim plain bangles, a broad kada, textured and filigree styles and matching pairs, all in 925 sterling silver.',
                    'Sizes follow the traditional 2.4 to 2.10 scale, listed on each product page, and the weight is shown too so you know what a stack will feel like on the wrist. Try sizes at LAX Jewellers in F-7 Markaz, Islamabad, if you are not sure of yours.',
                ],
                'faqs' => [
                    ['What sizes do silver bangles come in?', 'They are listed in the usual 2.4, 2.6, 2.8 and 2.10 sizes where there is a choice.'],
                    ['Are silver bangles sold in pairs?', 'Some are sold as a pair and some singly. The product title says which.'],
                    ['How heavy are silver bangles?', 'It depends on the design: a slim plain bangle is light and a kada is noticeably heavier. Each page gives the weight in grams.'],
                    ['Can I wear silver bangles every day?', 'Yes. Slimmer designs are comfortable for daily wear; clean them with a soft cloth.'],
                ],
                'keywords' => ['Silver Bangles', 'Silver Bangles in Islamabad', '925 Sterling Silver Bangles', 'Silver Kada'],
            ],
            'silver-jewellery/pendants' => [
                'h1' => 'Silver Pendants',
                'title' => 'Silver Pendants in Pakistan | LAX Jewellers',
                'description' => 'Buy silver pendants from LAX Jewellers, Islamabad. Initial, floral, heart, coin and teardrop pendants in 925 sterling silver with weights listed.',
                'intro' => 'Discover 925 sterling silver pendants at LAX Jewellers, from initials to hearts and coins, with the weight shown on each page.',
                'body' => [
                    'A silver pendant is an easy way to personalise a chain. The initial pendants make thoughtful gifts, hearts and florals suit special days, a coin pendant has a classic feel and a teardrop is simple and clean.',
                    'Pendants are sold without a chain, which gives you freedom to pair them with a chain you already own or one from our silver chains page. Weights are small and listed on each page. Take a look at LAX Jewellers in F-7 Markaz, Islamabad, or buy online.',
                ],
                'faqs' => [
                    ['Do silver pendants include a chain?', 'No. Pendants are sold separately from chains.'],
                    ['What is the purity of your silver pendants?', 'They are 925 sterling silver, shown on every product page.'],
                    ['Is an initial pendant a good gift?', 'Yes, it is among our most popular gift styles. Check the page for the letters on offer.'],
                    ['Where can I buy silver pendants in Islamabad?', 'In store at LAX Jewellers, F-7 Markaz, or online.'],
                ],
                'keywords' => ['Silver Pendants', 'Silver Pendants in Pakistan', '925 Silver Pendant', 'Silver Jewellery Shop in Islamabad'],
            ],
            'silver-jewellery/sets' => [
                'h1' => 'Silver Jewellery Sets',
                'title' => 'Silver Jewellery Sets in Islamabad | LAX Jewellers',
                'description' => 'Shop silver jewellery sets at LAX Jewellers in Islamabad: bridal, necklace and earring and pendant sets in 925 sterling silver, with weights listed.',
                'intro' => 'Find silver jewellery sets at LAX Jewellers, from everyday pairings to bridal sets, all in 925 sterling silver.',
                'body' => [
                    'Our silver sets bring together a necklace and earrings, or a pendant with matching studs, so the pieces already go together. Everyday sets are light, and the bridal sets are fuller for weddings and festive evenings.',
                    'Weights are listed as the total for the set, and every set is 925 sterling silver. Sets are a good choice when you want to give a complete gift without choosing piece by piece. See them in person at F-7 Markaz, Islamabad, or order online from LAX Jewellers.',
                ],
                'faqs' => [
                    ['What comes in a silver jewellery set?', 'Most sets pair a necklace with earrings; some add a pendant. Each product page lists the contents.'],
                    ['Are silver sets suitable for weddings?', 'Yes. The bridal silver sets are made for weddings, and the lighter ones suit guests.'],
                    ['Is the weight for the whole set?', 'Yes, it is the total weight of every piece in the set.'],
                    ['Do silver sets get offers?', 'Offers on shopping totals apply to silver as well. The 5 Tola Gold Jewellery offer applies to gold only. See the Offers page.'],
                ],
                'keywords' => ['Silver Jewellery Sets', 'Silver Sets in Islamabad', '925 Sterling Silver Jewellery', 'Buy Silver Jewellery'],
            ],
            'silver-jewellery/nose-pins' => [
                'h1' => 'Silver Nose Pins',
                'title' => 'Silver Nose Pins in Pakistan | LAX Jewellers',
                'description' => 'Buy silver nose pins at LAX Jewellers, Islamabad. Stud, wire, floral, screw and clip-on nose pins in 925 sterling silver, with weights listed.',
                'intro' => 'Browse silver nose pins at LAX Jewellers in stud, wire, floral, screw and clip-on styles, all in 925 sterling silver.',
                'body' => [
                    'Silver nose pins are small and light, and they are a low-cost way to try a style. The range includes plain studs, wire pins, floral pins, screw pins and a clip-on style for those without a piercing.',
                    'Each pin weighs around a gram or a little more, and the exact weight is on the product page. If you are wearing a nose pin daily, take it off to clean it and dry it well, since silver can darken in damp conditions. See the range at LAX Jewellers, F-7 Markaz, Islamabad.',
                ],
                'faqs' => [
                    ['Do silver nose pins come in clip-on styles?', 'Yes. The clip-on style suits anyone without a piercing.'],
                    ['What purity are the silver nose pins?', '925 sterling silver, as shown on each page.'],
                    ['How should I clean a silver nose pin?', 'Take it out, wipe it with a soft cloth, and dry it before wearing it again.'],
                    ['Are silver nose pins heavy?', 'No. They are small pieces of around a gram, and the exact weight is listed.'],
                ],
                'keywords' => ['Silver Nose Pins', 'Silver Nose Pin in Pakistan', '925 Silver Nose Pin', 'Silver Jewellery Shop in Islamabad'],
            ],
            'silver-jewellery/anklets' => [
                'h1' => 'Silver Anklets',
                'title' => 'Silver Anklets in Islamabad | LAX Jewellers',
                'description' => 'Shop silver anklets at LAX Jewellers in Islamabad. Chain, charm, beaded, payal and layered anklets in 925 sterling silver, with lengths and weights.',
                'intro' => 'Shop 925 sterling silver anklets at LAX Jewellers, including chain, beaded and payal styles with lengths listed.',
                'body' => [
                    'Silver is the traditional choice for anklets, and the range covers a fine chain, a charm anklet, a beaded design, a payal with bells and a layered style. They are comfortable for everyday wear and suit both festive and casual outfits.',
                    'Lengths are listed on each page, typically around 9, 10 and 11 inches. The weight in grams is shown too. They are sold at LAX Jewellers, F-7 Markaz, Islamabad, and online.',
                ],
                'faqs' => [
                    ['What is the standard length for a silver anklet?', 'Most people choose between 9 and 11 inches. The product page lists what each design offers.'],
                    ['Are silver payals available?', 'Yes. Payal-style anklets with small bells are part of the range.'],
                    ['Can I wear silver anklets in water?', 'It is better not to. Water and soap can speed up tarnish; take them off first.'],
                    ['Do you also sell gold anklets?', 'Yes, see our gold anklets page.'],
                ],
                'keywords' => ['Silver Anklets', 'Silver Payal', 'Silver Anklets in Islamabad', '925 Sterling Silver Anklet'],
            ],
        ];
    }
}
