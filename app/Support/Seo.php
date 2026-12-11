<?php

namespace App\Support;

use App\Http\Middleware\SearchEngineVisibility;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Everything the page <head> and the SEO sections need: titles, descriptions, canonical URLs,
 * robots directives, structured data (JSON-LD), breadcrumbs, and the written copy for each page.
 *
 * Category and main-page copy is hand-written (SeoCopy). Product pages are built from the
 * product's own database fields, so nothing is invented: name, metal, purity, weight, how it is
 * priced, its stock and its reviews.
 */
class Seo
{
    public const LOCALITY = 'F-7 Markaz';

    public const CITY = 'Islamabad';

    public const COUNTRY = 'PK';

    /** Longest title / description we aim for before cutting at a word. */
    public const TITLE_MAX = 62;

    public const DESCRIPTION_MAX = 160;

    /** "LAX Jewellers" (upper-case LAX) whatever case the store name is saved in. */
    public static function brand(): string
    {
        $name = trim((string) setting('store_name', 'LAX Jewellers'));

        return strcasecmp($name, 'lax jewellers') === 0 ? 'LAX Jewellers' : $name;
    }

    // ------------------------------------------------------------------
    // Head tags
    // ------------------------------------------------------------------

    /** The page's own URL without tracking, filter or sort parameters; only ?page=N on listings. */
    public static function canonical(): string
    {
        $url = url()->current();
        $page = (int) request()->query('page', 1);

        if ($page > 1 && request()->routeIs('shop.category')) {
            $url .= '?page='.$page;
        }

        return $url;
    }

    /** index/noindex for the current page. Hidden stores and utility pages are never indexed. */
    public static function robots(): string
    {
        if (SearchEngineVisibility::hidden()) {
            return 'noindex, nofollow';
        }

        $route = (string) request()->route()?->getName();
        $utility = Str::startsWith($route, ['cart.', 'checkout.', 'account.', 'password.', 'orders.', 'search.', 'wishlist.', 'coupon.'])
            || in_array($route, ['login', 'register'], true);
        $filtered = $route === 'shop.category' && request()->hasAny(['q', 'sort', 'min', 'max']);

        return $utility || $filtered ? 'noindex, follow' : 'index, follow, max-image-preview:large';
    }

    /** A JSON-LD <script> for one or more schema.org nodes. */
    public static function jsonLd(array $nodes): string
    {
        $graph = ['@context' => 'https://schema.org', '@graph' => array_values($nodes)];
        $json = json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

        return '<script type="application/ld+json">'.$json.'</script>';
    }

    /** @param  array<int, array{0: string, 1: string}>  $crumbs  [name, url] from Home to the current page */
    public static function breadcrumbList(array $crumbs): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1],
            ])->all(),
        ];
    }

    /** FAQPage node for FAQs that are also shown on the page. */
    public static function faqPage(array $faqs): ?array
    {
        if ($faqs === []) {
            return null;
        }

        return [
            '@type' => 'FAQPage',
            'mainEntity' => collect($faqs)->map(fn ($qa) => [
                '@type' => 'Question', 'name' => $qa[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
            ])->all(),
        ];
    }

    /** The store, as a local business. Only facts the store has told us: name, town, area. */
    public static function organization(): array
    {
        $profiles = array_values(array_filter(array_map(fn ($key) => trim((string) setting($key)), ['instagram_url', 'facebook_url', 'tiktok_url', 'youtube_url', 'linkedin_url'])));

        return ($profiles ? ['sameAs' => $profiles] : []) + [
            '@type' => 'JewelryStore',
            '@id' => url('/').'#store',
            'name' => self::brand(),
            'url' => url('/'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => self::LOCALITY,
                'addressLocality' => self::CITY,
                'addressCountry' => self::COUNTRY,
            ],
            'areaServed' => 'Pakistan',
        ];
    }

    // ------------------------------------------------------------------
    // Main pages
    // ------------------------------------------------------------------

    /** home, rates, offers, about, contact */
    public static function page(string $name): array
    {
        $copy = SeoCopy::resolve(SeoCopy::site($name) ?? []);
        $url = match ($name) {
            'home' => url('/'),
            'rates' => route('rates.index'),
            'gold-rate' => route('rate.gold'),
            'silver-rate' => route('rate.silver'),
            'diamond-rate' => route('rate.diamond'),
            'offers' => route('page.offers'),
            'about' => route('page.about'),
            'contact' => route('page.contact'),
            default => url('/'),
        };

        $nodes = [];
        if ($name === 'home') {
            $nodes[] = self::organization();
            $nodes[] = [
                '@type' => 'WebSite', 'name' => self::brand(), 'url' => url('/'),
                'potentialAction' => ['@type' => 'SearchAction', 'target' => route('search.index').'?q={search_term_string}', 'query-input' => 'required name=search_term_string'],
            ];
        } else {
            $label = ['rates' => 'Gold & Silver Rates', 'gold-rate' => 'Gold Rate', 'silver-rate' => 'Silver Rate', 'diamond-rate' => 'Diamond Rate', 'offers' => 'Offers & Coupons', 'about' => 'Our Story', 'contact' => 'Contact'][$name] ?? $name;
            $nodes[] = self::breadcrumbList([['Home', url('/')], [$label, $url]]);
        }
        if ($faq = self::faqPage($copy['faqs'] ?? [])) {
            $nodes[] = $faq;
        }

        return $copy + ['canonical' => $url, 'schema' => $nodes, 'body' => [], 'faqs' => []];
    }

    // ------------------------------------------------------------------
    // News and Gold Information (blog)
    // ------------------------------------------------------------------

    /** Listing page: /news or /blogs, optionally for one category and page. */
    public static function postIndex(array $section, ?array $category, int $page): array
    {
        $url = route($section['index']);
        $query = array_filter(['category' => $category['slug'] ?? null, 'page' => $page > 1 ? $page : null]);
        $canonical = $url.($query ? '?'.http_build_query($query) : '');

        $title = $section['title'];
        $description = $section['description'];
        $h1 = $section['h1'];
        if ($category) {
            $title = $category['name'].' | '.$section['label'].' | '.self::brand();
            $description = $category['name'].' articles from '.self::brand().', Islamabad. '.$section['intro'];
        }
        if ($page > 1) {
            $title = Str::before($title, ' | ').' – Page '.$page.' | '.self::brand();
        }

        return [
            'title' => $title,
            'description' => Str::limit($description, self::DESCRIPTION_MAX, ''),
            'canonical' => $canonical,
            'h1' => $h1,
            'schema' => [
                self::breadcrumbList([['Home', url('/')], [$section['label'], $url]]),
                ['@type' => 'CollectionPage', 'name' => $section['h1'], 'url' => $canonical, 'description' => $section['description'], 'isPartOf' => ['@type' => 'WebSite', 'name' => self::brand(), 'url' => url('/')]],
            ],
        ];
    }

    /** Article page: Article / NewsArticle structured data, breadcrumbs and social tags. */
    public static function post(\App\Models\Post $post, array $section): array
    {
        $url = $post->url;
        $description = $post->meta_description ?: Str::limit(trim(preg_replace('/\s+/', ' ', (string) ($post->excerpt ?: strip_tags($post->html)))), self::DESCRIPTION_MAX, '');
        $title = $post->meta_title ?: $post->title.' | '.self::brand();
        $image = $post->image_url;

        $article = array_filter([
            '@type' => $post->type === \App\Models\Post::NEWS ? 'NewsArticle' : 'BlogPosting',
            'headline' => Str::limit($post->title, 110, ''),
            'description' => $description,
            'image' => $image ? [$image] : null,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => ($post->updated_at ?? $post->published_at)?->toIso8601String(),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'author' => ['@type' => 'Organization', 'name' => $post->author_name ?: self::brand()],
            'publisher' => ['@type' => 'Organization', 'name' => self::brand(), 'logo' => ['@type' => 'ImageObject', 'url' => asset('media/lax-monogram.png')]],
            'articleSection' => $post->category,
            'inLanguage' => 'en',
        ]);

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $url,
            'image' => $image,
            'published' => $post->published_at?->toIso8601String(),
            'modified' => ($post->updated_at ?? $post->published_at)?->toIso8601String(),
            'schema' => [
                self::breadcrumbList([['Home', url('/')], [$section['label'], route($section['index'])], [$post->title, $url]]),
                $article,
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Category pages
    // ------------------------------------------------------------------

    public static function category(Category $category, int $page = 1): array
    {
        $category->loadMissing('parent');
        $group = $category->isGroup() ? $category : $category->parent;
        $path = $category->isGroup() ? $category->slug : ($group?->slug.'/'.$category->slug);
        $copy = SeoCopy::category($path);
        $metal = $group?->slug === 'gold-plated-jewellery' ? 'Gold-Plated' : ($group && Str::startsWith($group->slug, 'gold') ? 'Gold' : 'Silver');

        if ($copy === null) {
            // A category an admin added: sensible generic copy, no article.
            $h1 = $category->isGroup() ? $category->name : $metal.' '.$category->name;
            $copy = [
                'h1' => $h1,
                'title' => $h1.' in Islamabad | '.self::brand(),
                'description' => 'Shop '.Str::lower($h1).' at '.self::brand().' in '.self::CITY.'. See the weight, purity and price of every piece before you order online.',
                'intro' => null,
                'body' => [],
                'faqs' => [],
            ];

            // A bar size without written copy (such as 50 grams or 1 ounce) still gets a proper bar title and description.
            if (! $category->isGroup() && in_array($group?->slug, ['gold-bars', 'silver-bars'], true)) {
                $bar = $metal === 'Gold' ? 'gold' : 'silver';
                $size = $category->name;
                $copy = [
                    'h1' => "{$size} ".ucfirst($bar).' Bars',
                    'title' => "{$size} ".ucfirst($bar).' Bar Price in Pakistan | '.self::brand(),
                    'description' => "Buy {$size} {$bar} bars at ".self::brand().', '.self::CITY.". See the weight, purity and today’s {$bar} rate on every product page before you order online.",
                    'intro' => "Browse {$size} {$bar} bars at ".self::brand().' in '.self::CITY.'. Weight, purity and the day’s '.$bar.' rate are shown on every bar.',
                    'body' => [],
                    'faqs' => [],
                ];
            }
        }
        $copy = SeoCopy::resolve($copy);

        $url = $category->url;
        $crumbs = [['Home', url('/')]];
        if (! $category->isGroup() && $group) {
            $crumbs[] = [$group->name, $group->url];
        }
        $crumbs[] = [$category->isGroup() ? $category->name : $copy['h1'], $url];

        $paged = $page > 1;
        if ($paged) {
            $copy['title'] = Str::before($copy['title'], ' | ').' – Page '.$page.' | '.self::brand();
            $copy['description'] = Str::limit(Str::before($copy['description'], '.').'. Page '.$page.' of our '.Str::lower($copy['h1']).' collection.', self::DESCRIPTION_MAX, '');
            $copy['intro'] = null;
            $copy['body'] = [];
            $copy['faqs'] = [];
        }

        $nodes = [self::breadcrumbList($crumbs), [
            '@type' => 'CollectionPage', 'name' => $copy['h1'], 'url' => $url,
            'description' => $copy['description'],
        ]];
        if ($faq = self::faqPage($copy['faqs'])) {
            $nodes[] = $faq;
        }

        return $copy + [
            'canonical' => $url.($paged ? '?page='.$page : ''),
            'crumbs' => $crumbs,
            'schema' => $nodes,
            'links' => self::categoryLinks($category, $group),
            'links_label' => $category->isGroup() ? 'Browse '.Str::lower($category->name) : 'Also see',
            'image' => $category->image_url,
            'body_title' => $copy['body_title'] ?? $copy['h1'].' at '.self::brand(),
        ];
    }

    /** Internal links: a group lists its types; a type links to its group and to the other metal. */
    protected static function categoryLinks(Category $category, ?Category $group): array
    {
        $label = fn (string $path, Category $c) => SeoCopy::category($path)['h1'] ?? $c->name;
        $links = [];

        if ($category->isGroup()) {
            foreach ($category->children()->active()->ordered()->get() as $child) {
                $links[] = [$label($category->slug.'/'.$child->slug, $child), route('shop.category', ['parent' => $category->slug, 'child' => $child->slug])];
            }

            // The metal's rate page, for shoppers comparing prices.
            $rate = ['gold-jewellery' => ['Gold rate today', 'rate.gold'], 'gold-bars' => ['Gold rate today', 'rate.gold'], 'silver-jewellery' => ['Silver rate today', 'rate.silver'], 'silver-bars' => ['Silver rate today', 'rate.silver']][$category->slug] ?? null;
            if ($rate) {
                $links[] = [$rate[0], route($rate[1])];
            }

            return $links;
        }

        if ($group) {
            $links[] = [$group->name, $group->url];
            $otherSlug = ['gold-jewellery' => 'silver-jewellery', 'silver-jewellery' => 'gold-jewellery', 'gold-plated-jewellery' => 'gold-jewellery', 'gold-bars' => 'silver-bars', 'silver-bars' => 'gold-bars'][$group->slug] ?? null;
            $other = $otherSlug ? Category::active()->where('slug', $otherSlug)->whereNull('parent_id')->first() : null;
            $twin = $other?->children()->active()->where('slug', $category->slug)->first();
            if ($twin) {
                $links[] = [$label($other->slug.'/'.$twin->slug, $twin), route('shop.category', ['parent' => $other->slug, 'child' => $twin->slug])];
            }
        }

        return $links;
    }

    // ------------------------------------------------------------------
    // Product pages
    // ------------------------------------------------------------------

    /** What a product is, for headings and FAQs: "gold ring", "silver bar" … */
    protected static function noun(Product $product): string
    {
        $slug = $product->category?->slug;
        $metal = Str::lower((string) $product->rateMetal());
        $type = match ($slug) {
            'rings' => 'ring', 'necklaces' => 'necklace', 'chains' => 'chain', 'earrings' => 'earrings',
            'bracelets' => 'bracelet', 'bangles' => 'bangle', 'pendants' => 'pendant', 'sets' => 'jewellery set',
            'nose-pins' => 'nose pin', 'anklets' => 'anklet',
            default => $product->barMetal() ? 'bar' : 'piece',
        };

        // Gold-plated pieces are a product collection with no rate metal: they are described as gold-plated.
        if ($product->menuGroupSlug() === 'gold-plated-jewellery') {
            $metal = 'gold-plated';
        }

        return trim($metal.' '.$type);
    }

    public static function product(Product $product): array
    {
        $product->loadMissing('category.parent', 'images');
        $brand = self::brand();
        $name = $product->name;
        $sample = $product->tag === 'Sample';
        $live = $product->usesLivePricing();
        $weight = $product->weight_label;
        $noun = self::noun($product);
        $url = route('product.show', $product);

        // Title: the product name first, with a "Buy in Pakistan" hook when it fits.
        $title = "{$name} – Buy in Pakistan | {$brand}";
        if (mb_strlen($title) > self::TITLE_MAX) {
            $title = "{$name} | {$brand}";
        }
        if (mb_strlen($title) > self::TITLE_MAX) {
            $title = Str::limit($name, self::TITLE_MAX - mb_strlen(" | {$brand}"), '…')." | {$brand}";
        }

        // Description: name and weight, the product's own first sentence, where to buy, how it is priced.
        if ($sample) {
            $description = "{$name}: sample listing for a ".($weight ? "{$weight} " : '').Str::lower((string) $product->metal).' bar at '.$brand.', '.self::CITY.'. Weight, purity and price are placeholders; confirm before ordering.';
        } else {
            $first = trim((string) Str::of(strip_tags((string) $product->description))->before('. ')->finish('.')->toString());
            $parts = [$name.($weight ? ", {$weight}" : '').'.', $first !== '.' ? $first : '', "Buy online from {$brand}, ".self::CITY.'.', $live ? 'Priced on today’s '.Str::lower((string) $product->rateMetal()).' rate.' : ''];
            $description = '';
            foreach ($parts as $part) {
                if ($part !== '' && mb_strlen(trim($description.' '.$part)) <= self::DESCRIPTION_MAX) {
                    $description = trim($description.' '.$part);
                }
            }
            if (mb_strlen($description) < 120) {
                $description = trim($description.' See the metal, purity and weight on the page.');
            }
        }

        // Placeholder listings make no claims, so they get no FAQs either.
        $faqs = $sample ? [] : self::productFaqs($product, $noun, $weight, $live);

        $crumbs = [['Home', url('/')]];
        if ($product->category?->parent) {
            $crumbs[] = [$product->category->parent->name, $product->category->parent->url];
        }
        if ($product->category) {
            $crumbs[] = [$product->category->name, $product->category->url];
        }
        $crumbs[] = [$name, $url];

        $schema = [self::breadcrumbList($crumbs), self::productNode($product, $url, $name)];
        if ($faq = self::faqPage($faqs)) {
            $schema[] = $faq;
        }

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $url,
            'robots' => $sample ? 'noindex, follow' : null, // placeholder listings are not for search results
            'image' => $product->image_url,
            'crumbs' => $crumbs,
            'faqs' => $faqs,
            'schema' => $schema,
            'noun' => $noun,
        ];
    }

    /** Questions a buyer would ask, answered only from the product's own data. */
    protected static function productFaqs(Product $product, string $noun, ?string $weight, bool $live): array
    {
        $name = $product->name;
        $faqs = [];

        if ($product->purity && $product->metal) {
            $faqs[] = ["What purity is the {$name}?", "The {$name} is {$product->purity} {$product->metal}. The purity is listed on this page next to the weight."];
        }
        if ($weight) {
            $grams = $product->weight_unit === 'gram' ? '' : ' (about '.rtrim(rtrim(number_format((float) $product->weight_grams, 2, '.', ''), '0'), '.').' g)';
            $faqs[] = ["How much does the {$name} weigh?", "It weighs {$weight}{$grams}."];
        }
        if ($live && $product->rateMetal()) {
            $metal = Str::lower($product->rateMetal());
            $extras = collect([
                'making' => (float) $product->making_percent, 'wastage' => (float) $product->wastage_percent, 'premium' => (float) $product->premium_percent,
            ])->filter()->map(fn ($v, $k) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.')."% {$k}")->values();
            $faqs[] = ["How is the price of the {$name} worked out?", "This {$noun} is priced on the live {$metal} rate: today’s rate per gram, multiplied by its weight and purity".($extras->isNotEmpty() ? ', plus '.$extras->implode(', ') : '').'. The rate it uses is shown on this page.'];
        } elseif (! $live) {
            $faqs[] = ["How is the price of the {$name} worked out?", 'It has a fixed price set by '.self::brand().' and does not change with the daily gold or silver rate.'];
        }
        $faqs[] = ["Where can I buy the {$name}?", 'You can order it online from this page, or visit '.self::brand().' in '.self::LOCALITY.', '.self::CITY.'.'];

        return $faqs;
    }

    protected static function productNode(Product $product, string $url, string $name): array
    {
        $images = collect($product->gallery)->filter()->values()->all();
        $props = collect([
            ['Metal', $product->metal],
            ['Purity', $product->purity],
        ])->filter(fn ($p) => $p[1])->map(fn ($p) => ['@type' => 'PropertyValue', 'name' => $p[0], 'value' => $p[1]])->all();
        if ($product->weight_grams) {
            $props[] = ['@type' => 'PropertyValue', 'name' => 'Weight', 'value' => (float) round($product->weight_grams, 3), 'unitCode' => 'GRM'];
        }

        $node = [
            '@type' => 'Product',
            'name' => $name,
            'url' => $url,
            'image' => $images,
            'description' => trim(strip_tags((string) $product->description)) ?: $name,
            'sku' => $product->sku,
            'category' => $product->category?->full_name,
            'material' => trim(($product->purity ? $product->purity.' ' : '').$product->metal) ?: null,
            'additionalProperty' => $props ?: null,
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => 'PKR',
                'price' => number_format($product->current_price, 2, '.', ''),
                'availability' => $product->in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@type' => 'Organization', 'name' => self::brand()],
            ],
        ];
        if ($product->tag !== 'Sample') {
            $node['brand'] = ['@type' => 'Brand', 'name' => self::brand()];
        }
        if ($product->reviews_count > 0 && (float) $product->rating_avg > 0) {
            $node['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => (float) $product->rating_avg, 'reviewCount' => (int) $product->reviews_count];
        }

        return array_filter($node, fn ($v) => $v !== null && $v !== []);
    }
}
