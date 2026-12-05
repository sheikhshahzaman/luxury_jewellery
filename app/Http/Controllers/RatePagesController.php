<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\BarShowcase;
use App\Services\DiamondPkr;
use App\Services\RateTables;
use Illuminate\View\View;

/** /gold-rate, /silver-rate and /diamond-rate. The existing /rates page and its JSON feed are untouched. */
class RatePagesController extends Controller
{
    public function __construct(protected RateTables $tables)
    {
    }

    public function gold(): View
    {
        return view('pages.gold-rate', ['table' => $this->tables->gold(), 'bars' => BarShowcase::for('gold-bars'), 'collections' => $this->collections('gold-jewellery', ['rings', 'necklaces', 'bangles', 'earrings'])]);
    }

    public function silver(): View
    {
        return view('pages.silver-rate', ['table' => $this->tables->silver(), 'bars' => BarShowcase::for('silver-bars'), 'collections' => $this->collections('silver-jewellery', ['rings', 'necklaces', 'bracelets', 'chains'])]);
    }

    public function diamond(): View
    {
        // Only pieces whose own listing says they carry diamonds ("diamond-cut" is a finish, not a stone).
        $products = Product::active()
            ->where(fn ($q) => $q->where('name', 'like', '%diamond%')->orWhere('description', 'like', '%diamond%'))
            ->get()
            ->filter(fn (Product $p) => preg_match('/diamond(?!-cut)/i', $p->name.' '.$p->description))
            ->take(4)->values();

        return view('pages.diamond-rate', ['pkr' => app(DiamondPkr::class)->table(), 'products' => $products, 'collections' => $this->collections('gold-jewellery', ['rings', 'pendants', 'earrings', 'sets'])]);
    }

    /** Group page plus a few of its active sub-categories, for the "shop this metal" links. @return array{group: ?Category, children: \Illuminate\Support\Collection} */
    protected function collections(string $group, array $slugs): array
    {
        $parent = Category::active()->where('slug', $group)->whereNull('parent_id')->first();
        $children = $parent
            ? $parent->children()->active()->whereIn('slug', $slugs)->ordered()->get()->each->setRelation('parent', $parent)
            : collect();

        return ['group' => $parent, 'children' => $children];
    }
}
