<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $coupons = Coupon::query()
            ->when($request->query('q'), fn ($q, $term) => $q->where('code', 'like', '%'.strtoupper(trim($term)).'%'))
            ->when($request->query('status'), function ($q, $status) {
                match ($status) {
                    'active' => $q->where('is_active', true)->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>=', now())),
                    'expired' => $q->whereNotNull('expires_at')->where('expires_at', '<', now()),
                    'off' => $q->where('is_active', false),
                    default => null,
                };
            })
            ->latest()->paginate(15)->withQueryString();

        return view('admin.coupons.index', compact('coupons'));
    }

    public function create(): View
    {
        return view('admin.coupons.form', ['coupon' => new Coupon] + $this->choices());
    }

    /** Categories and products offered in the "applies to" pickers. */
    protected function choices(): array
    {
        return [
            'categories' => Category::with('parent')->orderBy('parent_id')->orderBy('sort_order')->get(),
            'products' => Product::orderBy('name')->get(['id', 'name']),
        ];
    }
    public function store(Request $request): RedirectResponse
    {
        Coupon::create($this->validated($request));

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created.');
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.form', ['coupon' => $coupon] + $this->choices());
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($this->validated($request, $coupon->id));

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon updated.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon deleted.');
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        // Codes are stored uppercase, so check uniqueness on the uppercased value.
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($ignoreId)],
            'type' => ['required', 'in:percent,fixed,packaging_percent'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'min_qty' => ['nullable', 'integer', 'min:1'],
            'min_item_tola' => ['nullable', 'numeric', 'min:0.01'],
            'max_discount' => ['nullable', 'numeric', 'min:0.01'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        if (in_array($data['type'], ['percent', 'packaging_percent'], true) && (float) $data['value'] > 100) {
            $data['value'] = 100;
        }

        // A coupon "expiring 31 Oct" should work for the whole of 31 Oct.
        if (! empty($data['expires_at'])) {
            $data['expires_at'] = Carbon::parse($data['expires_at'])->endOfDay();
        }
        // Empty pickers mean "the whole cart", stored as null.
        foreach (['category_ids', 'product_ids'] as $key) {
            $data[$key] = empty($data[$key]) ? null : array_values(array_map('intval', $data[$key]));
        }
        $data['is_active'] = $request->boolean('is_active');
        $data['is_public'] = $request->boolean('is_public');

        return $data;
    }
}
