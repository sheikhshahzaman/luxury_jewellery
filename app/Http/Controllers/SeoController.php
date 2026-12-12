<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SearchEngineVisibility;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

/** /robots.txt and /sitemap.xml, built from the live catalogue so they never list a removed page. */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        if (SearchEngineVisibility::hidden()) {
            // The store is hidden from search engines until launch (Admin → Settings).
            $lines[] = 'Disallow: /';
        } else {
            foreach (['/admin', '/cart', '/checkout', '/account', '/login', '/register', '/forgot-password', '/reset-password', '/search', '/orders', '/wishlist', '/coupon', '/newsletter'] as $path) {
                $lines[] = 'Disallow: '.$path;
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.url('/sitemap.xml');
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $entries = [
            [url('/'), null, 'daily', '1.0'],
            [route('rates.index'), null, 'hourly', '0.8'],
            [route('rate.gold'), null, 'hourly', '0.8'],
            [route('rate.silver'), null, 'hourly', '0.8'],
            [route('rate.diamond'), null, 'monthly', '0.6'],
            [route('page.offers'), null, 'weekly', '0.6'],
            [route('blog.index'), null, 'weekly', '0.7'],
            [route('news.index'), null, 'weekly', '0.6'],
            [route('page.about'), null, 'monthly', '0.5'],
            [route('page.reviews'), null, 'weekly', '0.5'],
            [route('page.contact'), null, 'monthly', '0.5'],
        ];

        $groups = Category::active()->groups()->with(['children' => fn ($q) => $q->active()->ordered()])->get();
        foreach ($groups as $group) {
            $group->children->each->setRelation('parent', $group);
            if (! $group->noindex) {
                $entries[] = [$group->url, $group->updated_at, 'daily', '0.9'];
            }
            foreach ($group->children->where('noindex', false) as $child) {
                $entries[] = [$child->url, $child->updated_at, 'daily', '0.8'];
            }
        }

        // Placeholder ("Sample") listings are noindex, so they stay out of the sitemap too.
        Product::active()->where('noindex', false)->where(fn ($q) => $q->whereNull('tag')->orWhere('tag', '!=', 'Sample'))->orderBy('id')->each(function (Product $product) use (&$entries) {
            $entries[] = [route('product.show', $product), $product->updated_at, 'weekly', '0.7'];
        });

        foreach (\App\Models\Page::published()->where('noindex', false)->orderBy('id')->get() as $page) {
            $entries[] = [$page->url, $page->updated_at, 'monthly', '0.4'];
        }

        // Articles. A Gold Information article with a published Roman Urdu version is listed in both languages, each pointing at the other.
        foreach (\App\Models\Post::published()->where('noindex', false)->with('translations')->orderBy('id')->get() as $post) {
            $urdu = $post->localizedTo('ur');
            $alternates = $urdu ? ['en' => $post->url, 'ur-Latn' => $urdu->url, 'x-default' => $post->url] : [];
            $entries[] = [$post->url, $post->updated_at, 'monthly', $post->type === 'blog' ? '0.7' : '0.5', $alternates];
            if ($urdu) {
                $entries[] = [$urdu->url, $post->translation('ur')->updated_at ?? $post->updated_at, 'monthly', '0.7', $alternates];
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        foreach ($entries as $entry) {
            [$loc, $updated, $frequency, $priority] = $entry;
            $alternates = $entry[4] ?? [];
            $links = '';
            foreach ($alternates as $lang => $href) {
                $links .= '<xhtml:link rel="alternate" hreflang="'.e($lang).'" href="'.e($href).'"/>';
            }
            $xml .= '  <url><loc>'.e($loc).'</loc>'.($updated ? '<lastmod>'.$updated->toAtomString().'</lastmod>' : '')
                ."<changefreq>{$frequency}</changefreq><priority>{$priority}</priority>{$links}</url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
