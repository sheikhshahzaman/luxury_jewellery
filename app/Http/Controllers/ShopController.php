<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductPricing;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    /** Live search suggestions for the header search bar. */
    public function suggest(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $results = Product::active()->with('category')->search($term)
            ->orderByDesc('is_featured')
            ->take(6)
            ->get()
            ->map(fn (Product $p) => [
                'name' => $p->name,
                'category' => $p->category?->name,
                'price' => price_format($p->current_price),
                'image' => $p->image_url,
                'url' => route('product.show', $p),
            ]);

        return response()->json(['results' => $results]);
    }

    /** /search?q=… — results from every category. */
    public function search(Request $request): View
    {
        return $this->listing($request, null);
    }

    /** /gold-jewellery and /gold-jewellery/rings */
    public function category(Request $request, string $parent, ?string $child = null): View
    {
        $group = Category::active()->groups()->where('slug', $parent)->firstOrFail();
        $active = $child
            ? $group->children()->active()->where('slug', $child)->firstOrFail()
            : $group;
        $active->setRelation('parent', $child ? $group : null);

        return $this->listing($request, $active);
    }

    protected function listing(Request $request, ?Category $activeCategory): View
    {
        $query = Product::active()->with('category')
            ->search($request->query('q'));

        if ($activeCategory) {
            $query->whereIn('category_id', $activeCategory->productCategoryIds());
        }

        // Filter on the effective (sale) price.
        if (is_numeric($request->query('min'))) {
            $query->whereRaw(Product::EFFECTIVE_PRICE_SQL.' >= ?', [(float) $request->query('min')]);
        }
        if (is_numeric($request->query('max'))) {
            $query->whereRaw(Product::EFFECTIVE_PRICE_SQL.' <= ?', [(float) $request->query('max')]);
        }

        match ($request->query('sort')) {
            'price_asc' => $query->orderByRaw(Product::EFFECTIVE_PRICE_SQL.' asc'),
            'price_desc' => $query->orderByRaw(Product::EFFECTIVE_PRICE_SQL.' desc'),
            'name' => $query->orderBy('name'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('reviews_count'),
            default => $query->latest(),
        };

        // The main Gold Bars and Silver Bars pages show every bar on one page; everything else lists 12 at a time.
        $perPage = $activeCategory && $activeCategory->parent_id === null && in_array($activeCategory->slug, ['gold-bars', 'silver-bars'], true) ? 24 : 12;
        $products = $query->paginate($perPage)->withQueryString();

        $seo = $activeCategory
            ? Seo::category($activeCategory, (int) $request->query('page', 1))
            : [
                'title' => 'Search | '.Seo::brand(), 'description' => 'Search gold and silver jewellery, gold bars and silver bars at '.Seo::brand().', '.Seo::CITY.'.',
                'canonical' => route('search.index'), 'h1' => 'Search results', 'schema' => [],
            ];

        return view('shop.index', [
            'products' => $products,
            'activeCategory' => $activeCategory,
            'menu' => Category::menuTree(),
            'seo' => $seo,
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load(['category', 'images']);

        $reviews = $product->approvedReviews()->with('user')->latest()->get();

        $related = Product::active()
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->take(3)
            ->get();

        $canReview = false;
        $hasReviewed = false;
        if (auth()->check()) {
            $hasReviewed = $product->reviews()->where('user_id', auth()->id())->exists();
            $canReview = ! $hasReviewed && auth()->user()->hasPurchased($product);
        }

        $metalRate = app(ProductPricing::class)->displayRate($product->rateMetal());

        $seo = Seo::product($product);

        return view('shop.show', compact('product', 'reviews', 'related', 'canReview', 'hasReviewed', 'metalRate', 'seo'));
    }
}
