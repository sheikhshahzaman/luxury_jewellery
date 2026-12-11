<?php

namespace App\Support\SeoCopy;

/**
 * Copy for the four main category pages, the home page and the other main pages.
 * Facts are the store's own; nothing here quotes a price or a rate.
 */
class Groups
{
    public static function pages(): array
    {
        return [
            'gold-jewellery' => [
                'h1' => 'Gold Jewellery',
                'title' => 'Gold Jewellery Shop in Islamabad | LAX Jewellers',
                'description' => 'Shop gold jewellery online from LAX Jewellers, Islamabad. Rings, necklaces, chains, earrings, bangles and sets in 22K, 21K and 18K gold.',
                'intro' => 'Browse gold jewellery at LAX Jewellers in Islamabad, from everyday chains and studs to bangles and bridal sets in 22K, 21K and 18K gold.',
                'body' => [
                    'Our gold jewellery covers ten types: rings, necklaces, chains, earrings, bracelets, bangles, pendants, sets, nose pins and anklets. Each piece lists its karat and its weight in grams, so designs can be compared on the same terms, whether you want something light for daily wear or a heavier piece for a wedding.',
                    'Karat tells you how much of the piece is gold. 22K is 22 parts gold in 24, about 91.6%, the traditional choice for bangles and bridal jewellery. 21K is about 87.5% gold and slightly harder wearing, and 18K, at 75%, is firmer again and suits fine everyday pieces. Where a piece is priced on the live rate, its price comes from the day’s gold rate, its weight and purity, and a making charge. The product page shows the rate, so you can see how the price adds up.',
                    'LAX Jewellers is a jewellery store in F-7 Markaz, Islamabad. You can visit us to see the pieces, or order online and choose how to pay at checkout. If you are looking for a particular type, the links below go straight to it.',
                ],
                'faqs' => [
                    ['Where can I buy gold jewellery in Islamabad?', 'LAX Jewellers is in F-7 Markaz, Islamabad. You can visit the store or order gold jewellery online from this page.'],
                    ['Which gold purities does LAX Jewellers offer?', 'Our gold jewellery is listed in 22K, 21K and 18K, and our gold bars are 24K. The purity is written on every product page.'],
                    ['How is the price of gold jewellery calculated?', 'Pieces on the live rate are priced from the day’s gold rate per gram, multiplied by weight and purity, with making and wastage charges added. Other pieces have a fixed price. Each product page shows the rate and the weight.'],
                    ['What is a making charge?', 'It is the cost of crafting the piece, added as a percentage on top of the value of the gold. It differs between designs.'],
                    ['Can I order gold jewellery online from LAX Jewellers?', 'Yes. Add pieces to your cart and pay by one of the options shown at checkout. You can also visit us in Islamabad.'],
                ],
                'keywords' => ['Gold Jewellery', 'Gold Jewellery Shop in Islamabad', 'Gold Jewellery in Pakistan', 'Buy Gold Jewellery Online', 'Best Jewellery Shop in Islamabad'],
            ],
            'silver-jewellery' => [
                'h1' => 'Silver Jewellery',
                'title' => 'Silver Jewellery in Pakistan | LAX Jewellers',
                'description' => 'Buy 925 sterling silver jewellery at LAX Jewellers, Islamabad: rings, necklaces, chains, earrings, bangles, anklets and sets, with weights listed.',
                'intro' => 'Shop 925 sterling silver jewellery at LAX Jewellers in Islamabad, from rings and earrings to bangles, anklets and matching sets.',
                'body' => [
                    'Silver jewellery is the easy way to wear something new often. Our collection includes rings, necklaces, chains, earrings, bracelets, bangles, pendants, sets, nose pins and anklets, all in 925 sterling silver and each with its weight listed.',
                    'Sterling silver is 92.5% pure silver, blended with a small share of another metal so it is strong enough for everyday wear. It darkens slowly with air and skin contact, so a soft cloth after wearing and a dry pouch for storage keep it bright. Pieces on the live rate are priced from the day’s silver rate, the weight and a making charge; others have a fixed price.',
                    'You can see our silver jewellery at LAX Jewellers in F-7 Markaz, Islamabad, or order online. The links below take you to each type.',
                ],
                'faqs' => [
                    ['What is 925 sterling silver jewellery?', 'It is silver jewellery made of 92.5% pure silver and a small amount of another metal for strength. The 925 stamp is the usual mark of sterling silver.'],
                    ['How do I stop silver jewellery from tarnishing?', 'Keep it dry, store it in a pouch, wipe it with a soft cloth after wearing it, and put it on after perfume and lotion.'],
                    ['Where can I buy silver jewellery in Islamabad?', 'LAX Jewellers is in F-7 Markaz, Islamabad. You can also buy silver jewellery online from this page.'],
                    ['Is silver jewellery priced on the silver rate?', 'Pieces on the live rate follow the silver rate saved on our Live Rates board, with making charges added. Fixed-price pieces keep their set price.'],
                    ['Is silver jewellery good for gifts?', 'Yes. Pendants, earrings and bracelets are easy to wear and easy to size, so they suit most gifts.'],
                ],
                'keywords' => ['Silver Jewellery', 'Silver Jewellery in Pakistan', 'Silver Jewellery Shop in Islamabad', '925 Sterling Silver Jewellery', 'Buy Silver Jewellery'],
            ],
            'gold-bars' => [
                'h1' => 'Gold Bars',
                'title' => 'Gold Bars Price in Pakistan | LAX Jewellers',
                'description' => 'Buy 24K gold bars in Pakistan from LAX Jewellers, Islamabad. Sizes from 1 gram to 1 kg, with weight, purity and today’s gold rate on each page.',
                'intro' => 'Buy 24K gold bars at LAX Jewellers in Islamabad, in sizes from 1 gram to 1 kg, with today’s gold rate shown on every product page.',
                'body' => [
                    'Gold bars are sold by weight, and we list seven sizes: 1 gram, 2.5 grams, 5 grams, 10 grams, 1 tola, 10 tola and 1 kg. Smaller bars suit gifts and gradual saving; larger bars are for people who want to hold a lot of gold in one piece. Gold bullion in bar form is simple to store and the weight and purity are easy to verify.',
                    'The price of a bar comes from the day’s gold rate and its weight, with a premium on top. Small bars carry a larger premium per gram than big ones. We show the gold rate per tola and per gram on every product page, and the packaging charge of {pkg} per bar is listed separately from the bar’s price. Buy {pkg_qty} or more gold bars and {pkg_pct}% comes off the packaging charge.',
                    'LAX Jewellers is in F-7 Markaz, Islamabad. If you are buying a larger bar, or would like to see one first, visit us or get in touch before you order. Choose a size below to compare the bars.',
                ],
                'faqs' => [
                    ['Where can I buy gold bars in Islamabad?', 'LAX Jewellers is in F-7 Markaz, Islamabad. Gold bars can also be ordered online on this page.'],
                    ['What sizes of gold bars do you sell?', 'Sizes are 1 gram, 2.5 grams, 5 grams, 10 grams, 1 tola, 10 tola and 1 kg.'],
                    ['How is the gold bar price in Pakistan decided?', 'It follows the day’s gold rate and the bar’s weight, plus a premium that is larger for small bars. The rate is shown on every product page.'],
                    ['How much is one tola in grams?', 'One tola is about 11.66 grams, the traditional unit in which gold is quoted in Pakistan.'],
                    ['Is there a packaging charge on gold bars?', 'Yes, {pkg} per bar, listed separately from the bar. Buying {pkg_qty} or more gold bars takes {pkg_pct}% off that packaging charge.'],
                    ['What purity are your gold bars?', 'They are listed as 24K gold, and the purity is shown on every product page.'],
                ],
                'keywords' => ['Gold Bars in Pakistan', 'Gold Bar Price in Pakistan', 'Buy Gold Bars', 'Gold Bullion', 'Gold Bars in Islamabad', '24K Gold Bars'],
            ],
            'silver-bars' => [
                'h1' => 'Silver Bars',
                'title' => 'PSL, RGL & KBE Silver Bars Price in Pakistan | LAX Jewellers',
                'description' => 'Buy PSL, RGL and KBE silver bars in Pakistan from LAX Jewellers, Islamabad. 999.0 fine silver, 1 tola to 1 kg, with weight and today’s silver rate shown.',
                'intro' => 'Buy PSL, RGL and KBE silver bars at LAX Jewellers in Islamabad, in sizes from 1 tola to 1 kg, with today’s silver rate shown on each product page.',
                'body' => [
                    'We sell silver bars from three brands: PSL, RGL and KBE. Each is 999.0 fine silver, and each page names the brand, the weight and the markings on the bar. The sizes are 1 tola, 5 tola, 10 tola, 100 tola and 1 kg, although not every brand makes every size, so the size pages show only the bars that exist. Silver bullion costs far less per gram than gold, so even the larger sizes are reachable for many savers and collectors.',
                    'A silver bar’s price follows the day’s silver rate and its weight, with a premium on top that is set for each brand. The rate per tola and per gram is shown on every product page, and the {pkg} packaging charge is listed on its own line. Keep bars in their sealed packaging and handle them by the edges to keep the faces clean.',
                    'Visit LAX Jewellers in F-7 Markaz, Islamabad, or order online. Choose a size below to compare the PSL, RGL and KBE bars.',
                ],
                'faqs' => [
                    ['Where can I buy silver bars in Islamabad?', 'At LAX Jewellers in F-7 Markaz, Islamabad, or online from this page.'],
                    ['Which silver bar brands do you sell?', 'PSL, RGL and KBE. Every bar on this page is one of those three brands, and the brand is part of the product name.'],
                    ['What sizes of silver bars are available?', 'We list 1 tola, 5 tola, 10 tola, 100 tola and 1 kg bars. Each size page shows the brands that make that size.'],
                    ['How is the silver bar price in Pakistan calculated?', 'From the day’s silver rate and the bar’s weight, plus a premium. The rate we use is shown on each product page.'],
                    ['What is the purity of your silver bars?', 'They are 999.0 fine silver. The purity appears on every product page.'],
                    ['Is there a packaging charge on silver bars?', 'Yes, {pkg} per bar, shown as its own line in your cart.'],
                ],
                'keywords' => ['Silver Bars in Pakistan', 'Silver Bar Price in Pakistan', 'PSL Silver Bar', 'RGL Silver Bar', 'KBE Silver Bar', 'Silver Bars in Islamabad'],
            ],
        ];
    }

    /** Home and the other main pages (their meta tags and, where useful, an article and FAQs). */
    public static function site(): array
    {
        return [
            'home' => [
                'title' => 'LAX Jewellers | Gold & Silver Jewellery in Islamabad',
                'description' => 'LAX Jewellers is a jewellery store in F-7 Markaz, Islamabad. Shop gold and silver jewellery, gold bars and silver bars, with today’s rates shown online.',
                'body_eyebrow' => 'Your gold shop and silver shop in Islamabad',
                'body_title' => 'Gold and silver jewellery in Islamabad at LAX Jewellers',
                'body' => [
                    'LAX Jewellers Islamabad is a gold shop and silver shop in F-7 Markaz, selling gold jewellery in Islamabad, silver jewellery in Islamabad, gold-plated jewellery, gold bars and silver bars. Rings, necklaces, chains, earrings, bracelets, bangles, pendants, sets, nose pins and anklets are all listed with their metal, purity and weight, so you can compare pieces and know exactly what you are buying.',
                    'Prices are tied to the market where it matters. Many pieces are priced from the day’s gold or silver rate shown on our Live Rates page, with the weight, purity and making charge added, and each product page shows the rate it uses. Gold bars and silver bars are priced the same way, with their packaging charge on a separate line.',
                    'Choosing the best jewellery shop is a personal decision, so we show the purity, weight, rate and price of every piece openly and invite you to compare. You can shop online, view our offers and coupons, or visit the store at Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, to see the jewellery in person.',
                ],
                'faq_title' => 'Frequently asked questions about LAX Jewellers',
                'faq_groups' => [
                    'Location and store' => 4,
                    'Gold, silver and gold-plated jewellery' => 5,
                    'Gold bars and silver bars' => 3,
                    'Rates and pricing' => 4,
                    'Online shopping' => 3,
                    'About the brand' => 4,
                ],
                'faqs' => [
                    // Location and store
                    ['Where is LAX Jewellers located in Islamabad?', 'LAX Jewellers is in F-7 Markaz, Islamabad, at Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, Islamabad, Pakistan. You can open our Google Maps location for directions.'],
                    ['What is the complete address of LAX Jewellers?', 'Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, Islamabad, Pakistan.'],
                    ['How can customers visit LAX Jewellers at F-7 Markaz?', 'Come to Jinnah Super Market in F-7 Markaz and look for Pakland Trade Center, where our store is Shop LG-18. Open our Google Maps location on your phone for directions, and check the listing or call us before you travel to confirm opening hours.'],
                    ['Is LAX Jewellers one of the best jewellery shops in Islamabad?', 'That is for our customers to judge, and we do not claim a ranking. What we can tell you is what we offer: gold and silver jewellery, gold bars and silver bars, every piece listed with its metal, purity and weight, and prices shown openly from the day’s rates. Visit the store or browse online and compare for yourself.'],
                    // Gold and silver jewellery
                    ['Does LAX Jewellers sell gold and silver jewellery?', 'Yes. We sell gold jewellery in 22K, 21K and 18K and silver jewellery in 925 sterling silver, in our F-7 Markaz store and online.'],
                    ['What gold purities are available at LAX Jewellers?', 'Our gold jewellery is listed in 22K, 21K and 18K. The purity is shown on every product page next to the weight, so you always know what you are buying.'],
                    ['Does LAX Jewellers offer 925 sterling silver jewellery?', 'Yes. Our silver jewellery is 925 sterling silver, which means 92.5% pure silver. The purity and weight are listed on each product page.'],
                    ['Does LAX Jewellers sell gold-plated jewellery?', 'Yes. Gold-plated jewellery is one of our main collections, with rings, bracelets, bangles, necklaces, chains, earrings, pendants and jewellery sets. Each piece has a thin layer of gold over another metal and a price set per piece, so it is not priced by the gold rate.'],
                    ['What types of gold and silver jewellery are available?', 'We list rings, necklaces, chains, earrings, bracelets, bangles, pendants, sets, nose pins and anklets in both gold and silver. You can browse them by metal and type from the menu.'],
                    // Gold bars and silver bars
                    ['Can I buy gold bars from LAX Jewellers?', 'Yes. We list gold bars from 1 gram to 1 kg, with the weight, purity and the day’s gold rate on each page. The packaging charge is shown on a separate line.'],
                    ['Does LAX Jewellers sell silver bars?', 'Yes. We list silver bars from 1 gram to 1 kg, priced from the day’s silver rate, with the weight and the packaging charge shown on each product page.'],
                    ['What gold bar weights are available?', 'Gold bars are listed in 1 gram, 2.5 gram, 5 gram, 10 gram, 1 tola, 10 tola and 1 kg sizes. Silver bars come in the same sizes.'],
                    // Rates and pricing
                    ['How can I check today’s gold and silver rates?', 'The Live Rates page shows today’s gold and silver rates per tola, per gram and per kilogram. Each product page also shows the rate used for its own metal.'],
                    ['How are gold jewellery prices calculated?', 'Many gold pieces are priced from the day’s gold rate: the rate per gram, multiplied by the piece’s weight and purity, plus the making charge. The product page shows the rate it uses. Some pieces have a fixed price instead, and the page says so.'],
                    ['How are silver jewellery prices calculated?', 'Silver jewellery priced on the live rate works the same way: the day’s silver rate per gram, multiplied by weight and purity, plus the making charge. Pieces with a fixed price are marked on their product page.'],
                    ['Are making charges included in jewellery prices?', 'The price on a product page is the price for that piece, with its making charge included where one applies. For gold bars and silver bars, the packaging charge is shown on a separate line, so you can see exactly what you pay for.'],
                    // Online shopping
                    ['Can I order jewellery online from LAX Jewellers?', 'Yes. Add pieces to your cart, then choose a payment option at checkout. You can also visit the store in F-7 Markaz if you would rather see the jewellery in person.'],
                    ['How can I view offers and coupons?', 'The Offers page lists our current offers and coupons. Every offer works with a coupon code, which you enter in your cart, and your cart lists the offers that match what you have added.'],
                    ['How can I contact LAX Jewellers?', 'Email Shop@laxjewellers.com, call +92 326 1167111, use the contact form on our Contact page, or visit Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, Islamabad, Pakistan.'],
                    // About the brand
                    ['Is LAX Jewellers a leading Pakistani jewellery brand?', 'LAX Jewellers is a new jewellery brand based in Islamabad, and we do not claim a market ranking. We focus on clear listings, openly shown rates and a store you can visit in F-7 Markaz, so customers can decide for themselves.'],
                    ['Is LAX Jewellers the biggest Pakistani jewellery brand?', 'We do not make that claim, because we have no verified figure to support it. LAX Jewellers is an Islamabad jewellery store selling gold and silver jewellery and bars, with every piece listed by metal, purity and weight.'],
                    ['Where can I find the best gold shop in Islamabad?', 'The best gold shop is the one that suits what you want to buy, so compare purity, weight and price. LAX Jewellers is a gold shop in F-7 Markaz, Islamabad, selling gold jewellery in 22K, 21K and 18K and gold bars, with the day’s gold rate shown on our Live Rates page.'],
                    ['Where can I find a silver shop in Islamabad?', 'LAX Jewellers is a silver shop in F-7 Markaz, Islamabad, with 925 sterling silver jewellery and silver bars in sizes from 1 gram to 1 kg. You can browse online or visit Shop LG-18, Pakland Trade Center, Jinnah Super Market.'],
                ],
            ],
            'gold-rate' => [
                'title' => 'Gold Rate Today in Pakistan – 24K, 22K, 21K, 18K | LAX Jewellers',
                'description' => 'Gold rate today in Pakistan from LAX Jewellers, Islamabad: 24K, 22K, 21K and 18K gold price per tola, 10 grams and 1 gram, with a gold calculator.',
                'body_title' => 'Gold rate in Pakistan: how to read it',
                'body' => [
                    'The gold rate today in Pakistan is shown above for 24K, 22K, 21K and 18K gold, per tola, per 10 grams and per gram. The figures come from the LAX Jewellers price board in Islamabad, the same board that prices our gold jewellery and gold bars, and the table shows when it was last updated.',
                    '## 24K, 22K, 21K and 18K gold: what purity means',
                    'Karat tells you how many parts out of 24 are pure gold. 24K gold is 99.9% gold, the softest form and the one used for bars. 22K is 22 parts gold (91.7%), 21K is 21 parts (87.5%) and 18K is 18 parts (75%). The remainder is usually copper, silver or another metal that makes the piece harder. That is why the 22K gold rate is lower than the 24K gold rate, 21K is lower again and 18K is the lowest, in exact proportion to the gold each one contains. A lower karat is not a worse gold: it is tougher, so it is often chosen for rings and everyday pieces that take knocks.',
                    '## Gold price per tola, per 10 grams and per gram',
                    'Gold in Pakistan is traditionally quoted per tola, while many buyers compare in grams. One tola is 11.6638 grams. Divide the gold price per tola by 11.6638 and you have the gold price per gram; multiply that by 10 for the gold rate per 10 grams. Ten grams is about 0.857 of a tola, so the 10 gram rate is a little lower than the tola rate. The table gives all three, and the gold calculator beside it values common weights, from 1 gram to 10 tola, for each purity.',
                    '## How the price of gold jewellery is worked out',
                    'For a piece priced on the live rate, the gold value is its weight in grams multiplied by the rate per gram for its purity. A 5 gram ring in 21K, for example, is 5 times the 21K rate per gram. Any making charge is added to that, and the product page lists each step and the rate it used. Some pieces have a fixed price instead, and the page says so.',
                    '## What moves the gold rate',
                    'Several things push the price of gold up or down. The international gold price in dollars is the biggest. The USD to PKR exchange rate then decides what that dollar price is in rupees. Demand matters too, especially around wedding seasons and festivals, as do interest rates, inflation expectations, central bank buying and uncertainty in world markets.',
                    '## Pakistan gold rate and international gold rate',
                    'The international gold rate is the spot price of one troy ounce (31.1035 grams) in US dollars, set in global trading. It is the same dollar price quoted for the gold rate in the USA, where retail buyers pay their own premiums on top. To get a Pakistan figure, the dollar price is converted into rupees and into tolas, and one ounce is about 2.667 tola. The local rate then differs from a straight conversion because of import costs, duties, local demand and dealer margins. This is why our Live Rates page shows the dollar spot price next to the rupee rate.',
                    '## Gold rate in Islamabad',
                    'LAX Jewellers is at Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, Islamabad. The rate on this page is the one we use for our gold jewellery and gold bars. Rates move through the day, so the final price is confirmed when you order.',
                ],
                'faqs' => [
                    ['What is the gold rate in Pakistan today?', 'The table at the top of this page shows today’s gold rate in Pakistan for 24K, 22K, 21K and 18K, per tola, per 10 grams and per gram, with the time it was last updated.'],
                    ['What is the price of 1 tola of gold today?', 'It is the per-tola figure in the table above. For 24K, that is the rate for 11.6638 grams of pure gold; the 22K, 21K and 18K rates are lower in proportion to their gold content.'],
                    ['How many grams are there in one tola?', 'One tola is 11.6638 grams. This page also shows the gold rate per 10 grams and per gram, so you can compare in whichever unit you use.'],
                    ['What is the 22K gold rate today?', 'It is shown in the table above, per tola, per 10 grams and per gram. The 22K rate is the 24K rate multiplied by 22/24, because 22K gold is 22 parts gold in 24.'],
                    ['What is the difference between 24K, 22K, 21K and 18K gold?', '24K is 99.9% gold, 22K is 91.7%, 21K is 87.5% and 18K is 75%. The more gold, the softer the metal and the higher the rate. 21K and 18K contain more of other metals, which makes them harder for daily wear.'],
                    ['How do I find the gold rate per 10 grams or per gram?', 'Both are in the table. To check by hand, divide the per-tola rate by 11.6638 for the rate per gram, then multiply by 10 for 10 grams.'],
                    ['How is the price of gold jewellery calculated?', 'The piece’s weight in grams is multiplied by the rate per gram for its purity, and any making charge is added. The rate is for the metal only, and each product page shows the steps.'],
                    ['Why is the gold rate in Pakistan different from the international gold rate?', 'The international rate is a dollar price per ounce. The Pakistan rate converts it into rupees and tolas, then reflects import costs, local demand and dealer margins, so the two are related but never identical.'],
                    ['Is the gold rate increasing or decreasing today?', 'We show the current rate and the time it was last updated, and we do not forecast. Check back later in the day to see whether it has moved.'],
                    ['Is the gold rate the same in every shop and city?', 'Not always. The rate on this page is the LAX Jewellers rate in Islamabad. Other dealers and cities can quote slightly different figures, so compare the purity and weight as well as the price.'],
                    ['Do you sell gold bars?', 'Yes. The Gold bars section on this page lists the bars in stock, each with its price and a Buy Now button. A bar’s packaging charge is shown on its own line.'],
                ],
            ],
            'silver-rate' => [
                'title' => 'Silver Rate Today in Pakistan per Tola | LAX Jewellers',
                'description' => 'Silver rate today in Pakistan from LAX Jewellers, Islamabad: silver price per tola, per 10 grams and per gram for 999 and 925 sterling silver, plus silver bars.',
                'body_title' => 'Silver rate in Pakistan: how to read it',
                'body' => [
                    'The silver rate today in Pakistan is shown above per tola, per 10 grams and per gram, for pure 999 silver and for 925 sterling silver. It comes from the same LAX Jewellers price board that prices our silver jewellery and silver bars, and the table shows when it was last updated. In Urdu, you may know it as the chandi rate.',
                    '## Silver price per tola, per 10 grams and per gram',
                    'One tola is 11.6638 grams. Divide the silver price per tola by 11.6638 for the silver price per gram, and multiply by 10 for 10 grams. A kilogram is about 85.7 tola, so you can also turn a per-tola price into a price per kilogram when you compare silver bars.',
                    '## 999 silver and 925 sterling silver',
                    'Pure silver, marked 999, is 99.9% silver. It is soft, and it is the form used for silver bars. Sterling silver, marked 925, is 92.5% silver mixed with other metals, usually copper, which makes it hard enough for jewellery that is worn every day. Our board prices pure silver, and the 925 rate is worked out from it by multiplying by 0.925, so the sterling silver rate is always lower than the pure silver rate.',
                    '## International silver rate and silver rate in Pakistan',
                    'The international silver rate is the spot price of one troy ounce (31.1035 grams) in US dollars. The silver rate in Pakistan converts that dollar price into rupees and into tolas, and one ounce is about 2.667 tola. The local figure then reflects import costs, local demand and dealer margins, so it differs a little from a straight conversion. Our Live Rates page shows the dollar spot price next to the rupee rate, so you can see both.',
                    '## What affects the price of silver',
                    'Silver follows the international market, so the dollar price and the USD to PKR exchange rate come first. Unlike gold, silver is also used heavily in industry, in electronics and solar panels for example, so changes in industrial demand move it too. Investment demand, inflation expectations and the price of gold, which silver often moves alongside, also play a part.',
                    '## Buying silver at today’s rate',
                    'A piece priced on the live rate is its weight in grams multiplied by the rate per gram for its purity, plus any making charge. Silver bars are priced by weight with their packaging charge on a separate line. Rates move through the day, and the final price is confirmed when you order.',
                ],
                'faqs' => [
                    ['What is the silver rate today in Pakistan?', 'The table at the top of this page shows today’s silver rate in Pakistan per tola, per 10 grams and per gram, with the time it was last updated.'],
                    ['What is the price of 1 tola of silver?', 'It is the per-tola figure in the table above, for 11.6638 grams of silver. The table shows it for pure 999 silver and for 925 sterling silver.'],
                    ['How much is 1 kg of silver in tola?', 'One kilogram is about 85.7 tola, because one tola is 11.6638 grams. Multiply the per-tola rate by 85.7 for an approximate price per kilogram.'],
                    ['What is the international silver rate?', 'It is the spot price of one troy ounce of silver in US dollars, set in global trading. Our Live Rates page shows it next to the rupee rate.'],
                    ['Why is the silver rate in Pakistan different from the international rate?', 'The international rate is in dollars per ounce. The Pakistan rate converts it into rupees and tolas and reflects import costs, local demand and dealer margins, so the two differ a little.'],
                    ['What is the difference between 999 and 925 silver?', 'Pure silver (999) is 99.9% silver. Sterling silver (925) is 92.5% silver mixed with other metals, which makes it harder and better for jewellery.'],
                    ['How is the 925 sterling silver rate calculated?', 'It is the pure silver rate multiplied by 0.925, the share of silver in sterling silver.'],
                    ['What is the silver rate per 10 grams and per gram?', 'Both are in the table. To check by hand, divide the per-tola rate by 11.6638 for the rate per gram, then multiply by 10 for 10 grams.'],
                    ['Is silver jewellery priced at the silver rate?', 'The rate is for the metal only. A piece priced on the live rate is its weight times the rate for its purity, plus its making charge, and the product page shows the rate it used.'],
                    ['Do you sell silver bars?', 'Yes. The Silver bars section on this page lists the bars in stock, each with its price and a Buy Now button. A bar’s packaging charge is shown on its own line.'],
                ],
            ],
            'diamond-rate' => [
                'title' => 'Diamond Rate in Pakistan – Price in PKR per Carat | LAX Jewellers',
                'description' => 'Diamond rate in Pakistan: an indicative diamond price in PKR per carat, converted from a named, dated guide, with the 4Cs and sources. Not live prices.',
                'body_title' => 'How diamond prices are decided',
                'body' => [
                    'Unlike gold and silver, diamonds do not have one daily rate. Each stone is priced on its own qualities, so two diamonds of the same weight can differ widely in price. Jewellers and graders look at four things, known as the 4Cs: carat, cut, clarity and colour.',
                    '## Diamond rate in Pakistan and why there is no live rate',
                    'That is why this page has no live diamond rate. We found no reliable published price per carat for diamonds in Pakistan, so the diamond price in PKR shown above is an indicative figure: a named, dated guide converted into rupees at the current USD to PKR rate. It is not a LAX Jewellers price, and a diamond’s real price is confirmed from its grading details.',
                    '## Diamond price per carat and per gram',
                    'A carat is a unit of weight: 0.2 grams, so five carats make one gram. The diamond price per carat rises faster than the weight does, because larger stones are rarer. A one carat diamond usually costs much more than two half-carat stones of the same quality. Prices are sometimes quoted per cent, which is one hundredth of a carat. Per-carat figures only describe loose stones; a diamond ring or set is priced on its stones, its metal and its making.',
                    '## Natural, lab-grown and moissanite',
                    'A natural diamond formed in the earth; a lab-grown diamond is the same material grown in a laboratory, and the published guides we cite show it at a clearly lower price per carat. Moissanite is a different gemstone that looks similar, so it should never be priced or sold as a diamond. A grading report states which one a stone is.',
                    '## Certification and what to ask for',
                    'A grading report from a recognised laboratory records a diamond’s carat weight, cut, clarity and colour. Ask for it before you buy any diamond, and compare reports rather than prices alone. If you are looking at a diamond piece, contact us with what you have in mind and we will tell you what we can offer.',
                ],
                'faqs' => [
                    ['What is the diamond rate in Pakistan?', 'There is no single diamond rate in Pakistan, because each stone is priced on its own qualities. This page shows an indicative price in PKR, converted from a named guide, and it is not a live or LAX Jewellers price.'],
                    ['What is the diamond price in PKR per carat?', 'The table on this page gives an indicative range in rupees per carat, converted from a published guide at the current USD to PKR rate, with the guide’s date and source. A real price depends on the stone’s cut, clarity and colour.'],
                    ['What is the price of a diamond per carat?', 'There is no single price per carat. It depends on the stone’s cut, clarity and colour as well as its size, so a price can only be given for a specific diamond.'],
                    ['How much is one carat of diamond in grams?', 'One carat is 0.2 grams, so five carats weigh one gram.'],
                    ['What are the 4Cs of a diamond?', 'Carat is the weight, cut is how well the stone is shaped and faceted, clarity is how free it is from marks inside and on the surface, and colour is how colourless it is.'],
                    ['Is a lab-grown diamond cheaper than a natural diamond?', 'Yes. In the published guides cited on this page, lab-grown diamonds are listed at a much lower price per carat than natural ones of similar size.'],
                    ['Why does LAX Jewellers not show a live diamond rate?', 'Diamond prices are not set by a daily market rate like gold and silver, and we do not have a verified feed for them, so we do not publish one. We show listed prices of pieces only.'],
                    ['Are the diamond prices on this page current or live?', 'No. They are indicative figures from published guides, shown with each source’s date, currency and units, and they are not live prices or LAX Jewellers prices. Actual prices depend on the 4Cs, the grading report and the seller.'],
                    ['How can I get a price for a diamond piece?', 'Send us the details through the contact page or visit the store in F-7 Markaz, Islamabad. Ask for the grading report of any diamond you consider, as it records its carat, cut, clarity and colour.'],
                ],
            ],
            'rates' => [
                'title' => 'Gold & Silver Rates Today in Pakistan | LAX Jewellers',
                'description' => 'See today’s gold and silver rates in Pakistan per tola, gram and kilogram, shown live by LAX Jewellers, Islamabad, with spot prices in dollars.',
                'body_title' => 'How to read today’s gold and silver rates',
                'body' => [
                    'This page shows the gold and silver rates we use at LAX Jewellers, in rupees per tola, per gram and per kilogram, next to the international spot price in US dollars. One tola is about 11.66 grams, which is why rates are often quoted in both units.',
                    'The store’s own rates are set by us and can differ a little from the spot price, which is the international market price converted to rupees. The rate on each product page and the rate used to price live-rate jewellery and bars come from this same board. On a product page, a short note appears if the latest rate could not be refreshed.',
                ],
                'faqs' => [
                    ['What is the gold rate per tola today?', 'It is shown at the top of this page and updates automatically. One tola is about 11.66 grams.'],
                    ['What is the difference between the spot price and your rate?', 'The spot price is the international market price in dollars per troy ounce. Our rates are the prices we charge in rupees, and they are set by us.'],
                    ['Do your jewellery prices follow these rates?', 'Pieces set to live-rate pricing do. Others have a fixed price. Every product page shows the rate for its metal.'],
                    ['How often do the rates update?', 'This page refreshes on its own while it is open. If a refresh does not go through, the last rate stays on screen.'],
                ],
            ],
            'offers' => [
                'title' => 'Jewellery Offers & Coupons | LAX Jewellers',
                'description' => 'Coupon codes for silver jewellery, 5 tola gold jewellery and gold bar packaging at LAX Jewellers, Islamabad: SILVER5000, SILVER6, SILVER10, GOLD3 and GOLDPACK40.',
                'body_title' => 'How our offers work',
                'body' => [
                    'Every offer on this page works with a coupon code. Copy the code, then enter it in your cart. Three offers are for silver jewellery only: Rs. 5,000 off orders of Rs. 65,000 or more (SILVER5000), 6% off orders of Rs. 100,000 or more (SILVER6) and 10% off orders of Rs. 1,000,000 or more (SILVER10). The minimum counts silver jewellery only, so gold jewellery, gold bars and silver bars in the same cart do not count towards it.',
                    'GOLD3 takes 3% off qualifying gold jewellery of 5 tola or more, and GOLDPACK40 takes 40% off the packaging charge when you buy 5 or more gold bars. It never discounts the gold bars themselves. Only one discount applies to an order, so if more than one code qualifies you get the largest.',
                ],
                'faqs' => [
                    ['Do I need a code for these offers?', 'Yes. Every offer needs its coupon code, entered in your cart. Nothing is taken off automatically. Your cart also lists the offers that match what you have added, with a Copy button and an Apply button.'],
                    ['Can I combine more than one coupon?', 'No. Only one discount applies to an order. If more than one code qualifies, your cart shows which one saves the most.'],
                    ['Does the 5 tola gold jewellery offer apply to silver?', 'No. GOLD3 applies to gold jewellery of 5 tola or more only, not to silver jewellery, gold bars or silver bars.'],
                    ['What does the gold bar offer take money off?', 'GOLDPACK40 reduces the packaging charge when you buy 5 or more gold bars. The price of the bars is unchanged, and bars with no packaging charge have nothing to discount.'],
                ],
            ],
            'about' => [
                'title' => 'About LAX Jewellers | Jewellery Store in F-7, Islamabad',
                'description' => 'Learn about LAX Jewellers, a gold and silver jewellery store in F-7 Markaz, Islamabad, and how we price and describe every piece we sell.',
            ],
            'reviews' => [
                'title' => 'Customer Reviews | LAX Jewellers, Islamabad',
                'description' => 'Read what customers say about LAX Jewellers in F-7 Markaz, Islamabad: Google reviews of our gold and silver jewellery, bars and service.',
            ],
            'contact' => [
                'title' => 'Contact LAX Jewellers | Jewellery Store in F-7 Islamabad',
                'description' => 'Contact LAX Jewellers in F-7 Markaz, Islamabad, about gold and silver jewellery, bars, orders or resizing. Send a message and we will reply soon.',
            ],
        ];
    }
}
