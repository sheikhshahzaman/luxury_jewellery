<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\NewsletterSubscriber;
use App\Services\Offers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    /** An editable page (policies and the like), managed under Admin → Pages. */
    public function show(string $slug): View
    {
        $page = \App\Models\Page::published()->where('slug', $slug)->firstOrFail();

        return view('pages.show', compact('page'));
    }

    /** Our Story: the page copy is fixed in the view; the jewellery photos are the store's own catalogue images. */
    public function about(): View
    {
        $pick = function (string $group, ?string $child = null, ?string $nameLike = null): ?string {
            $parent = Category::active()->where('slug', $group)->whereNull('parent_id')->first();
            if (! $parent) {
                return null;
            }
            $ids = $child ? $parent->children()->active()->where('slug', $child)->pluck('id')->all() : $parent->productCategoryIds();

            return Product::active()->whereIn('category_id', $ids)
                ->when($nameLike, fn ($q) => $q->where('name', 'like', $nameLike))->orderBy('id')->first()?->image_url;
        };
        $goldGroup = Category::active()->where('slug', 'gold-jewellery')->whereNull('parent_id')->first();

        return view('pages.about', [
            // Hero arches and section imagery: gold and silver pieces.
            'photos' => [
                'gold-ring' => $pick('gold-jewellery', 'rings'),
                'gold-bangle' => $pick('gold-jewellery', 'bangles'),
                'silver-necklace' => $pick('silver-jewellery', 'necklaces'),
                'gold-bar' => $pick('gold-bars', null, '%Minted Bar 1 Tola%'),
            ],
            // The five parts of the collection, each linking to its page (Diamond opens the store search).
            'tiles' => [
                ['Gold jewellery', route('shop.category', ['parent' => 'gold-jewellery']), $pick('gold-jewellery', null, '%Bridal Set%')],
                ['Gold-plated jewellery', route('shop.category', ['parent' => 'gold-plated-jewellery']), Category::active()->where('slug', 'gold-plated-jewellery')->first()?->image_url],
                ['925 sterling silver', route('shop.category', ['parent' => 'silver-jewellery']), $pick('silver-jewellery', null, '%Floral Necklace%')],
                ['Diamonds', route('search.index', ['q' => 'diamond']), $goldGroup?->image_url],
                ['Gold bars', route('shop.category', ['parent' => 'gold-bars']), $pick('gold-bars', null, '%Minted Bar 1 Tola%')],
                ['Silver bars', route('shop.category', ['parent' => 'silver-bars']), $pick('silver-bars', null, '%Minted Bar 1 Tola%')],
            ],
        ]);
    }

    public function offers(): View
    {
        return view('pages.offers', [
            'coupons' => Coupon::publiclyListable()->orderBy('id')->get(),
            'offerCards' => Offers::cards(),
            'packagingFee' => Offers::value('bar_packaging_fee'),
            'packagingPerBar' => Offers::value('bar_packaging_per_bar') > 0,
        ]);
    }

    /** Customer Reviews: only the reviews added by hand in Admin and marked published. */
    public function reviews(): View
    {
        $reviews = \App\Models\CustomerReview::published()->ordered()->get();

        return view('pages.reviews', [
            'reviews' => $reviews,
            'average' => $reviews->isNotEmpty() ? round($reviews->avg('rating'), 1) : null,
            'googleUrl' => filter_var(trim((string) setting('google_review_url')), FILTER_VALIDATE_URL) ?: null,
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        ContactMessage::create($data);

        return back()->with('success', 'Thank you — your message has been sent. We reply within one business day.')->with('flash_zone', 'contact');
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        NewsletterSubscriber::firstOrCreate(['email' => strtolower($request->input('email'))]);

        return back()->with('success', 'Welcome to the circle — you are subscribed.')->with('flash_zone', 'newsletter');
    }
}
