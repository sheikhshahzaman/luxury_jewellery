<?php

namespace App\Support;

/**
 * Starter "Gold Information" guides. They are general explainers: no prices, no market news and no promises.
 * Body text is Markdown; links point at LAX Jewellers pages. Edit or replace any of them in Admin → News & Blog.
 */
class BlogSeed
{
    protected const IMG = 'https://images.unsplash.com/photo-%s?w=1200&q=80';

    /** @return array<int, array<string, string>> */
    public static function articles(): array
    {
        return [
            [
                'slug' => 'gold-purity-explained-24k-22k-21k-18k',
                'title' => 'Gold Purity Explained: 24K, 22K, 21K and 18K',
                'category' => 'Gold basics',
                'image' => sprintf(self::IMG, '1622398925373-3f91b1e275f5'),
                'excerpt' => 'What the karat number means, how much pure gold is in 24K, 22K, 21K and 18K, and which purity suits which kind of piece.',
                'meta_title' => 'Gold Purity Explained: 24K, 22K, 21K, 18K | LAX Jewellers',
                'meta_description' => 'Learn what 24K, 22K, 21K and 18K gold mean, how much pure gold each contains and how to choose the right purity for jewellery.',
                'body' => <<<'MD'
When you shop for gold jewellery in Pakistan, the first thing to check is the purity. Purity is measured in **karats (K)**, and it tells you how many parts out of 24 are pure gold.

## What does karat mean?

A karat is one twenty-fourth part. Pure gold is 24K. A 22K piece has 22 parts gold and 2 parts other metals, such as copper or silver. Those other metals are added on purpose, because pure gold is soft and bends easily.

## Purity of 24K, 22K, 21K and 18K gold

| Karat | Pure gold | Also written as |
|---|---|---|
| 24K | 24/24 = about 99.9% | 999 |
| 22K | 22/24 = about 91.7% | 916 |
| 21K | 21/24 = 87.5% | 875 |
| 18K | 18/24 = 75% | 750 |

The three-digit numbers are fineness marks: parts of gold per thousand. A piece marked 916 is 22K.

## Which purity is used for what?

### 24K gold

24K is the purest form. It is the usual choice for gold bars and coins, where the buyer wants the metal itself. You can see our [gold bars](/gold-bars) listed by weight.

### 22K and 21K gold

These are the purities most often used for jewellery in Pakistan. They hold a high share of gold and are still strong enough to be worn. Browse [gold jewellery](/gold-jewellery) to see the purity listed on every piece.

### 18K gold

18K has more of other metals, which makes it harder. It is often chosen for pieces that carry gemstones or fine settings.

## How purity affects price

The more gold a piece contains, the higher its metal value. The metal value of a lower purity is the 24K rate multiplied by its fraction: 22K is 22/24 of the 24K rate. Our [gold rate page](/gold-rate) shows the 24K, 22K, 21K and 18K rates side by side, and our guide to [how to calculate gold prices in Pakistan](/blogs/how-to-calculate-gold-prices-in-pakistan) shows the full calculation.

## What to look for when buying

* Ask for the purity of the exact piece, in writing on the invoice or product page.
* Look for a purity mark on the piece.
* Compare pieces of the same purity, not just the same weight.

Every product page at LAX Jewellers lists the metal, purity and weight, so you know exactly what you are buying.
MD,
            ],
            [
                'slug' => 'how-to-calculate-gold-prices-in-pakistan',
                'title' => 'How to Calculate Gold Prices in Pakistan',
                'category' => 'Gold rates and pricing',
                'image' => sprintf(self::IMG, '1610375461369-d613b564f4c4'),
                'excerpt' => 'The simple formula behind the price of gold jewellery: rate, weight, purity and making charge, explained step by step.',
                'meta_title' => 'How to Calculate Gold Prices in Pakistan | LAX Jewellers',
                'meta_description' => 'A step-by-step guide to working out the price of gold jewellery in Pakistan from the gold rate, weight, purity and making charge.',
                'body' => <<<'MD'
Gold jewellery is priced from the gold rate of the day, so the same piece can cost a little more or less from one day to the next. The calculation itself is simple once you know the parts.

## The formula

**Price = metal value + making charge (+ wastage and any stones)**

and

**Metal value = gold rate per gram × weight in grams × purity factor**

### Step 1: Start with the 24K rate per gram

Gold rates are usually quoted per tola. One tola is **11.6638 grams**, so the rate per gram is the rate per tola divided by 11.6638. You can see today's figures on our [gold rate page](/gold-rate).

### Step 2: Multiply by the weight

Use the weight of the gold in the piece, in grams. If the weight is given in tola, multiply by 11.6638 to convert it to grams.

### Step 3: Apply the purity factor

The 24K rate is for pure gold, so a lower purity is worth a fraction of it:

* 22K: 22/24
* 21K: 21/24
* 18K: 18/24

For example, a 22K piece uses the 24K per-gram rate multiplied by 22/24.

### Step 4: Add the making charge

The making charge pays for the craftsmanship. It may be a percentage of the metal value or a fixed amount per gram. Read more in our guide to [how gold making charges work](/blogs/how-gold-making-charges-work).

### Step 5: Add wastage and stones, if any

Some pieces include a wastage allowance for metal lost in making, and some carry stones whose cost is added separately.

## An easy check

Write the steps down for any piece you like: rate, weight, purity, making charge. If a jeweller cannot show you these, ask for them. On LAX Jewellers product pages priced from the live rate, the rate used is shown on the page, so you can follow the maths yourself.

## Things to remember

* Rates change, so a price is only valid on the day it is quoted.
* The rate for jewellery buying and the rate for selling gold back are not the same.
* Always compare the same purity and weight when comparing two shops.

Explore [gold jewellery](/gold-jewellery) or check the [gold rate per tola and per gram](/gold-rate) before you decide.
MD,
            ],
            [
                'slug' => 'gold-rate-per-tola-and-per-gram',
                'title' => 'Gold Rate per Tola and per Gram: How They Relate',
                'category' => 'Gold rates and pricing',
                'image' => sprintf(self::IMG, '1624365169364-0640dd10e180'),
                'excerpt' => 'Why gold is quoted per tola in Pakistan, how many grams are in a tola, and how to convert between per-tola, per-10-gram and per-gram rates.',
                'meta_title' => 'Gold Rate per Tola and per Gram Explained | LAX Jewellers',
                'meta_description' => 'How many grams are in a tola, and how to convert the gold rate per tola into the rate per 10 grams and per gram.',
                'body' => <<<'MD'
In Pakistan, gold is most often quoted **per tola**, while many buyers also want the **price per gram** to compare with weights printed on jewellery. Here is how the units fit together.

## What is a tola?

A tola is a traditional unit of weight used across South Asia. In Pakistan one tola is taken as **11.6638 grams**. Some places round it to 11.664 g, which makes only a very small difference.

## Converting between units

* **Rate per gram** = rate per tola ÷ 11.6638
* **Rate per 10 grams** = rate per gram × 10
* **Rate per tola** = rate per gram × 11.6638

So if you know any one of them, you can work out the others.

## Why 24K, 22K, 21K and 18K have different rates

Gold rates are normally quoted for 24K, which is pure gold. A lower purity contains less gold, so its rate is the 24K rate multiplied by its purity fraction: 22K is 22/24, 21K is 21/24 and 18K is 18/24. The [gold rate page](/gold-rate) does this for you and shows each purity per tola, per 10 grams and per gram. It also has a calculator that prices common weights such as 10 tola, 1 tola, 10 grams, 7.5 grams, 5 grams, 2.5 grams and 1 gram.

## Rate versus the price of jewellery

The rate is for the gold metal only. The price you pay for a piece is its weight and purity at the day's rate, plus the making charge and any wastage or stones. Our guide to [how to calculate gold prices in Pakistan](/blogs/how-to-calculate-gold-prices-in-pakistan) walks through it.

## International and local rates

Gold is traded internationally in US dollars per troy ounce (about 31.1035 grams). Local rates in rupees follow the international price and the dollar exchange rate, and shops set their own selling rates. This is why the rate at one shop can differ slightly from another.

## Where to see today's rates

Check the [live rates page](/rates) for the latest gold and silver figures, or open the [gold rate page](/gold-rate) for the purity-by-purity table. If you are buying a bar, see our [gold bars](/gold-bars), listed from 1 gram to 1 kg.
MD,
            ],
            [
                'slug' => 'difference-between-22k-and-24k-gold',
                'title' => 'Difference Between 22K and 24K Gold',
                'category' => 'Gold basics',
                'image' => sprintf(self::IMG, '1758995116383-f51775896add'),
                'excerpt' => 'How 22K and 24K gold differ in purity, strength, colour, use and price, and how to decide which is right for you.',
                'meta_title' => 'Difference Between 22K and 24K Gold | LAX Jewellers',
                'meta_description' => 'Compare 22K and 24K gold: purity, durability, colour, everyday use and price per gram, plus how to choose between them.',
                'body' => <<<'MD'
22K and 24K are the two purities people compare most. They look similar at first glance, but they behave differently and suit different purposes.

## Purity

* **24K** is pure gold, about 99.9% gold (marked 999).
* **22K** is about 91.7% gold (marked 916), with the rest made up of other metals.

## Strength and wear

Pure 24K gold is very soft. It can scratch and bend, which makes it hard to use for jewellery that is worn every day. The other metals in 22K make it harder, so it holds its shape better. For that reason 22K is widely used for [gold jewellery](/gold-jewellery), while 24K is usually bought as bars and coins.

## Colour

24K has a deep, rich yellow. 22K is slightly lighter and its tone depends on which metals are mixed in. Both are recognisably gold.

## Price per gram

Because 24K has more gold, its rate per gram is higher. The 22K rate is 22/24 of the 24K rate. Our [gold rate page](/gold-rate) shows both, so you can compare them for any day. Remember that a piece of jewellery also carries a making charge, which a bar usually does not, and our guide on [how making charges work](/blogs/how-gold-making-charges-work) explains this.

## Which should you choose?

* **For jewellery you will wear often:** 22K or 21K is the practical choice.
* **For holding the metal itself:** 24K [gold bars](/gold-bars) give the most gold per gram.
* **For pieces with fine settings or stones:** a lower purity such as 18K may be used for added strength.

## Do not compare by weight alone

A 10 g piece of 22K holds less pure gold than a 10 g bar of 24K. When comparing two pieces, always compare purity as well as weight. Our guide to [gold purity](/blogs/gold-purity-explained-24k-22k-21k-18k) explains the full range from 24K to 18K.
MD,
            ],
            [
                'slug' => 'gold-jewellery-buying-guide',
                'title' => 'Gold Jewellery Buying Guide: What to Check Before You Buy',
                'category' => 'Buying guides',
                'image' => sprintf(self::IMG, '1783541507490-edb026e2a961'),
                'excerpt' => 'A practical checklist for buying gold jewellery: purity, weight, rate, making charge, stones, invoice and after-sales.',
                'meta_title' => 'Gold Jewellery Buying Guide: A Checklist | LAX Jewellers',
                'meta_description' => 'What to check when buying gold jewellery in Pakistan: purity, weight, the day’s rate, making charges, stones, invoice and returns.',
                'body' => <<<'MD'
Buying gold jewellery is a big purchase, and a few minutes of checking can save a lot of regret. Use this checklist in any shop or online.

## 1. Confirm the purity

Ask for the karat of the exact piece: 24K, 22K, 21K or 18K. It should be stated on the invoice or product page. Our guide to [gold purity](/blogs/gold-purity-explained-24k-22k-21k-18k) explains what each means.

## 2. Check the weight

Gold is priced by weight, so know how many grams the piece weighs. If the piece has stones, ask how much of the weight is stone and how much is gold.

## 3. Compare with the day's rate

The metal value comes from the gold rate of the day. Look at the [gold rate page](/gold-rate) and use our guide to [calculating gold prices](/blogs/how-to-calculate-gold-prices-in-pakistan) to see whether a quote makes sense.

## 4. Ask about the making charge

The making charge is part of the price. Ask whether it is a percentage or a fixed amount per gram, and whether wastage is added separately. See [how making charges work](/blogs/how-gold-making-charges-work).

## 5. Look closely at the piece

* Check clasps, joints and settings.
* Make sure stones are secure.
* For rings, confirm the size and ask about resizing.

## 6. Get a proper invoice

The invoice should list the purity, weight, rate used, making charge and total. Keep it safe, as it helps if you ever sell, exchange or insure the piece.

## 7. Understand the after-sales terms

Ask about returns, exchange, resizing and repairs before you pay, and get the terms in writing.

## 8. Choose the right purity for the use

For everyday wear, 22K or 21K balance gold content and strength. For pieces with delicate settings, 18K is common.

## Shopping at LAX Jewellers

Our product pages show the metal, purity and weight of each piece, and pieces priced from the live rate show the rate they use. You can browse [rings](/gold-jewellery/rings), [necklaces](/gold-jewellery/necklaces), [bangles](/gold-jewellery/bangles) and [earrings](/gold-jewellery/earrings), or visit the store in F-7 Markaz, Islamabad.
MD,
            ],
            [
                'slug' => 'how-gold-making-charges-work',
                'title' => 'How Gold Making Charges Work',
                'category' => 'Gold rates and pricing',
                'image' => sprintf(self::IMG, '1771734065116-61e16b353ded'),
                'excerpt' => 'What the making charge pays for, how it is calculated, and the questions to ask so you know what is in the price.',
                'meta_title' => 'How Gold Making Charges Work | LAX Jewellers',
                'meta_description' => 'What gold making charges and wastage are, how they are added to the price of jewellery, and what to ask before you buy.',
                'body' => <<<'MD'
When you buy gold jewellery, the price is more than the value of the gold. The **making charge** is the part that pays for turning gold into a finished piece.

## What the making charge covers

It pays for the work of designing, casting or shaping, setting, finishing and polishing a piece. A simple plain band takes less work than a detailed filigree necklace, so making charges often differ by design.

## How it is calculated

Shops usually charge it in one of two ways:

* **As a percentage** of the metal value, for example a set percentage on top of the gold value.
* **As a fixed amount per gram** of gold in the piece.

Both are legitimate, but they give different totals, so make sure you compare like with like.

## What is wastage?

Some metal is lost while a piece is made. Wastage is an allowance added for that. Some jewellers include it in the making charge and some show it separately, so ask which applies.

## Where the making charge fits in the price

**Price = gold rate × weight × purity factor + making charge (+ wastage and stones)**

See [how to calculate gold prices in Pakistan](/blogs/how-to-calculate-gold-prices-in-pakistan) for the full steps, and check the day's [gold rate](/gold-rate).

## Questions to ask

* Is the making charge a percentage or a fixed rate per gram?
* Is wastage included, or added separately?
* Does the making charge change if I exchange or sell the piece later?
* Is the charge itemised on the invoice?

## Making charges on bars

Gold bars are priced from the rate and weight, usually with a packaging charge instead of a making charge. At LAX Jewellers, the packaging charge for [gold bars](/gold-bars) is shown on a separate line.

## Seeing the breakdown at LAX Jewellers

Where a piece is priced from the live rate, its product page shows the rate it uses, along with the making and wastage figures that apply to it, so you can see what makes up the total. Browse [gold jewellery](/gold-jewellery) to compare pieces.
MD,
            ],
            [
                'slug' => 'gold-investment-basics',
                'title' => 'Gold Investment Basics: What to Know Before You Start',
                'category' => 'Investing',
                'image' => sprintf(self::IMG, '1761747874830-136049dc2061'),
                'excerpt' => 'A plain-language introduction to holding gold: bars versus jewellery, costs, storage and the risks to understand first.',
                'meta_title' => 'Gold Investment Basics for Beginners | LAX Jewellers',
                'meta_description' => 'An introduction to gold as a store of value: bars versus jewellery, costs, storage and risks. General information, not financial advice.',
                'body' => <<<'MD'
Many people hold gold as a store of value alongside savings. This guide covers the basics. It is general information, **not financial advice**, and gold prices can fall as well as rise.

## Why people hold gold

Gold has been valued for a very long time, it is accepted in many places, and it is a physical asset rather than a promise from a bank or company. Some people hold it to spread their savings across different things.

## Bars versus jewellery

* **Gold bars and coins** are priced mainly on the gold rate and weight, with a small packaging charge for bars. They carry the most gold for the money. See our [gold bars](/gold-bars).
* **Gold jewellery** includes a making charge for craftsmanship. If you later sell the piece, the buyer usually pays for the gold content, not the making charge, so jewellery is better thought of as something to wear and enjoy.

## Costs to understand

* **Buy and sell prices differ.** A shop buys gold at a lower rate than it sells at.
* **Packaging or making charges** are part of what you pay when buying.
* **Storage and insurance** may cost extra if you keep a large amount.

## Keep it safe

Store gold securely, keep the original packaging and assay card for bars, and keep your invoice.

## Know the risks

* The price of gold moves up and down, sometimes quickly.
* Gold does not pay interest or dividends.
* Past performance does not tell you what will happen next.

## Start with the facts

Before buying, look at the current [gold rate per tola and per gram](/gold-rate) and read [how to calculate gold prices](/blogs/how-to-calculate-gold-prices-in-pakistan). Learn about [bullion and bars](/blogs/gold-bars-and-bullion-information) too.

If you are unsure how gold fits your own finances, speak to a qualified financial adviser.
MD,
            ],
            [
                'slug' => 'gold-bars-and-bullion-information',
                'title' => 'Gold Bars and Bullion: What You Should Know',
                'category' => 'Investing',
                'image' => sprintf(self::IMG, '1762463176319-8416bf1e6a8e'),
                'excerpt' => 'Bar sizes, purity, assay cards, packaging and storage: the essentials before you buy a gold bar.',
                'meta_title' => 'Gold Bars and Bullion Information | LAX Jewellers',
                'meta_description' => 'Gold bars and bullion explained: common bar sizes from 1 gram to 1 kg, 24K purity, assay cards, packaging charges and storage.',
                'body' => <<<'MD'
Bullion means gold (or silver) held as metal, usually in the form of bars or coins. Here is what to know before buying a gold bar.

## Common bar sizes

Bars are made in many weights. At LAX Jewellers you will find gold bars from **1 gram to 1 kg**, including 2.5 g, 5 g, 10 g, 1 tola and 10 tola sizes. Browse them in [gold bars](/gold-bars). Smaller bars are easier to buy in stages; larger bars carry more gold per bar.

## Purity

Investment-grade bars are normally 24K, which is pure gold (marked 999). See [gold purity explained](/blogs/gold-purity-explained-24k-22k-21k-18k) for what that means.

## How a bar is priced

A bar is priced from the day's gold rate, multiplied by its weight, plus a packaging charge. You can check the rate on the [gold rate page](/gold-rate). At LAX Jewellers the packaging charge is shown on a separate line.

## Assay cards and packaging

Many bars come sealed with an assay card that records the weight and purity. Keep the bar in its sealed packaging and keep the card, since they help prove what the bar is when you sell it.

## Buying tips

* Buy from a seller you can visit or contact later.
* Check the weight and purity printed on the packaging.
* Get an invoice with the weight, purity and price.
* Compare the packaging charge as well as the rate.

## Storage

Keep bars in a secure place. For larger amounts, think about a bank locker or insured storage.

## Bars compared with jewellery

A bar usually costs less over the gold rate than jewellery, because jewellery includes a making charge. A bar, however, is not for wearing. See [gold investment basics](/blogs/gold-investment-basics) for more on the differences and risks, which include price changes.
MD,
            ],
            [
                'slug' => 'how-to-identify-genuine-gold',
                'title' => 'How to Identify Genuine Gold: Practical Checks',
                'category' => 'Authenticity and care',
                'image' => sprintf(self::IMG, '1598560917807-1bae44bd2be8'),
                'excerpt' => 'Simple checks that help, the tests that are not reliable, and why a professional test is the only sure answer.',
                'meta_title' => 'How to Identify Genuine Gold: Simple Checks | LAX Jewellers',
                'meta_description' => 'How to check whether gold is genuine: purity marks, simple home checks, why some tests mislead, and when to ask for a professional test.',
                'body' => <<<'MD'
Knowing whether gold is genuine protects you when you buy or sell. Some simple checks are useful, but none of the home checks is proof on its own.

## 1. Look for a purity mark

Genuine gold jewellery is usually stamped with its purity, such as 22K or 916, 21K or 875, 18K or 750. A mark is a good sign but a stamp alone can be faked, so buy from a seller you trust. See [gold purity explained](/blogs/gold-purity-explained-24k-22k-21k-18k) for what the marks mean.

## 2. Check the weight and size

Gold is heavy for its size. If a piece feels much lighter than similar pieces of the same weight on paper, ask questions.

## 3. Try a magnet

Gold is not magnetic. If a piece sticks strongly to a magnet, it is not solid gold. But many fake pieces are not magnetic either, so passing this test proves nothing.

## 4. Look for wear and colour changes

Real gold does not rust or turn your skin green. Flaking, a different colour underneath or green marks can point to plating. Remember that some real gold alloys can still react with skin in rare cases.

## Tests to avoid

Home acid kits and scratching on stone can damage your piece, and results are easy to misread. Do not try these at home.

## 5. Ask for a professional test

A jeweller can test purity with a touchstone or an electronic tester, and a laboratory can do an XRF test, which reads the metals in a piece without damaging it. This is the reliable way to confirm purity, especially for old or unmarked pieces.

## 6. Buy from sellers with clear paperwork

Ask for an invoice stating the purity and weight. Buying from a store you can visit again is safer than an unknown seller.

## At LAX Jewellers

Our product pages list the purity and weight of each piece. Browse [gold jewellery](/gold-jewellery) or [gold bars](/gold-bars), or visit us in F-7 Markaz, Islamabad, and ask us about any piece you are considering.
MD,
            ],
            [
                'slug' => 'gold-jewellery-care-and-maintenance',
                'title' => 'Gold Jewellery Care and Maintenance',
                'category' => 'Authenticity and care',
                'image' => sprintf(self::IMG, '1602173574767-37ac01994b2a'),
                'excerpt' => 'How to clean, store and wear gold jewellery so it keeps its shine for years, and what to avoid.',
                'meta_title' => 'Gold Jewellery Care and Maintenance Tips | LAX Jewellers',
                'meta_description' => 'Simple tips to clean, store and protect gold jewellery: gentle cleaning, safe storage, what to avoid and when to visit a jeweller.',
                'body' => <<<'MD'
Gold does not tarnish like silver, but it can get dull, scratched or dirty. A little regular care keeps it looking its best.

## Cleaning at home

1. Mix a few drops of mild soap in warm water.
2. Soak the piece for 10 to 15 minutes.
3. Brush gently with a soft toothbrush, especially around settings and clasps.
4. Rinse in clean water and pat dry with a soft cloth.

## What to avoid

* **Chlorine and bleach.** They can damage the alloy, so remove jewellery before swimming or cleaning.
* **Perfume, hairspray and lotions.** Put them on before you wear your jewellery.
* **Rough handling.** Take off rings and bangles for heavy work or the gym.
* **Harsh polishes.** Use a soft cloth only, unless a jeweller advises otherwise.

## Storing gold jewellery

Keep each piece separately, in a soft pouch or a lined box, so pieces do not scratch each other. Fasten chains so they do not tangle.

## Pieces with stones

If a piece has stones, avoid soaking it for long and be careful with ultrasonic cleaners, which may not suit every stone. Ask your jeweller if you are not sure.

## Lower and higher purity

Higher purity gold, such as 24K, is softer and marks more easily, while 22K, 21K and 18K are harder. See [gold purity explained](/blogs/gold-purity-explained-24k-22k-21k-18k) for the differences.

## When to see a jeweller

* A clasp feels loose or a stone moves.
* A ring has become misshapen.
* You would like a professional clean and check once a year.

## Insurance and records

Keep your invoice and take clear photos of valuable pieces. They help if you ever need to insure, repair or sell them.

Browse our [gold jewellery](/gold-jewellery), including [rings](/gold-jewellery/rings) and [bangles](/gold-jewellery/bangles), or read our [gold jewellery buying guide](/blogs/gold-jewellery-buying-guide).
MD,
            ],
        ];
    }
}
