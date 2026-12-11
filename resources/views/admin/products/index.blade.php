@extends('layouts.admin')

@section('title', 'Products')

@section('content')
<div class="adm-toolbar">
    <form method="GET" action="{{ route('admin.products.index') }}">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, SKU…">
        <select name="category_id" onchange="this.form.submit()">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->full_name }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()">
            <option value="">Any status</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
        <label class="switch-row" style="padding:0">
            <input type="checkbox" name="stock" value="low" @checked(request('stock') === 'low') onchange="this.form.submit()"> Low stock
        </label>
        <button type="submit" class="btn-sm ghost">Filter</button>
    </form>
    <a href="{{ route('admin.products.create') }}" class="btn-sm">+ New product</a>
</div>

<div class="adm-table-wrap">
    <table class="adm-table">
        <thead>
            <tr><th></th><th>Product</th><th>Category</th><th>Price</th><th colspan="2">Stock &amp; visibility</th><th style="text-align:right">Actions</th></tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <td style="width:56px"><img class="thumb" src="{{ $product->image_url }}" alt=""></td>
                    <td>
                        <a class="row-link" href="{{ route('admin.products.edit', $product) }}">{{ $product->name }}</a>
                        <div class="muted">{{ $product->sku ?: '—' }}</div>
                    </td>
                    <td class="muted">{{ $product->category?->full_name ?? '—' }}</td>
                    <td class="num">
                        {{ price_format($product->current_price) }}
                        @if ($product->has_discount)
                            <div class="muted" style="text-decoration:line-through">{{ price_format($product->price) }}</div>
                        @endif
                        @if ($product->usesLivePricing())
                            <div class="muted" style="font-size:12px">Live rate</div>
                        @endif
                    </td>
                    <td colspan="2">
                        <form method="POST" action="{{ route('admin.products.quick', $product) }}" class="quick-edit" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                            @csrf
                            <input type="number" name="stock" min="0" max="100000" value="{{ $product->stock }}" aria-label="Stock for {{ $product->name }}" style="width:76px;padding:6px 8px">
                            <label class="switch-row" style="padding:0;font-size:12.5px"><input type="checkbox" name="is_active" value="1" @checked($product->is_active)> Visible</label>
                            <label class="switch-row" style="padding:0;font-size:12.5px"><input type="checkbox" name="is_featured" value="1" @checked($product->is_featured)> Featured</label>
                            <button type="submit" class="btn-sm ghost">Save</button>
                            <span class="badge {{ $product->stock === 0 ? 'b-rejected' : ($product->stock <= 5 ? 'b-pending' : 'b-verified') }}">{{ $product->stock === 0 ? 'Out of stock' : ($product->stock <= 5 ? 'Low stock' : 'In stock') }}</span>
                            @if($product->tag)<span class="muted" style="font-size:12px">{{ $product->tag }}</span>@endif
                        </form>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="{{ route('product.show', $product) }}" target="_blank" class="btn-sm ghost">View</a>
                            <a href="{{ route('admin.products.edit', $product) }}" class="btn-sm ghost">Edit</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm({{ Js::from('Delete “'.$product->name.'”? Existing orders keep their line items.') }})">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-sm danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="adm-empty"><span class="gem">✦</span>No products found.</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:20px">{{ $products->links('partials.pager') }}</div>
@endsection
