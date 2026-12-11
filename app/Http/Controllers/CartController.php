<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(protected CartService $cart)
    {
    }

    public function index(): View
    {
        return view('cart.index', $this->cart->summary());
    }

    public function add(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        // Where the answer is shown: under the Add to cart button when it was clicked on the product page, else by the cart icon.
        $zone = $request->input('notice_zone') === 'buy' ? 'buy' : 'bubble';

        if ($product->stock <= 0) {
            return back()->with('error', 'This piece is currently out of stock.')->with('flash_zone', $zone);
        }

        // Pieces with a metal or size must be configured on the product page.
        if ($product->requiresChoice() && ! $request->hasAny(['metal', 'size'])) {
            return redirect()->route('product.show', $product)
                ->with('info', 'Choose your options for '.$product->name.' first.')->with('flash_zone', 'buy');
        }

        $request->validate(['qty' => ['nullable', 'integer', 'min:1', 'max:99']]);
        $options = $product->resolveOptions($request->only(['metal', 'size', 'engraving']));

        $added = $this->cart->add($product, (int) $request->input('qty', 1), $options);

        if ($added === 0) {
            return back()->with('error', 'You already have the maximum available quantity of this piece in your cart.')->with('flash_zone', $zone);
        }

        return back()->with('success', $product->name.' added to your cart.')->with('flash_zone', $zone)->with('flash_link', route('cart.index'));
    }

    public function update(Request $request, string $line): RedirectResponse
    {
        $wanted = (int) $request->input('qty', 1);
        $kept = $this->cart->update($line, $wanted);

        if ($kept === null) {
            return redirect()->route('cart.index')->with('error', 'That item is no longer in your cart.')->with('flash_zone', 'cartpage');
        }

        if ($kept < $wanted) {
            return redirect()->route('cart.index')->with('error', $kept > 0
                ? 'Quantity set to '.$kept.' — that is all we have in stock.'
                : 'This piece is no longer available and was removed.')->with('flash_zone', 'cartpage');
        }

        return redirect()->route('cart.index');
    }

    public function remove(string $line): RedirectResponse
    {
        $raw = $this->cart->line($line);
        $this->cart->remove($line);

        $name = $raw ? Product::find($raw['product_id'])?->name : null;

        return redirect()->route('cart.index')->with('success', ($name ?? 'Item').' removed from your cart.')->with('flash_zone', 'cartpage');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required_without:offer_code', 'nullable', 'string', 'max:50'],
            'offer_code' => ['nullable', 'string', 'max:50'],
        ], ['code.required_without' => 'Please enter a coupon code.']);

        // An offer card's Apply button sends offer_code; the typed box sends code.
        $code = strtoupper(trim((string) ($request->input('offer_code') ?: $request->input('code'))));
        $coupon = Coupon::where('code', $code)->first();

        if (! $coupon) {
            return back()->with('error', 'That coupon code is not valid.')->with('flash_zone', 'coupon');
        }

        if ($error = $coupon->validationError($this->cart->subtotal(), $this->cart->items(), $request->user())) {
            return back()->with('error', $error)->with('flash_zone', 'coupon');
        }

        $this->cart->applyCoupon($code);

        // Offers and coupons are not combined: the larger one is used.
        if (! $this->cart->pricing()['coupon_applied']) {
            return back()->with('success', 'Coupon '.$code.' saved — your automatic shopping discount is larger, so that is the one applied. Offers and coupons are not combined.')->with('flash_zone', 'coupon');
        }

        return back()->with('success', 'Coupon '.$code.' applied — '.$coupon->summary.'.')->with('flash_zone', 'coupon');
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->cart->removeCoupon();

        return back()->with('success', 'Coupon removed.')->with('flash_zone', 'coupon');
    }
}
