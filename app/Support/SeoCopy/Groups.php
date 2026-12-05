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
                'title' => 'Silver Bars Price in Pakistan | LAX Jewellers',
                'description' => 'Buy silver bars in Pakistan from LAX Jewellers, Islamabad. Sizes from 1 gram to 1 kg, with weight, purity and today’s silver rate on each page.',
                'intro' => 'Buy silver bars at LAX Jewellers in Islamabad, in sizes from 1 gram to 1 kg, with today’s silver rate shown on each product page.',
                'body' => [
                    'We list silver bars in the same seven sizes as our gold bars: 1 gram, 2.5 grams, 5 grams, 10 grams, 1 tola, 10 tola and 1 kg. Silver bullion costs far less per gram than gold, so even the larger sizes are reachable for many savers and collectors.',
                    'A silver bar’s price follows the day’s silver rate and its weight, with a premium on top. The rate per tola and per gram is shown on every product page, and the {pkg} packaging charge is listed on its own line. Keep bars in their sealed packaging and handle them by the edges to keep the faces clean.',
                    'Visit LAX Jewellers in F-7 Markaz, Islamabad, or order online. Choose a size below to compare the bars.',
                ],
                'faqs' => [
                    ['Where can I buy silver bars in Islamabad?', 'At LAX Jewellers in F-7 Markaz, Islamabad, or online from this page.'],
                    ['What sizes of silver bars are available?', 'We list 1 gram, 2.5 grams, 5 grams, 10 grams, 1 tola, 10 tola and 1 kg bars.'],
                    ['How is the silver bar price in Pakistan calculated?', 'From the day’s silver rate and the bar’s weight, plus a premium. The rate we use is shown on each product page.'],
                    ['What is the purity of your silver bars?', 'They are listed as 999 silver. The purity appears on every product page.'],
                    ['Is there a packaging charge on silver bars?', 'Yes, {pkg} per bar, shown as its own line in your cart.'],
                ],
                'keywords' => ['Silver Bars in Pakistan', 'Silver Bar Price in Pakistan', 'Buy Silver Bars', 'Silver Bullion', 'Silver Bars in Islamabad'],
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
                    'LAX Jewellers Islamabad is a gold shop and silver shop in F-7 Markaz, selling gold jewellery in Islamabad, silver jewellery in Islamabad, gold bars and silver bars. Rings, necklaces, chains, earrings, bracelets, bangles, pendants, sets, nose pins and anklets are all listed with their metal, purity and weight, so you can compare pieces and know exactly what you are buying.',
                    'Prices are tied to the market where it matters. Many pieces are priced from the day’s gold or silver rate shown on our Live Rates page, with the weight, purity and making charge added, and each product page shows the rate it uses. Gold bars and silver bars are priced the same way, with their packaging charge on a separate line.',
                    'Choosing the best jewellery shop is a personal decision, so we show the purity, weight, rate and price of every piece openly and invite you to compare. You can shop online, view our offers and coupons, or visit the store at Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, to see the jewellery in person.',
                ],
                'faq_title' => 'Frequently asked questions about LAX Jewellers',
                'faq_groups' => [
                    'Location and store' => 4,
                    'Gold and silver jewellery' => 4,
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
                    ['How can I view offers and coupons?', 'The Offers page lists our current offers and coupons. Shopping discounts apply automatically in your cart once it reaches the required amount, and coupon codes are entered in the cart.'],
                    ['How can I contact LAX Jewellers?', 'Email Shop@laxjewellers.com, call +92 326 1167111, use the contact form on our Contact page, or visit Shop LG-18, Pakland Trade Center, Jinnah Super Market, F-7 Markaz, Islamabad, Pakistan.'],
                    // About the brand
                    ['Is LAX Jewellers a leading Pakistani jewellery brand?', 'LAX Jewellers is a new jewellery brand based in Islamabad, and we do not claim a market ranking. We focus on clear listings, openly shown rates and a store you can visit in F-7 Markaz, so customers can decide for themselves.'],
                    ['Is LAX Jewellers the biggest Pakistani jewellery brand?', 'We do not make that claim, because we have no verified figure to support it. LAX Jewellers is an Islamabad jewellery store selling gold and silver jewellery and bars, with every piece listed by metal, purity and weight.'],
                    ['Where can I find the best gold shop in Islamabad?', 'The best gold shop is the one that suits what you want to buy, so compare purity, weight and price. LAX Jewellers is a gold shop in F-7 Markaz, Islamabad, selling gold jewellery in 22K, 21K and 18K and gold bars, with the day’s gold rate shown on our Live Rates page.'],
                    ['Where can I find a silver shop in Islamabad?', 'LAX Jewellers is a silver shop in F-7 Markaz, Islamabad, with 925 sterling silver jewellery and silver bars in sizes from 1 gram to 1 kg. You can browse online or visit Shop LG-18, Pakland Trade Center, Jinnah Super Market.'],
                ],
            ],
            'gold-rate' => [
                'title' => 'Gold Rate Today in Pakistan, 24K to 18K | LAX Jewellers',
                'description' => 'Today’s gold rate in Pakistan from LAX Jewellers, Islamabad: 24K, 22K, 21K and 18K gold per tola, 10 grams and 1 gram, with the time it was last updated.',
                'body_title' => 'How we work out the gold rate',
                'body' => [
                    'The gold rate on this page comes from the same price board we use for every gold product on the site, set per tola for 24K gold. 24K is pure gold, so the 22K, 21K and 18K rates are worked out from it by their gold content: 22K is 22/24 (91.7%), 21K is 21/24 (87.5%) and 18K is 18/24 (75%) of the 24K rate. One tola is 11.6638 grams.',
                    'The rates are for the gold metal, shown per tola, per 10 grams and per gram. The price of a piece of jewellery is its weight times the rate for its purity, plus any making charge, so each product page shows the rate it uses. Rates move with the market, and the final price is confirmed when you order.',
                ],
                'faqs' => [
                    ['What is the gold rate per tola today?', 'The table at the top of this page shows today’s 24K, 22K, 21K and 18K gold rate per tola, with the time it was last updated.'],
                    ['How is the 22K gold rate calculated?', 'It is the 24K rate multiplied by 22/24, because 22K gold is 22 parts gold in 24. The 21K and 18K rates are worked out the same way, with 21/24 and 18/24.'],
                    ['How many grams are there in one tola?', 'One tola is 11.6638 grams. This page also shows the rate per 10 grams and per gram, so you can compare in whichever unit you use.'],
                    ['Is the price of gold jewellery the same as the gold rate?', 'No. The rate is for the metal only. A piece is priced from its weight and purity at the day’s rate, plus its making charge, and the product page shows each step.'],
                    ['Which gold purity should I choose?', '22K has the most gold. 21K and 18K contain more of other metals, which makes them harder, so they are often chosen for everyday wear. Each product page lists its purity and weight.'],
                ],
            ],
            'silver-rate' => [
                'title' => 'Silver Rate Today in Pakistan per Tola | LAX Jewellers',
                'description' => 'Today’s silver rate in Pakistan from LAX Jewellers, Islamabad, per tola, 10 grams and 1 gram, for pure 999 and 925 sterling silver, with the last-updated time.',
                'body_title' => 'How we work out the silver rate',
                'body' => [
                    'The silver rate on this page comes from the same price board we use for every silver product on the site. The board prices pure silver (999), and the 925 sterling silver rate is worked out from it: sterling silver is 92.5% silver, so its rate is 0.925 times the pure silver rate. One tola is 11.6638 grams.',
                    'The rates are for the silver metal, shown per tola, per 10 grams and per gram. The price of a piece is its weight times the rate for its purity, plus any making charge, and bars show their packaging charge on a separate line. Rates move with the market, and the final price is confirmed when you order.',
                ],
                'faqs' => [
                    ['What is the silver rate per tola today?', 'The table at the top of this page shows today’s silver rate per tola, per 10 grams and per gram, with the time it was last updated.'],
                    ['What is the difference between 999 and 925 silver?', 'Pure silver (999) is 99.9% silver. Sterling silver (925) is 92.5% silver mixed with other metals, which makes it harder and better for jewellery.'],
                    ['How is the 925 sterling silver rate calculated?', 'It is the pure silver rate multiplied by 0.925, the share of silver in sterling silver.'],
                    ['Is silver jewellery priced at the silver rate?', 'The rate is for the metal only. A piece priced on the live rate is its weight times the rate for its purity, plus its making charge, and the product page shows the rate it used.'],
                ],
            ],
            'diamond-rate' => [
                'title' => 'Diamond Price Guide: Carat, Cut, Clarity | LAX Jewellers',
                'description' => 'How diamonds are priced: carat, cut, clarity and colour explained by LAX Jewellers, Islamabad. We do not publish a diamond rate; ask for a quote on a piece.',
                'body_title' => 'How diamond prices are decided',
                'body' => [
                    'Unlike gold and silver, diamonds do not have one daily rate. Each stone is priced on its own qualities, so two diamonds of the same weight can differ widely in price. Jewellers and graders look at four things, known as the 4Cs: carat, cut, clarity and colour.',
                    'That is why this page does not show a live diamond rate. We only publish prices we can stand behind, such as the listed price of a piece in our store, and a diamond’s price is confirmed from its grading details. If you are looking at a diamond piece, contact us with what you have in mind and we will tell you what we can offer.',
                ],
                'faqs' => [
                    ['What is the price of a diamond per carat?', 'There is no single price per carat. It depends on the stone’s cut, clarity and colour as well as its size, so a price can only be given for a specific diamond.'],
                    ['What are the 4Cs of a diamond?', 'Carat is the weight, cut is how well the stone is shaped and faceted, clarity is how free it is from marks inside and on the surface, and colour is how colourless it is.'],
                    ['Why does LAX Jewellers not show a live diamond rate?', 'Diamond prices are not set by a daily market rate like gold and silver, and we do not have a verified feed for them, so we do not publish one. We show listed prices of pieces only.'],
                    ['How can I get a price for a diamond piece?', 'Send us the details through the contact page or visit the store in F-7 Markaz, Islamabad. Ask for the grading report of any diamond you consider, as it records its carat, cut, clarity and colour.'],
                ],
            ],            'rates' => [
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
                'description' => 'See current offers on gold and silver jewellery at LAX Jewellers, Islamabad: shopping discounts, 5 tola gold offers and gold bar packaging savings.',
                'body_title' => 'How our offers work',
                'body' => [
                    'Our shopping offers apply on their own in your cart, with no code needed: a fixed amount off from one spending level, and a percentage off from a higher level. If your cart qualifies for both, you get the larger one, not both.',
                    'There are two product offers as well. Gold jewellery of {tola_min} tola or more gets {tola_pct}% off that piece, and buying {pkg_qty} or more gold bars takes {pkg_pct}% off the packaging charge. The bar price itself is never discounted. Coupon codes are separate, and when you have a code and a shopping discount, the larger one applies.',
                ],
                'faqs' => [
                    ['Do I need a code for the shopping discounts?', 'No. They apply automatically when your cart reaches the amount, and the discount appears in your cart and at checkout.'],
                    ['Can I combine a coupon with a shopping discount?', 'No. You get whichever is larger. Your cart tells you if a coupon was not used for that reason.'],
                    ['Does the 5 tola gold jewellery offer apply to silver?', 'No. It applies to gold jewellery of {tola_min} tola or more only, not to silver jewellery or to bars.'],
                    ['What does the gold bar offer take money off?', 'It reduces the packaging charge when you buy {pkg_qty} or more gold bars. The price of the bars is unchanged.'],
                ],
            ],
            'about' => [
                'title' => 'About LAX Jewellers | Jewellery Store in F-7, Islamabad',
                'description' => 'Learn about LAX Jewellers, a gold and silver jewellery store in F-7 Markaz, Islamabad, and how we price and describe every piece we sell.',
            ],
            'contact' => [
                'title' => 'Contact LAX Jewellers | Jewellery Store in F-7 Islamabad',
                'description' => 'Contact LAX Jewellers in F-7 Markaz, Islamabad, about gold and silver jewellery, bars, orders or resizing. Send a message and we will reply soon.',
            ],
        ];
    }
}
