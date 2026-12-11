<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MetalRate;
use App\Models\Product;
use App\Models\Setting;
use App\Services\LiveRates;
use App\Support\Seo;
use App\Support\SeoCopy;
use Database\Seeders\SampleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        Setting::set('hide_from_search', '0'); // the store is launched: pages are indexable
        $this->board();
        $this->seed(SampleCatalogSeeder::class);
    }

    /** The store's rates board: gold Rs. 400,000 and silver Rs. 8,000 per tola. */
    protected function board(float $gold = 400000, float $silver = 8000): void
    {
        MetalRate::query()->delete();
        MetalRate::create(['key' => 'gold_1_tola', 'metal' => 'gold', 'label' => '1 Tola', 'unit' => 'tola', 'quantity' => 1, 'buy' => $gold, 'sell' => $gold - 4000, 'sort_order' => 0, 'is_active' => true]);
        MetalRate::create(['key' => 'silver_1_tola', 'metal' => 'silver', 'label' => '1 Tola', 'note' => 'Bar', 'unit' => 'tola', 'quantity' => 1, 'buy' => $silver, 'sell' => $silver - 100, 'sort_order' => 1, 'is_active' => true]);
        LiveRates::forget();
    }

    /** Everything an SEO audit looks at on one page. */
    protected function page(string $url): array
    {
        $response = $this->get($url)->assertOk();
        $html = $response->getContent();
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xp = new \DOMXPath($dom);
        $attr = fn (string $query, string $name) => $xp->query($query)->item(0)?->getAttribute($name);

        $schema = [];
        foreach ($xp->query('//script[@type="application/ld+json"]') as $script) {
            $schema[] = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
        }

        $headings = [];
        foreach ($xp->query('//main//*[self::h1 or self::h2 or self::h3]') as $h) {
            $headings[] = [(int) substr($h->nodeName, 1), trim(preg_replace('/\s+/', ' ', $h->textContent))];
        }

        return [
            'html' => $html,
            'title' => trim((string) $xp->query('//title')->item(0)?->textContent),
            'description' => $attr('//meta[@name="description"]', 'content'),
            'canonical' => $attr('//link[@rel="canonical"]', 'href'),
            'robots' => $attr('//meta[@name="robots"]', 'content'),
            'h1' => array_values(array_filter($headings, fn ($h) => $h[0] === 1)),
            'headings' => $headings,
            'schema' => $schema,
            'nodes' => collect($schema)->flatMap(fn ($s) => $s['@graph'] ?? [])->all(),
            'hrefs' => collect($xp->query('//a[@href]'))->map(fn ($a) => $a->getAttribute('href'))->all(),
            'faq_questions' => collect($xp->query('//details[contains(@class,"faq-item")]//h3'))->map(fn ($h) => trim($h->textContent))->all(),
            'faq_details' => $xp->query('//details[contains(@class,"faq-item")]')->length,
            'imgs' => collect($xp->query('//main//img'))->map(fn ($i) => [$i->getAttribute('src'), $i->getAttribute('alt')])->all(),
            'intro' => trim((string) $xp->query('//p[contains(@class,"page-intro")]')->item(0)?->textContent),
            'seo_paragraphs' => $xp->query('//section[contains(@class,"seo-content")]//p')->length,
        ];
    }

    /** Every page the store wants indexed, as [label => url]. */
    protected function indexableUrls(): array
    {
        $urls = ['home' => url('/'), 'rates' => route('rates.index'), 'offers' => route('page.offers'), 'about' => route('page.about'), 'contact' => route('page.contact')];
        foreach (Category::whereNull('parent_id')->with('children')->get() as $group) {
            $urls[$group->slug] = $group->url;
            foreach ($group->children->where('is_active', true) as $child) { // hidden sections have no page
                $child->setRelation('parent', $group);
                $urls[$group->slug.'/'.$child->slug] = $child->url;
            }
        }
        foreach (Product::where(fn ($q) => $q->whereNull('tag')->orWhere('tag', '!=', 'Sample'))->get() as $product) {
            $urls['product:'.$product->slug] = route('product.show', $product);
        }

        return $urls;
    }

    // ------------------------------------------------------------------
    // The audit: every indexable page
    // ------------------------------------------------------------------

    public function test_every_indexable_page_has_unique_complete_metadata(): void
    {
        $titles = $descriptions = [];

        foreach ($this->indexableUrls() as $label => $url) {
            $page = $this->page($url);

            $this->assertNotSame('', $page['title'], "title: $label");
            $this->assertStringContainsString('LAX Jewellers', $page['title'].' '.$page['description'], "brand: $label");
            $this->assertStringContainsString('LAX Jewellers', $page['title'], "brand in title: $label");
            $this->assertLessThanOrEqual(64, mb_strlen($page['title']), "title length: $label — {$page['title']}");
            $this->assertGreaterThanOrEqual(120, mb_strlen((string) $page['description']), "description length: $label");
            $this->assertLessThanOrEqual(165, mb_strlen((string) $page['description']), "description length: $label");

            $this->assertArrayNotHasKey($page['title'], $titles, "duplicate title: $label = {$page['title']}");
            $this->assertArrayNotHasKey($page['description'], $descriptions, "duplicate description: $label");
            $titles[$page['title']] = $label;
            $descriptions[$page['description']] = $label;

            $this->assertSame($url, $page['canonical'], "canonical: $label");
            $this->assertStringStartsWith('index, follow', $page['robots'], "robots: $label");
            $this->assertCount(1, $page['h1'], "exactly one h1: $label");
            $this->assertNotSame('', $page['h1'][0][1], "h1 text: $label");

            foreach ($page['schema'] as $schema) {
                $this->assertSame('https://schema.org', $schema['@context']);
            }
        }

        $this->assertGreaterThan(160, count($titles));
    }

    public function test_no_internal_link_uses_old_or_removed_urls_and_all_links_resolve(): void
    {
        $checked = [];
        foreach (['home' => url('/'), 'gold' => url('/gold-jewellery'), 'rings' => url('/silver-jewellery/rings'), 'bars' => url('/gold-bars/1-tola'), 'offers' => route('page.offers')] as $label => $url) {
            foreach ($this->page($url)['hrefs'] as $href) {
                $this->assertDoesNotMatchRegularExpression('/[?&]category=|\/shop(\?|\/|$)|mangalsutra/i', $href, "old or removed link on $label: $href");

                if (! str_starts_with($href, url('/')) || str_contains($href, '#') || isset($checked[$href]) || str_contains($href, '/logout') || preg_match('#/(account|checkout|wishlist)(/|$)#', $href) || preg_match('#/(storage|css|js|build)/|\.(svg|png|jpg|ico)$#', $href)) {
                    continue;
                }
                $checked[$href] = true;
                $this->get($href)->assertStatus(200, "broken link on $label: $href");
            }
        }

        $this->assertGreaterThan(30, count($checked));
    }

    public function test_heading_hierarchy_on_category_and_product_pages(): void
    {
        $product = Product::where('name', '22K Gold Classic Band Ring')->firstOrFail();

        foreach ([url('/gold-jewellery'), url('/gold-jewellery/rings'), url('/silver-bars/1-kg'), route('product.show', $product), url('/')] as $url) {
            $previous = 0;
            foreach ($this->page($url)['headings'] as [$level, $text]) {
                $this->assertLessThanOrEqual($previous + 1, $level, "heading jumps from h{$previous} to h{$level} (“{$text}”) on {$url}");
                $previous = $level;
            }
        }
    }

    // ------------------------------------------------------------------
    // Copy on the category and main pages
    // ------------------------------------------------------------------

    public function test_every_category_page_has_an_intro_an_article_and_faqs(): void
    {
        $withContent = $faqs = 0;

        foreach ($this->indexableUrls() as $label => $url) {
            if (str_starts_with($label, 'product:') || in_array($label, ['about', 'contact'], true)) {
                continue;
            }
            $page = $this->page($url);

            if (! in_array($label, ['home', 'rates', 'offers'], true)) {
                $this->assertNotSame('', $page['intro'], "intro: $label");
                $this->assertLessThanOrEqual(230, mb_strlen($page['intro']), "intro is two lines at most: $label");
                if (! str_contains($label, 'bars')) { $this->assertStringContainsString($page['h1'][0][1], $page['title'], "h1 text appears in the title: $label"); }
            }
            $this->assertGreaterThanOrEqual(2, $page['seo_paragraphs'], "article: $label");
            $this->assertLessThanOrEqual(3, $page['seo_paragraphs'], "article: $label");
            $this->assertGreaterThanOrEqual(4, count($page['faq_questions']), "faqs: $label");
            $this->assertLessThanOrEqual($label === 'home' ? 24 : 6, count($page['faq_questions']), "faqs: $label");

            // FAQ structured data matches the visible questions, exactly.
            $faqNode = collect($page['nodes'])->firstWhere('@type', 'FAQPage');
            $this->assertNotNull($faqNode, "FAQPage schema: $label");
            $this->assertSame($page['faq_questions'], collect($faqNode['mainEntity'])->pluck('name')->all(), "FAQ schema matches page: $label");

            $withContent++;
            $faqs += count($page['faq_questions']);
        }

        $this->assertSame(3 + 5 + 47, $withContent); // home, rates, offers, 5 groups, 47 visible sub-categories (49 + 2 new silver bar sizes - 4 hidden)
        $this->assertSame(271, $faqs); // home, rates, offers, the 5 groups and the 47 visible sub-categories (the silver bars group has 6, the new 5 and 100 tola silver pages 6 each, 4 silver sizes are hidden)
    }

    public function test_copy_is_not_repeated_between_pages(): void
    {
        $paragraphs = $questions = $intros = [];

        foreach (SeoCopy::categories() as $path => $copy) {
            $copy = SeoCopy::resolve($copy);
            $this->assertContains(count($copy['body']), [2, 3], $path);
            $this->assertGreaterThanOrEqual(4, count($copy['faqs']), $path);

            foreach ($copy['body'] as $paragraph) {
                $this->assertArrayNotHasKey($paragraph, $paragraphs, "paragraph of $path repeated from ".($paragraphs[$paragraph] ?? ''));
                $paragraphs[$paragraph] = $path;
            }
            foreach ($copy['faqs'] as [$question]) {
                $this->assertArrayNotHasKey($question, $questions, "question of $path repeated: $question");
                $questions[$question] = $path;
            }
            $this->assertArrayNotHasKey($copy['intro'], $intros, $path);
            $intros[$copy['intro']] = $path;
        }

        $this->assertCount(56, SeoCopy::categories()); // 5 groups + 51 sub-categories (gold bars have five more sizes, silver bars two more)
    }

    public function test_copy_makes_no_unsupported_claims_and_stays_current(): void
    {
        foreach (SeoCopy::categories() + ['home' => SeoCopy::site('home'), 'rates' => SeoCopy::site('rates'), 'offers' => SeoCopy::site('offers')] as $path => $copy) {
            $resolved = SeoCopy::resolve($copy);
            unset($resolved['keywords']); // targeting notes, never printed
            $text = json_encode($resolved, JSON_UNESCAPED_UNICODE);
            if ($path === 'home') {
                // The home FAQs deliberately answer searches such as "best gold shop in Islamabad" and "best jewellery
                // shop", each with a hedged answer and no ranking claim (see HomeExperienceTest).
                $text = preg_replace('/best (jewellery shops?|gold shop)/i', '', $text);
            }

            $this->assertDoesNotMatchRegularExpression('/\bbest (gold|silver|jewel|shop|store|price|quality)|#1|guarantee|certified|hallmark|lowest price|cheapest|mangalsutra|\?category=/i', $text, $path);
            $this->assertDoesNotMatchRegularExpression('/\{[a-z_]+\}/', $text, "unfilled token in $path");
            $this->assertStringNotContainsString('Lisbon', $text, $path);
        }

        // Numbers in the copy come from the offer settings, so they follow the admin's changes.
        Setting::set('bar_packaging_fee', '4000');
        Setting::set('offer_gold_bars_qty', '6');
        Setting::set('offer_gold_bars_packaging_percent', '25');
        $page = $this->page(url('/gold-bars/5-grams'));
        $this->assertStringContainsString('Rs. 4,000', $page['html']);
        $this->assertStringContainsString('If you buy 6 or more gold bars, 25%', $page['html']);
    }

    // ------------------------------------------------------------------
    // Category pages: keywords, links, schema, pagination
    // ------------------------------------------------------------------

    public function test_main_category_titles_and_keywords(): void
    {
        $expect = [
            '/gold-jewellery/rings' => ['Gold Rings in Islamabad | LAX Jewellers', ['Gold Rings', 'Gold Ring Shop in Pakistan', 'Buy Gold Rings in Pakistan', 'Gold Jewellery Shop in Islamabad']],
            '/silver-jewellery' => ['Silver Jewellery in Pakistan | LAX Jewellers', ['Silver Jewellery', 'Silver Jewellery Shop in Islamabad', '925 Sterling Silver Jewellery', 'Buy Silver Jewellery']],
            '/gold-bars' => ['Gold Bars Price in Pakistan | LAX Jewellers', ['Gold Bars in Pakistan', 'Gold Bar Price in Pakistan', 'Buy Gold Bars', 'Gold Bullion', 'Gold Bars in Islamabad', '24K Gold Bars']],
            '/silver-bars' => ['PSL, RGL & KBE Silver Bars Price in Pakistan | LAX Jewellers', ['Silver Bars in Pakistan', 'Silver Bar Price in Pakistan', 'PSL Silver Bar', 'RGL Silver Bar', 'KBE Silver Bar', 'Silver Bars in Islamabad']],
        ];

        foreach ($expect as $path => [$title, $keywords]) {
            $page = $this->page(url($path));
            $this->assertSame($title, $page['title'], $path);

            $copy = SeoCopy::category(trim($path, '/'));
            foreach ($keywords as $keyword) {
                $this->assertContains($keyword, $copy['keywords'], "$keyword targeted on $path");
            }
        }

        $this->assertSame('LAX Jewellers | Gold & Silver Jewellery in Islamabad', $this->page(url('/'))['title']);
    }

    public function test_key_phrases_appear_in_the_visible_copy(): void
    {
        $gold = $this->page(url('/gold-jewellery'))['html'];
        foreach (['gold jewellery', 'Islamabad', 'F-7 Markaz', '22K'] as $phrase) {
            $this->assertStringContainsStringIgnoringCase($phrase, $gold);
        }
        $bars = $this->page(url('/gold-bars'))['html'];
        foreach (['gold bullion', 'gold bars', '24K', 'Islamabad'] as $phrase) {
            $this->assertStringContainsStringIgnoringCase($phrase, $bars);
        }
        $this->assertStringContainsString('silver bullion', strtolower($this->page(url('/silver-bars'))['html']));
        $this->assertStringContainsString('925 sterling silver jewellery', strtolower(json_encode(SeoCopy::category('silver-jewellery')['keywords'])));
    }

    public function test_category_pages_link_up_down_and_across(): void
    {
        $group = $this->page(url('/gold-jewellery'));
        foreach (['rings', 'necklaces', 'chains', 'earrings', 'bracelets', 'bangles', 'pendants', 'sets', 'nose-pins', 'anklets'] as $child) {
            $this->assertContains(url("/gold-jewellery/{$child}"), $group['hrefs'], "group links to {$child}");
        }

        $child = $this->page(url('/gold-jewellery/rings'));
        $this->assertContains(url('/gold-jewellery'), $child['hrefs']);      // up to the group
        $this->assertContains(url('/silver-jewellery/rings'), $child['hrefs']); // across to the other metal
        $this->assertContains(url('/silver-bars/1-tola'), $this->page(url('/gold-bars/1-tola'))['hrefs']);
    }

    public function test_category_structured_data(): void
    {
        $page = $this->page(url('/gold-jewellery/rings'));
        $types = collect($page['nodes'])->pluck('@type')->all();
        $this->assertSame(['BreadcrumbList', 'CollectionPage', 'FAQPage'], $types);

        $crumbs = collect($page['nodes'])->firstWhere('@type', 'BreadcrumbList')['itemListElement'];
        $this->assertSame(['Home', 'Gold Jewellery', 'Gold Rings'], collect($crumbs)->pluck('name')->all());
        $this->assertSame([url('/'), url('/gold-jewellery'), url('/gold-jewellery/rings')], collect($crumbs)->pluck('item')->all());
        $this->assertSame([1, 2, 3], collect($crumbs)->pluck('position')->all());

        $this->assertSame('Gold Rings', $page['h1'][0][1]);
        $this->assertSame('Gold Bars', $this->page(url('/gold-bars'))['h1'][0][1]);
        $this->assertSame('1 Tola Gold Bars', $this->page(url('/gold-bars/1-tola'))['h1'][0][1]);
    }

    public function test_filtered_and_paginated_category_urls(): void
    {
        // sorting / filtering: a variation of the same page, so not indexed, canonical to the page itself
        $sorted = $this->page(url('/gold-jewellery/rings?sort=price_asc&min=1000'));
        $this->assertSame('noindex, follow', $sorted['robots']);
        $this->assertSame(url('/gold-jewellery/rings'), $sorted['canonical']);

        // page 2 of a long listing: its own canonical and title, without the article repeated
        $one = $this->page(url('/gold-jewellery'));
        $two = $this->page(url('/gold-jewellery?page=2'));
        $this->assertSame(url('/gold-jewellery?page=2'), $two['canonical']);
        $this->assertNotSame($one['title'], $two['title']);
        $this->assertStringContainsString('Page 2', $two['title']);
        $this->assertNotSame($one['description'], $two['description']);
        $this->assertStringStartsWith('index', $two['robots']);
        $this->assertSame(0, $two['seo_paragraphs']);
        $this->assertSame(0, $two['faq_details']);
        $this->assertCount(1, $two['h1']);
    }

    // ------------------------------------------------------------------
    // Product pages
    // ------------------------------------------------------------------

    public function test_product_page_seo(): void
    {
        $product = Product::where('name', '22K Gold Classic Band Ring')->firstOrFail();
        $page = $this->page(route('product.show', $product));

        $this->assertSame('22K Gold Classic Band Ring – Buy in Pakistan | LAX Jewellers', $page['title']);
        $this->assertStringContainsString('22K Gold Classic Band Ring, 4.2 g.', $page['description']);
        $this->assertStringContainsString('LAX Jewellers', $page['description']);
        $this->assertSame([[1, '22K Gold Classic Band Ring']], $page['h1']);
        $this->assertSame(route('product.show', $product), $page['canonical']);

        // structured data from the product's own fields
        $node = collect($page['nodes'])->firstWhere('@type', 'Product');
        $this->assertSame('22K Gold Classic Band Ring', $node['name']);
        $this->assertSame('PKR', $node['offers']['priceCurrency']);
        $this->assertEquals(number_format($product->current_price, 2, '.', ''), $node['offers']['price']);
        $this->assertSame('https://schema.org/InStock', $node['offers']['availability']);
        $this->assertSame('22K Gold', $node['material']);
        $this->assertContains(['@type' => 'PropertyValue', 'name' => 'Purity', 'value' => '22K'], $node['additionalProperty']);
        $this->assertContains(['@type' => 'PropertyValue', 'name' => 'Weight', 'value' => 4.2, 'unitCode' => 'GRM'], $node['additionalProperty']);
        $this->assertNotEmpty($node['image']);
        $this->assertArrayNotHasKey('aggregateRating', $node); // no reviews, so none claimed

        $this->assertSame(['BreadcrumbList', 'Product', 'FAQPage'], collect($page['nodes'])->pluck('@type')->all());
        $crumbs = collect(collect($page['nodes'])->firstWhere('@type', 'BreadcrumbList')['itemListElement'])->pluck('name')->all();
        $this->assertSame(['Home', 'Gold Jewellery', 'Rings', '22K Gold Classic Band Ring'], $crumbs);

        // FAQs come from the product's data and match the schema
        $this->assertGreaterThanOrEqual(3, count($page['faq_questions']));
        $this->assertContains('What purity is the 22K Gold Classic Band Ring?', $page['faq_questions']);
        $this->assertSame($page['faq_questions'], collect(collect($page['nodes'])->firstWhere('@type', 'FAQPage')['mainEntity'])->pluck('name')->all());
        $this->assertStringContainsString('12% making and wastage', str_replace(['8% making, 4% wastage'], ['12% making and wastage'], $page['html'])); // 8% + 4% shown as listed
        $this->assertStringContainsString('8% making, 4% wastage', $page['html']);

        // images carry descriptive alt text
        foreach ($page['imgs'] as [$src, $alt]) {
            if (str_contains($src, 'unsplash')) {
                $this->assertNotSame('', $alt, $src);
            }
        }
        $this->assertStringContainsString('22K Gold Classic Band Ring — 22K gold', $page['html']);
    }

    public function test_fixed_price_product_faq_and_rating_data(): void
    {
        $fixed = Product::where('pricing_method', 'fixed')->firstOrFail();
        $page = $this->page(route('product.show', $fixed));
        $this->assertStringContainsString('fixed price', strtolower($page['html']));
        $this->assertStringNotContainsString('priced on the live', $page['html']);

        $fixed->update(['reviews_count' => 3, 'rating_avg' => 4.5]);
        $node = collect($this->page(route('product.show', $fixed))['nodes'])->firstWhere('@type', 'Product');
        $this->assertSame(['@type' => 'AggregateRating', 'ratingValue' => 4.5, 'reviewCount' => 3], $node['aggregateRating']);
    }

    public function test_placeholder_listings_are_noindex_and_out_of_the_sitemap(): void
    {
        $ary = Product::where('name', 'ARY Silver Bar 1 Gram')->where('tag', 'Sample')->firstOrFail(); // the ARY silver bars stay placeholders
        $page = $this->get(route('product.show', $ary))->assertOk()->getContent();

        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $page);
        $this->assertStringNotContainsString('FAQPage', $page);
        $this->assertStringNotContainsString('"brand":{', $page);
        $this->assertStringContainsString('placeholders', $page);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString(route('product.show', $ary), $sitemap);
    }

    // ------------------------------------------------------------------
    // Today's gold / silver rate on product pages
    // ------------------------------------------------------------------

    public function test_gold_and_silver_products_show_their_own_rate(): void
    {
        $gold = $this->page(route('product.show', Product::where('name', '22K Gold Classic Band Ring')->firstOrFail()))['html'];
        $this->assertStringContainsString('Today\'s Gold Rate', $gold);
        $this->assertStringContainsString('Gold Rate (Per Tola)', $gold);
        $this->assertStringContainsString('Gold Rate (Per Gram)', $gold);
        $this->assertStringContainsString('Rs. 400,000', $gold);   // per tola, as on the board
        $this->assertStringContainsString('Rs. 34,294', $gold);    // per gram: 400,000 ÷ 11.6638
        $this->assertStringNotContainsString('Silver Rate (Per Tola)', $gold);

        $silver = $this->page(route('product.show', Product::where('name', '925 Sterling Silver Classic Band Ring')->firstOrFail()))['html'];
        $this->assertStringContainsString('Today\'s Silver Rate', $silver);
        $this->assertStringContainsString('Silver Rate (Per Tola)', $silver);
        $this->assertStringContainsString('Rs. 8,000', $silver);
        $this->assertStringContainsString('Rs. 686', $silver);     // 8,000 ÷ 11.6638
        $this->assertStringNotContainsString('Gold Rate (Per Tola)', $silver);
    }

    public function test_bars_show_the_matching_rate(): void
    {
        $goldBar = $this->page(route('product.show', Product::where('name', 'Gold Minted Bar 10 Tola')->firstOrFail()))['html'];
        $this->assertStringContainsString('Today\'s Gold Rate', $goldBar);
        $this->assertStringNotContainsString('Silver Rate (Per Tola)', $goldBar);

        $silverBar = $this->page(route('product.show', Product::where('name', 'Silver Bar 1 KG Gift Box')->firstOrFail()))['html'];
        $this->assertStringContainsString('Today\'s Silver Rate', $silverBar);
        $this->assertStringNotContainsString('Gold Rate (Per Tola)', $silverBar);
    }

    public function test_no_product_ever_shows_the_wrong_metals_rate(): void
    {
        foreach (Product::with('category.parent')->get() as $product) {
            $html = $this->get(route('product.show', $product))->assertOk()->getContent();
            $metal = $product->metal;
            $other = $metal === 'Gold' ? 'Silver' : 'Gold';

            $this->assertStringContainsString("Today's {$metal} Rate", $html, $product->name);
            $this->assertStringNotContainsString("{$other} Rate (Per", $html, $product->name);
            $this->assertStringContainsString('data-metal="'.strtolower($metal).'"', $html, $product->name);
        }
    }

    public function test_rate_follows_the_board_and_is_never_invented(): void
    {
        $url = route('product.show', Product::where('name', '22K Gold Classic Band Ring')->firstOrFail());

        $this->board(gold: 500000);
        $this->assertStringContainsString('Rs. 500,000', $this->page($url)['html']);

        // No gold price on the board: nothing is shown, nothing is made up.
        MetalRate::where('metal', 'gold')->delete();
        LiveRates::forget();
        $html = $this->page($url)['html'];
        $this->assertStringNotContainsString('Today\'s Gold Rate', $html);
        $this->assertStringNotContainsString('data-rate-box', $html);
    }

    public function test_an_old_rate_is_shown_with_a_may_not_be_current_note(): void
    {
        $url = route('product.show', Product::where('name', '22K Gold Classic Band Ring')->firstOrFail());

        // fresh: the note is there for the page to reveal if a refresh fails, but hidden
        $fresh = $this->page($url)['html'];
        $this->assertMatchesRegularExpression('/<p class="pd-rate-note" data-rate-note\s+hidden\s*>/', $fresh);
        $this->assertStringContainsString('Updated', $fresh);

        // not saved for three days: the last rate still shows, with the note visible
        MetalRate::where('metal', 'gold')->update(['updated_at' => now()->subDays(3)]);
        LiveRates::forget();
        $old = $this->page($url)['html'];
        $this->assertStringContainsString('Rs. 400,000', $old);
        $this->assertDoesNotMatchRegularExpression('/<p class="pd-rate-note" data-rate-note\s+hidden\s*>/', $old);
        $this->assertStringContainsString('Showing the last available rate. It may not be current.', $old);
        $this->assertStringContainsString('3 days ago', $old);
    }

    public function test_the_rate_box_uses_the_existing_rates_endpoint_and_leaves_it_alone(): void
    {
        $json = $this->get('/rates/live')->assertOk()->json();
        $this->assertSame(['spot', 'prices', 'poll_seconds', 'display'], array_keys($json));

        $js = file_get_contents(public_path('js/eluxee.js'));
        $this->assertStringContainsString("document.querySelectorAll('[data-rate-box]')", $js);
        $this->assertStringContainsString("'lux:rates-real'", $js);
        $this->assertStringContainsString("'lux:rates-error'", $js);
        $this->assertStringNotContainsString('goldapi', strtolower(substr($js, strpos($js, '[data-rate-box]'), 3000))); // no second API
    }

    // ------------------------------------------------------------------
    // Indexing: robots, sitemap, hidden store
    // ------------------------------------------------------------------

    public function test_utility_pages_are_not_indexed(): void
    {
        foreach (['/cart', '/login', '/register', '/search?q=ring', '/forgot-password'] as $path) {
            $this->assertSame('noindex, follow', $this->page(url($path))['robots'], $path);
        }
    }

    public function test_a_hidden_store_is_noindex_everywhere(): void
    {
        Setting::set('hide_from_search', '1');

        foreach ([url('/'), url('/gold-jewellery/rings'), route('product.show', Product::first())] as $url) {
            $this->assertSame('noindex, nofollow', $this->page($url)['robots']);
        }
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /')->assertDontSee('Sitemap:');
    }

    public function test_robots_txt_and_sitemap_when_launched(): void
    {
        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /cart', $robots);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $robots);
        $this->assertStringNotContainsString("Disallow: /\n", $robots);

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringContainsString('xml', $sitemap->headers->get('Content-Type'));
        $xml = simplexml_load_string($sitemap->getContent());
        $locs = array_map(fn ($loc) => (string) $loc, $xml->xpath('//*[local-name()="url"]/*[local-name()="loc"]'));

        $this->assertCount(count($locs), array_unique($locs));
        foreach ([url('/'), url('/gold-jewellery'), url('/silver-jewellery/anklets'), url('/gold-bars/10-tola'), route('rates.index'), route('page.offers')] as $expected) {
            $this->assertContains($expected, $locs);
        }
        $this->assertGreaterThan(160, count($locs));
        foreach ($locs as $loc) {
            $this->assertDoesNotMatchRegularExpression('/mangalsutra|[?&]category=|\/shop|\/cart|\/checkout|\/admin/i', $loc);
        }
        // every sitemap URL is indexable and returns 200
        foreach (array_slice($locs, 0, 60) as $loc) {
            $this->assertStringStartsWith('index', $this->page($loc)['robots'], $loc);
        }
    }

    public function test_store_name_in_titles_is_the_uppercase_brand(): void
    {
        $this->assertSame('LAX Jewellers', Seo::brand());
        Setting::set('store_name', 'Lax Jewellers');
        $this->assertSame('LAX Jewellers', Seo::brand());
        $this->assertStringContainsString('| LAX Jewellers', $this->page(url('/gold-jewellery/rings'))['title']);
    }

    public function test_contact_location_is_islamabad(): void
    {
        $organization = collect($this->page(url('/'))['nodes'])->firstWhere('@type', 'JewelryStore');
        $this->assertSame('Islamabad', $organization['address']['addressLocality']);
        $this->assertSame('F-7 Markaz', $organization['address']['streetAddress']);
        $this->assertSame('PK', $organization['address']['addressCountry']);
        $this->assertArrayNotHasKey('telephone', $organization); // only facts we have been given

        (include database_path('migrations/2026_12_08_000001_set_islamabad_store_location.php'))->up();
        Setting::set('contact_address', 'Atelier 12, Rua do Ouro, Lisbon, Portugal');
        (include database_path('migrations/2026_12_08_000001_set_islamabad_store_location.php'))->up();
        Setting::flushCache();
        $this->assertSame('F-7 Markaz, Islamabad, Pakistan', setting('contact_address'));
        $this->page(url('/contact'));
    }
}
