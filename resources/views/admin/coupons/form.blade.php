@extends('layouts.admin')

@section('title', $coupon->exists ? 'Edit coupon' : 'New coupon')

@section('content')
<form class="adm-form" method="POST"
      action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}">
    @csrf
    @if ($coupon->exists) @method('PUT') @endif

    <div class="adm-panel">
        <h2>Coupon</h2>
        <div class="form-grid">
            <div class="field">
                <label for="code">Code</label>
                <input id="code" type="text" name="code" value="{{ old('code', $coupon->code) }}" required placeholder="WELCOME10" style="text-transform:uppercase">
            </div>
            <div class="field">
                <label for="type">Type</label>
                <select id="type" name="type">
                    <option value="percent" @selected(old('type', $coupon->type) === 'percent')>Percentage off</option>
                    <option value="fixed" @selected(old('type', $coupon->type) === 'fixed')>Fixed amount off</option>
                    <option value="packaging_percent" @selected(old('type', $coupon->type) === 'packaging_percent')>Percentage off the packaging charge (gold/silver bars)</option>
                </select>
            </div>
            <div class="field">
                <label for="value">Value (percent or amount)</label>
                <input id="value" type="number" step="0.01" min="0.01" name="value" value="{{ old('value', $coupon->value) }}" required>
            </div>
            <div class="field">
                <label for="min_order">Minimum order (optional; counts only the items the coupon applies to)</label>
                <input id="min_order" type="number" step="0.01" min="0" name="min_order" value="{{ old('min_order', $coupon->min_order) }}">
            </div>
            <div class="field">
                <label for="min_qty">Minimum number of eligible items (optional)</label>
                <input id="min_qty" type="number" min="1" name="min_qty" value="{{ old('min_qty', $coupon->min_qty) }}" placeholder="e.g. 5 bars">
            </div>
            <div class="field">
                <label for="min_item_tola">Only items weighing at least … tola (optional)</label>
                <input id="min_item_tola" type="number" step="0.001" min="0.01" name="min_item_tola" value="{{ old('min_item_tola', $coupon->min_item_tola) }}" placeholder="e.g. 5 for 5 Tola gold jewellery">
            </div>
            <div class="field">
                <label for="max_discount">Maximum discount (optional, for % coupons)</label>
                <input id="max_discount" type="number" step="0.01" min="0" name="max_discount" value="{{ old('max_discount', $coupon->max_discount) }}">
            </div>
            <div class="field">
                <label for="max_uses">Total usage limit (optional)</label>
                <input id="max_uses" type="number" min="1" name="max_uses" value="{{ old('max_uses', $coupon->max_uses) }}">
            </div>
            <div class="field">
                <label for="per_user_limit">Limit per customer (optional)</label>
                <input id="per_user_limit" type="number" min="1" name="per_user_limit" value="{{ old('per_user_limit', $coupon->per_user_limit) }}" placeholder="e.g. 1">
            </div>
            <div class="field">
                <label for="starts_at">Starts (optional)</label>
                <input id="starts_at" type="date" name="starts_at" value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label for="expires_at">Expires (optional)</label>
                <input id="expires_at" type="date" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d')) }}">
            </div>
        </div>
        <h2 style="margin-top:26px">Applies to (optional)</h2>
        <p class="muted" style="font-size:13px;margin:0 0 12px">Leave both empty to discount the whole cart. Otherwise the coupon only discounts the products and categories you pick (a category includes its sub-categories). Hold Ctrl (or Cmd) to pick several.</p>
        <div class="form-grid">
            <div class="field">
                <label for="category_ids">Categories</label>
                <select id="category_ids" name="category_ids[]" multiple size="8">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(in_array($cat->id, array_map('intval', (array) old('category_ids', $coupon->category_ids ?? []))))>{{ $cat->parent ? $cat->parent->name.' › ' : '' }}{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="product_ids">Products</label>
                <select id="product_ids" name="product_ids[]" multiple size="8">
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected(in_array($product->id, array_map('intval', (array) old('product_ids', $coupon->product_ids ?? []))))>{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <label class="switch-row">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->exists ? $coupon->is_active : true))>
            Active — customers can apply this code
        </label>
        <label class="switch-row">
            <input type="checkbox" name="is_public" value="1" @checked(old('is_public', $coupon->exists ? $coupon->is_public : true))>
            Show on the public Offers page (uncheck to keep it private)
        </label>
    </div>

    <div style="display:flex;gap:12px">
        <button type="submit" class="btn-sm">{{ $coupon->exists ? 'Save changes' : 'Create coupon' }}</button>
        <a href="{{ route('admin.coupons.index') }}" class="btn-sm ghost">Cancel</a>
    </div>
</form>
@endsection
