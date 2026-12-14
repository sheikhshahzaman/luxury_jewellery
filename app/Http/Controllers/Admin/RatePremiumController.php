<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetalRate;
use App\Models\Setting;
use App\Services\LiveRates;
use App\Services\ProductPricing;
use App\Services\RatePremium;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin -> Rate premium: the one place premium is added. It lists each size of the Live Rates board with its live rate;
 * beside each you set a premium (a percentage or a fixed amount, plus or minus) and see the rate that goes on the website.
 * Saving changes the Live Rates page and re-prices every live-rate product.
 */
class RatePremiumController extends Controller
{
    public function index(LiveRates $live): View
    {
        $rows = $live->board()->reject(fn ($r) => $r['raw'])->groupBy('metal');
        $stored = MetalRate::whereIn('key', $live->board()->pluck('key'))->get()->keyBy('key');

        return view('admin.rate-premium', [
            'groups' => ['gold' => 'Gold (24K)', 'silver' => 'Silver'],
            'rows' => $rows,
            'stored' => $stored,
            'on' => RatePremium::active(),
        ]);
    }

    public function update(Request $request, LiveRates $live, ProductPricing $pricing): RedirectResponse
    {
        $data = $request->validate([
            'premium' => ['array'],
            'premium.*.type' => ['required', Rule::in(array_keys(RatePremium::TYPES))],
            'premium.*.value' => ['required', 'numeric', 'between:-100000000,100000000'],
        ], [
            'premium.*.value.required' => 'Enter a premium for every size (0 for none).',
            'premium.*.value.numeric' => 'A premium must be a number.',
        ]);

        $rates = MetalRate::whereIn('id', array_keys($data['premium'] ?? []))->get()->keyBy('id');
        $board = $live->board()->keyBy('key');
        $errors = [];

        foreach ($data['premium'] ?? [] as $id => $p) {
            $rate = $rates->get($id);
            if (! $rate || $rate->key === MetalRate::RAWA_KEY) {
                continue;
            }
            $type = $p['type'];
            $value = (float) $p['value'];
            $base = (float) ($board[$rate->key]['_live_buy'] ?? $rate->buy);

            if ($type === 'percent' && ($value <= -100 || $value > 1000)) {
                $errors["premium.$id.value"] = 'A percentage must be more than -100% and no more than 1000%.';
            } elseif ($type === 'fixed' && $base + $value <= 0) {
                $errors["premium.$id.value"] = 'That would make the rate zero or less. Today the live rate for '.$rate->label.' is Rs. '.number_format($base).'.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($data['premium'] ?? [] as $id => $p) {
            $rate = $rates->get($id);
            if ($rate && $rate->key !== MetalRate::RAWA_KEY) {
                $rate->forceFill(['premium_type' => $p['type'], 'premium_value' => (float) $p['value']])->save();
            }
        }

        // Saving this page is what makes it the one place premium is added.
        Setting::set(RatePremium::SETTING, 'rates');
        LiveRates::forget();
        $changed = $pricing->repriceAll();

        return redirect()->route('admin.rate-premium.index')
            ->with('success', 'Premiums saved. The Live Rates page and '.($changed ? "$changed ".str('product price')->plural($changed) : 'every product price').' now follow them.');
    }
}