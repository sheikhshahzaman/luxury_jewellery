@extends('layouts.admin')

@section('title', $product->exists ? 'Edit product' : 'New product')

@section('content')
<form class="adm-form" method="POST"
      action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <div class="adm-panel">
        <h2>Basics</h2>
        <div class="form-grid">
            <div class="field full">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" required>
            </div>
            <div class="field">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="">— None —</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="sku">SKU</label>
                <input id="sku" type="text" name="sku" value="{{ old('sku', $product->sku) }}" placeholder="ELX-R-001">
            </div>
            <div class="field">
                <label for="brand">Brand (optional, e.g. PSL, RGL or KBE for silver bars, ARY for gold bars)</label>
                <input id="brand" type="text" name="brand" list="brand-list" maxlength="40" value="{{ old('brand', $product->brand) }}" placeholder="PSL">
                <datalist id="brand-list"><option value="PSL"><option value="RGL"><option value="KBE"><option value="ARY"></datalist>
                @error('brand')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="metal">Metal</label>
                <select id="metal" name="metal">
                    <option value="">— None —</option>
                    @foreach (['Gold', 'Silver'] as $metal)
                        <option value="{{ $metal }}" @selected(old('metal', $product->metal) === $metal)>{{ $metal }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="purity">Purity</label>
                <input id="purity" type="text" name="purity" value="{{ old('purity', $product->purity) }}" placeholder="22K, 21K, 18K, 925…">
            </div>
            <div class="field">
                <label for="weight">Weight</label>
                <input id="weight" type="number" step="0.001" min="0" name="weight" value="{{ old('weight', $product->weight !== null ? (float) $product->weight : '') }}" placeholder="e.g. 4.2 or 1">
            </div>
            <div class="field">
                <label for="weight_unit">Weight unit</label>
                <select id="weight_unit" name="weight_unit">
                    @foreach (\App\Models\Product::WEIGHT_UNITS as $value => $label)
                        <option value="{{ $value }}" @selected(old('weight_unit', $product->weight_unit ?: 'gram') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field full">
                <label for="description">Short description</label>
                <textarea id="description" name="description">{{ old('description', $product->description) }}</textarea>
            </div>
            <div class="field full">
                <label for="details">Details (materials, sizing — line breaks preserved)</label>
                <textarea id="details" name="details" style="min-height:140px">{{ old('details', $product->details) }}</textarea>
            </div>
        </div>
    </div>

    <div class="adm-panel">
        <h2>Pricing & stock</h2>
        <p class="muted" style="font-size:13px;margin:-6px 0 16px">
            <b>Fixed price</b> uses the price you type and never changes with the rate. <b>Live rate</b> works the price out from the Live Rates board: the metal value (rate per gram x weight x purity) plus the premium. Gold bars, silver bars, gold jewellery and silver jewellery take their premium from Admin - Metal pricing unless the product has its own below.
            It needs the metal, purity and weight above, and is recalculated whenever the rates or the premiums are saved.
        </p>
        @php $method = old('pricing_method', $product->pricing_method ?: 'fixed'); @endphp
        <div class="form-grid">
            <div class="field">
                <label for="pricing_method">Pricing method</label>
                <select id="pricing_method" name="pricing_method">
                    @foreach (\App\Models\Product::PRICING_METHODS as $value => $label)
                        <option value="{{ $value }}" @selected($method === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="making_percent">Making charge % (live rate; gold jewellery outside the 24K rule and other products only)</label>
                <input id="making_percent" type="number" step="0.01" min="0" max="1000" name="making_percent" value="{{ old('making_percent', (float) $product->making_percent) }}">
            </div>
            <div class="field">
                <label for="wastage_percent">Wastage % (live rate; same products)</label>
                <input id="wastage_percent" type="number" step="0.01" min="0" max="1000" name="wastage_percent" value="{{ old('wastage_percent', (float) $product->wastage_percent) }}">
            </div>
            @if (\App\Services\RatePremium::active())
            <div class="field">
                <label>Premium</label>
                <p class="muted" style="font-size:13px;margin:0">Premium is set in one place, <a class="row-link" href="{{ route('admin.rate-premium.index') }}">Rate premium</a>. This product is priced from the rate for its size, premium included.</p>
            </div>
            @else
            <div class="field">
                <label for="premium_mode">Premium (live rate)</label>
                @php $pm = old('premium_mode', $product->premium_mode ?: 'global'); @endphp
                <select id="premium_mode" name="premium_mode">
                    @foreach (\App\Services\MetalPricing::MODES as $value => $label)
                        <option value="{{ $value }}" @selected($pm === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" id="customPremium" @if($pm !== 'custom') style="display:none" @endif>
                <label>Custom premium for this product</label>
                @include('admin.pricing._premium', ['prefix' => 'premium', 'names' => ['type' => 'premium_type', 'value' => 'premium_value', 'unit' => 'premium_unit'], 'value' => ['type' => old('premium_type', $product->premium_type ?: 'percent'), 'value' => old('premium_value', $product->premium_value ?: 0), 'unit' => old('premium_unit', $product->premium_unit ?: 'piece')]])
                @error('premium_value')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            @endif
            <div class="field">
                <label for="packaging_fee">Packaging charge per piece (bars; empty = store default, 0 = none)</label>
                <input id="packaging_fee" type="number" step="0.01" min="0" max="1000000" name="packaging_fee" value="{{ old('packaging_fee', $product->packaging_fee) }}">
                @error('packaging_fee')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="price">{{ $method === 'live' ? 'Calculated price (set automatically)' : 'Price' }}</label>
                <input id="price" type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" @if($method === 'live') readonly @endif>
            </div>
            <div class="field">
                <label for="sale_price">Sale price (fixed price only, lower than price)</label>
                <input id="sale_price" type="number" step="0.01" min="0" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}" @if($method === 'live') disabled @endif>
            </div>
            <div class="field">
                <label for="stock">Stock</label>
                <input id="stock" type="number" min="0" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" required>
            </div>
            <div class="field">
                <label for="tag">Tag badge (optional)</label>
                <input id="tag" type="text" name="tag" value="{{ old('tag', $product->tag) }}" placeholder="Bestseller, New, Limited…">
            </div>
        </div>
        @if (! empty($breakdown))
            @php $fmt = fn ($n) => price_format(round($n)); @endphp
            <div class="muted" style="font-size:13.5px;margin:6px 0 14px;line-height:1.7">
                <b>How the live price is worked out</b> (at the current {{ $breakdown['metal'] }} rate of {{ $fmt($breakdown['rate_price']) }} per {{ $breakdown['rate_label'] }})<br>
                Base metal value: {{ number_format($breakdown['grams'], 3) }} g x {{ $fmt($breakdown['rate_per_gram']) }}/g
                @if ($breakdown['purity_factor'] != 1) x purity {{ rtrim(rtrim(number_format($breakdown['purity_factor'], 4), '0'), '.') }} @endif
                = {{ $fmt($breakdown['base']) }}
                @if (! empty($breakdown['rule_24k'])) <i>(24K rule: the 24K rate for the full weight, no making, polish or wastage)</i> @endif<br>
                @if ($breakdown['making'] > 0 || $breakdown['wastage'] > 0)
                    + Making {{ $fmt($breakdown['making']) }} + Wastage {{ $fmt($breakdown['wastage']) }}<br>
                @endif
                + Premium {{ $fmt($breakdown['premium']) }} ({{ $breakdown['premium_text'] }},
                {{ ['default' => 'section premium', 'weight' => 'premium for this weight', 'product' => "this product's own premium", 'none' => 'no premium'][$breakdown['premium_source']] ?? '' }})<br>
                <b>Final price: {{ $fmt($breakdown['final']) }}</b>
            </div>
        @elseif ($method === 'live' && $product->exists)
            <div class="muted" style="font-size:13.5px;margin:6px 0 14px">The live price can't be worked out right now: check the metal, purity and weight, and that the rates board has a {{ $product->metal ?: 'metal' }} price.</div>
        @endif
                <label class="switch-row">
            <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))>
            Featured — show in the "Best sellers" section on the home page
        </label>
        <label class="switch-row">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true))>
            Active — visible in the store
        </label>
    </div>

    <div class="adm-panel">
        <h2>Jewellery options</h2>
        <p class="muted" style="font-size:13px;margin:-6px 0 16px">Leave empty for pieces without choices. When a metal or size is set, shoppers pick it on the product page before adding to cart.</p>
        <div class="form-grid">
            <div class="field full">
                <label for="metal_options">Metals — one per line: <i>name | extra price</i></label>
                <textarea id="metal_options" name="metal_options" style="min-height:96px" placeholder="Yellow gold | 0&#10;White gold | 0&#10;Rose gold | 20&#10;Sterling silver | -60">{{ old('metal_options', collect($product->metals())->map(fn ($m) => $m['name'].' | '.rtrim(rtrim(number_format($m['price'], 2, '.', ''), '0'), '.'))->implode("\n")) }}</textarea>
            </div>
            <div class="field">
                <label for="size_label">Size name</label>
                <input id="size_label" type="text" name="size_label" value="{{ old('size_label', $product->size_label) }}" placeholder="Ring size, Chain length…">
            </div>
            <div class="field">
                <label for="size_options">Sizes — comma separated</label>
                <input id="size_options" type="text" name="size_options" value="{{ old('size_options', implode(', ', $product->sizes())) }}" placeholder="5, 6, 7, 8, 9">
            </div>
            <div class="field">
                <label for="engraving_fee">Engraving fee</label>
                <input id="engraving_fee" type="number" step="0.01" min="0" name="engraving_fee" value="{{ old('engraving_fee', $product->engraving_fee ?? 0) }}">
            </div>
        </div>
        <label class="switch-row">
            <input type="checkbox" name="engraving_enabled" value="1" @checked(old('engraving_enabled', $product->engraving_enabled))>
            Offer personal engraving (up to {{ \App\Models\Product::ENGRAVING_MAX }} characters)
        </label>
    </div>

    <div class="adm-panel">
        <h2>Images</h2>
        @if ($product->image)
            <img class="img-preview" src="{{ $product->image_url }}" alt="Current image">
        @endif
        <div class="form-grid">
            <div class="field">
                <label for="image_file">Main image — upload</label>
                <input id="image_file" type="file" name="image_file" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="field">
                <label for="image">…or main image URL</label>
                <input id="image" type="url" name="image" value="{{ old('image', Str::startsWith((string) $product->image, 'http') ? $product->image : '') }}" placeholder="https://…">
            </div>
        </div>

        @if ($product->exists && $product->images->isNotEmpty())
            <label style="font-size:12px;letter-spacing:.22em;text-transform:uppercase;color:var(--moss)">Gallery images</label>
            <div class="gallery-row">
                @foreach ($product->images as $image)
                    <div class="g-item">
                        <img src="{{ $image->url }}" alt="">
                        {{-- Submits the standalone form below (forms can't be nested). --}}
                        <button type="submit" form="delete-image-{{ $image->id }}" aria-label="Remove image">×</button>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="field">
            <label for="gallery">Add gallery images (multiple)</label>
            <input id="gallery" type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple>
        </div>
    </div>

    <script>
        // Live-rate products get a calculated price and no sale price.
            if (document.getElementById('premium_mode')) {
    document.getElementById('premium_mode').addEventListener('change', function () { document.getElementById('customPremium').style.display = this.value === 'custom' ? '' : 'none'; });
    document.getElementById('customPremium').querySelectorAll('[data-prem]').forEach(function (box) { var t = box.querySelector('[data-prem-type]'), u = box.querySelector('[data-prem-unit]'); var s = function () { u.hidden = t.value !== 'fixed'; }; t.addEventListener('change', s); s(); });
            }
    document.getElementById('pricing_method').addEventListener('change', function () {
            const live = this.value === 'live';
            document.getElementById('price').readOnly = live;
            document.getElementById('sale_price').disabled = live;
            document.querySelector('label[for="price"]').textContent = live ? 'Calculated price (set automatically)' : 'Price';
        });
    </script>

    @include('admin.partials.seo-fields', ['model' => $product, 'altField' => true])

    <div style="display:flex;gap:12px">
        <button type="submit" class="btn-sm">{{ $product->exists ? 'Save changes' : 'Create product' }}</button>
        <a href="{{ route('admin.products.index') }}" class="btn-sm ghost">Cancel</a>
    </div>
</form>

@if ($product->exists)
    @foreach ($product->images as $image)
        <form id="delete-image-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.destroy', $image) }}" onsubmit="return confirm('Remove this image?')" hidden>
            @csrf @method('DELETE')
        </form>
    @endforeach
@endif
@endsection
