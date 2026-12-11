<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;

/**
 * SEO values an admin has typed in (Admin → SEO, or the SEO box on a product, category, article or page).
 * They replace the generated title, description, canonical link and robots tag of the page being shown;
 * anything left empty keeps the generated value. Read once per request by the page layout.
 */
class SeoOverride
{
    /** Site pages whose SEO is edited under Admin → SEO. route name => label */
    public const PAGES = [
        'home' => 'Home page',
        'rates.index' => 'Live rates',
        'rate.gold' => 'Gold rate',
        'rate.silver' => 'Silver rate',
        'rate.diamond' => 'Diamond rate',
        'page.offers' => 'Offers & coupons',
        'page.about' => 'Our story',
        'page.reviews' => 'Customer reviews',
        'page.contact' => 'Contact',
        'blog.index' => 'Gold Information (blog list)',
        'news.index' => 'News (list)',
    ];

    /** Settings key prefix for a site page, e.g. rate.gold => seo_rate_gold */
    public static function key(string $route): string
    {
        return 'seo_'.str_replace('.', '_', $route);
    }

    /** @return array{title?: string, description?: string, canonical?: string, robots?: string}|null */
    public static function current(): ?array
    {
        // Worked out once per request (kept on the request, so tests and long-running workers never see stale values).
        if (request()->attributes->has('seo_override')) {
            return request()->attributes->get('seo_override') ?: null;
        }

        $route = request()->route();
        $name = (string) $route?->getName();
        $found = [];

        if ($name === 'product.show' && ($product = $route->parameter('product')) instanceof Product) {
            $found = self::fromModel($product);
        } elseif ($name === 'shop.category') {
            $found = self::fromModel(self::category((string) $route->parameter('parent'), $route->parameter('child')));
        } elseif (in_array($name, ['blog.show', 'news.show'], true)) {
            $post = Post::where('type', $name === 'news.show' ? Post::NEWS : Post::BLOG)->where('slug', (string) $route->parameter('slug'))->first();
            $found = self::fromModel($post);
        } elseif ($name === 'page.show') {
            $found = self::fromModel(Page::where('slug', (string) $route->parameter('slug'))->first());
        } elseif (array_key_exists($name, self::PAGES)) {
            $key = self::key($name);
            $found = array_filter([
                'title' => trim((string) setting($key.'_title')),
                'description' => trim((string) setting($key.'_description')),
                'canonical' => trim((string) setting($key.'_canonical')),
                'robots' => setting($key.'_noindex') ? 'noindex, follow' : null,
            ]);
        }

        request()->attributes->set('seo_override', $found);

        return $found ?: null;
    }

    protected static function category(string $parent, ?string $child): ?Category
    {
        $group = Category::groups()->where('slug', $parent)->first();
        if (! $group) {
            return null;
        }

        return $child ? $group->children()->where('slug', $child)->first() : $group;
    }

    protected static function fromModel(?object $model): array
    {
        if (! $model) {
            return [];
        }

        return array_filter([
            'title' => trim((string) ($model->meta_title ?? '')),
            'description' => trim((string) ($model->meta_description ?? '')),
            'canonical' => trim((string) ($model->canonical_url ?? '')),
            'robots' => ! empty($model->noindex) ? 'noindex, follow' : null,
        ]);
    }
}
