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
                'body_title' => 'Gold and silver jewellery from LAX Jewellers, Islamabad',
                'body' => [
                    'LAX Jewellers is a jewellery store in F-7 Markaz, Islamabad, selling gold jewellery, silver jewellery, gold bars and silver bars. Rings, necklaces, chains, earrings, bracelets, bangles, pendants, sets, nose pins and anklets are all listed with their metal, purity and weight, so you can compare pieces and know exactly what you are buying.',
                    'Prices are tied to the market where it matters. Many pieces are priced from the day’s gold or silver rate shown on our Live Rates page, with the weight, purity and making charge added, and each product page shows the rate it uses. Bars are priced the same way, with their packaging charge on a separate line.',
                    'You can shop online, view our offers and coupons, or visit the store to see the jewellery in person.',
                ],
                'faqs' => [
                    ['Where is LAX Jewellers located?', 'LAX Jewellers is in F-7 Markaz, Islamabad.'],
                    ['Does LAX Jewellers sell both gold and silver jewellery?', 'Yes. We sell gold jewellery in 22K, 21K and 18K, and silver jewellery in 925 sterling silver, along with gold and silver bars.'],
                    ['Can I buy gold bars from LAX Jewellers?', 'Yes. We list gold bars from 1 gram to 1 kg, with the weight, purity and day’s gold rate on each page.'],
                    ['How do I see today’s gold and silver rates?', 'The Live Rates page shows today’s gold and silver rates per tola, per gram and per kilogram, and each product page shows the rate for its own metal.'],
                    ['Can I order online?', 'Yes. Add pieces to your cart and choose a payment option at checkout.'],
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
