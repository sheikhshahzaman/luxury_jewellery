<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Testimonial;
use App\Services\LiveRates;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::menuTree();

        $products = Product::active()->featured()->with('category')->latest()->take(6)->get();
        if ($products->count() < 6) {
            $products = $products->concat(
                Product::active()->whereNotIn('id', $products->pluck('id'))->latest()->take(6 - $products->count())->get()
            );
        }

        $testimonials = Testimonial::active()->ordered()->take(12)->get();

        // Live 1-tola rates for the third hero slide (the rates poller in eluxee.js keeps them fresh).
        $rates = [];
        foreach (['gold', 'silver'] as $metal) {
            try {
                $rates[$metal] = app(LiveRates::class)->headline($metal);
            } catch (\Throwable) {
                $rates[$metal] = null;
            }
        }

        // The six collections. Diamond and Platinum have no category of their own yet, so they open the
        // store search for that word (an existing route) until the admin adds matching pieces.
        $groups = $categories->keyBy('slug');
        $collections = [
            ['title' => 'Gold', 'note' => 'Gold jewellery', 'url' => $groups['gold-jewellery']->url ?? route('home'), 'image' => $this->imageOf('%Bridal Set%', 'gold-jewellery'), 'count' => $groups['gold-jewellery']->count ?? null],
            ['title' => 'Silver', 'note' => '925 sterling silver', 'url' => $groups['silver-jewellery']->url ?? route('home'), 'image' => $this->imageOf('%Floral Necklace%', 'silver-jewellery'), 'count' => $groups['silver-jewellery']->count ?? null],
            ['title' => 'Silver Bars', 'note' => 'Minted silver bars', 'url' => $groups['silver-bars']->url ?? route('home'), 'image' => $this->imageOf('%Minted Bar 1 Tola%', 'silver-bars'), 'count' => $groups['silver-bars']->count ?? null],
            ['title' => 'Gold Bars', 'note' => 'Minted gold bars', 'url' => $groups['gold-bars']->url ?? route('home'), 'image' => $this->imageOf('%Minted Bar 1 Tola%', 'gold-bars'), 'count' => $groups['gold-bars']->count ?? null],
            ['title' => 'Diamond', 'note' => 'Diamond jewellery', 'url' => route('search.index', ['q' => 'diamond']), 'image' => $groups['gold-jewellery']->image_url ?? null, 'count' => null],
            ['title' => 'Platinum', 'note' => 'Platinum & white metal', 'url' => route('search.index', ['q' => 'platinum']), 'image' => $this->imageOf('%Solitaire%', 'silver-jewellery'), 'count' => null],
        ];

        // Product sections. Rings come first and are shown larger.
        $sections = [
            'rings' => $this->section('Rings', 'Gold rings', 'From everyday bands to solitaire styles, cut in 18K, 21K and 22K gold.', 'gold-jewellery', 'rings', 5, 'View all gold rings'),
            'silver-rings' => $this->section('Silver rings', 'Silver rings', 'Clean, bright 925 sterling silver rings for every day.', 'silver-jewellery', 'rings', 4, 'View all silver rings'),
            'pendants' => $this->section('Pendants', 'Gold pendants', 'Initials, florals and hearts on a fine chain, made to be worn close.', 'gold-jewellery', 'pendants', 4, 'View all pendants'),
            'necklaces' => $this->section('Necklaces', 'Gold necklaces', 'Layered, beaded and floral necklaces for weddings and everyday wear.', 'gold-jewellery', 'necklaces', 4, 'View all necklaces'),
            'earrings' => $this->section('Earrings', 'Gold earrings', 'Studs, hoops and jhumkas, from a quiet sparkle to a statement.', 'gold-jewellery', 'earrings', 4, 'View all earrings'),
            'silver' => $this->section('Silver jewellery', 'Silver jewellery', 'Necklaces, bracelets, bangles and more in 925 sterling silver.', 'silver-jewellery', null, 4, 'Shop all silver'),
            'gold-bars' => $this->section('Gold bars', 'Gold bars', 'Minted gold bars from 1 gram to 1 kg, priced from today\'s gold rate.', 'gold-bars', null, 4, 'Shop gold bars'),
            'silver-bars' => $this->section('Silver bars', 'Silver bars', 'Minted silver bars from 1 gram to 1 kg, priced from today\'s silver rate.', 'silver-bars', null, 4, 'Shop silver bars'),
            'diamond' => $this->diamondSection(),
        ];

        return view('pages.home', compact('categories', 'products', 'testimonials', 'rates', 'collections', 'sections'));
    }

    /** A product section: up to $take pieces from a group (spread over its sub-categories) or one sub-category. */
    protected function section(string $title, string $eyebrow, string $line, string $group, ?string $child, int $take, string $linkLabel): array
    {
        $parent = Category::active()->where('slug', $group)->whereNull('parent_id')->first();
        $category = $parent && $child
            ? $parent->children()->active()->where('slug', $child)->first()
            : $parent;

        $products = collect();
        if ($category) {
            $products = Product::active()->whereIn('category_id', $category->productCategoryIds())->get();
            $products = $child
                ? $products->sortByDesc('id')->values()
                : $this->spread($products);
        }

        return [
            'title' => $title,
            'eyebrow' => $eyebrow,
            'line' => $line,
            'products' => $products->take($take)->values(),
            'url' => $category?->url ?? route('home'),
            'link' => $linkLabel,
        ];
    }

    /** Round-robin across sub-categories so a group's section isn't four near-identical pieces. */
    protected function spread(Collection $products): Collection
    {
        $buckets = $products->sortByDesc('id')->groupBy('category_id')->map->values();
        $out = collect();
        for ($i = 0; $buckets->isNotEmpty() && $i < 50; $i++) {
            foreach ($buckets as $bucket) {
                if (isset($bucket[$i])) {
                    $out->push($bucket[$i]);
                }
            }
        }

        return $out;
    }

    protected function diamondSection(): array
    {
        $products = Product::active()
            ->where(fn ($q) => $q->where('name', 'like', '%diamond%')->orWhere('description', 'like', '%diamond%'))
            ->latest()->get()
            // "diamond-cut" is a surface finish, not a stone.
            ->filter(fn (Product $p) => preg_match('/diamond(?!-cut)/i', $p->name.' '.$p->description))
            ->take(4)->values();

        return [
            'title' => 'Diamond jewellery',
            'eyebrow' => 'Diamond',
            'line' => 'Diamond-set pieces for the moments that deserve a little more light.',
            'products' => $products,
            'url' => route('search.index', ['q' => 'diamond']),
            'link' => 'Browse diamond jewellery',
        ];
    }

    /** Image of the first active product whose name matches, from the given category group (null if none). */
    protected function imageOf(string $nameLike, string $groupSlug): ?string
    {
        $group = Category::active()->where('slug', $groupSlug)->first();
        $product = $group
            ? Product::active()->whereIn('category_id', $group->productCategoryIds())->where('name', 'like', $nameLike)->first()
            : null;

        return $product?->image_url;
    }
}
