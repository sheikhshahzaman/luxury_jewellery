<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Gold and silver bars to showcase on the rate pages. They are the store's own products, taken from the Gold Bars and
 * Silver Bars categories (so they follow the admin: hidden, out-of-stock-removed or edited products change here too).
 * Placeholder listings tagged "Sample" are left out, and nothing is ever made up: no products means no section.
 */
class BarShowcase
{
    /** @return array{group: ?Category, products: Collection<int, Product>} */
    public static function for(string $groupSlug, int $take = 4): array
    {
        $group = Category::active()->where('slug', $groupSlug)->whereNull('parent_id')->first();
        if (! $group) {
            return ['group' => null, 'products' => collect()];
        }

        $products = Product::active()
            ->whereIn('category_id', $group->productCategoryIds())
            ->where(fn ($q) => $q->whereNull('tag')->orWhere('tag', '!=', 'Sample'))
            ->get();

        // One from each bar size first (smallest size first), then a second round, so the section isn't four copies of one size.
        $sizes = $group->children()->active()->ordered()->pluck('id')->all();
        $buckets = $products->sortBy('id')->groupBy('category_id');
        $out = collect();
        for ($i = 0; $out->count() < $take && $i < 20; $i++) {
            foreach ($sizes as $id) {
                if (isset($buckets[$id][$i]) && $out->count() < $take) {
                    $out->push($buckets[$id][$i]);
                }
            }
        }

        return ['group' => $group->setRelation('parent', null), 'products' => $out->values()];
    }
}