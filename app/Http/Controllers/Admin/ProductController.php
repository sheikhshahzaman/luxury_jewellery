<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductPricing;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with('category')
            ->search($request->query('q'))
            ->when($request->query('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->query('stock') === 'low', fn ($q) => $q->where('stock', '<=', 5))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::ordered()->with('parent')->get(),
        ]);
    }

    /** Stock, visibility and featured flag changed straight from the product list. */
    public function quick(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $product->update([
            'stock' => (int) $data['stock'],
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        return back()->with('success', $product->name.' updated.');
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product,
            'categories' => Category::ordered()->with('parent')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Slug::unique(Product::class, $data['name']);

        if ($request->hasFile('image_file')) {
            $data['image'] = $request->file('image_file')->store('products', 'public');
        }

        $product = Product::create($data);
        $this->storeGalleryImages($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Product "'.$product->name.'" created.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product->load('images'),
            'categories' => Category::ordered()->with('parent')->get(),
            'breakdown' => $product->usesLivePricing() ? app(ProductPricing::class)->breakdown($product) : null,
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);

        if ($data['name'] !== $product->name) {
            $data['slug'] = Slug::unique(Product::class, $data['name'], $product->id);
        }

        if ($request->hasFile('image_file')) {
            $data['image'] = $request->file('image_file')->store('products', 'public');
        }

        // Main image replaced (by an upload or a URL): drop the old file.
        if (isset($data['image']) && $data['image'] !== $product->image) {
            $this->deleteLocalFile($product->image);
        }

        $product->update($data);
        $this->storeGalleryImages($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Product "'.$product->name.'" updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->deleteLocalFile($product->image);
        foreach ($product->images as $image) {
            $this->deleteLocalFile($image->path);
        }

        $name = $product->name;
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product "'.$name.'" deleted.');
    }

    public function destroyImage(ProductImage $image): RedirectResponse
    {
        $this->deleteLocalFile($image->path);
        $image->delete();

        return back()->with('success', 'Image removed.');
    }

    // ------------------------------------------------------------------

    protected function validated(Request $request, ?Product $product = null): array
    {
        $live = $request->input('pricing_method') === 'live';

        // Validate everything — gallery included — before anything is saved.
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'sku' => ['nullable', 'string', 'max:80', Rule::unique('products', 'sku')->ignore($product?->id)],
            'metal' => [Rule::requiredIf($live), 'nullable', Rule::in(['Gold', 'Silver'])],
            'purity' => [Rule::requiredIf($live), 'nullable', 'string', 'max:40'],
            'weight' => [Rule::requiredIf($live), 'nullable', 'numeric', $live ? 'gt:0' : 'min:0', 'max:9999999'],
            'weight_unit' => ['nullable', Rule::in(array_keys(Product::WEIGHT_UNITS))],
            'pricing_method' => ['nullable', Rule::in(array_keys(Product::PRICING_METHODS))],
            'making_percent' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'wastage_percent' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'premium_mode' => ['nullable', Rule::in(array_keys(\App\Services\MetalPricing::MODES))],
            'premium_type' => ['nullable', Rule::in(array_keys(\App\Services\MetalPricing::TYPES))],
            'premium_value' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'premium_unit' => ['nullable', Rule::in(array_keys(\App\Services\MetalPricing::UNITS))],
            'description' => ['nullable', 'string', 'max:5000'],
            'details' => ['nullable', 'string', 'max:8000'],
            'price' => [Rule::requiredIf(! $live), 'nullable', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:price', Rule::prohibitedIf($live)],
            'stock' => ['required', 'integer', 'min:0'],
            'tag' => ['nullable', 'string', 'max:40'],
            'image' => ['nullable', 'url', 'max:1000'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'gallery' => ['nullable', 'array', 'max:8'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'metal_options' => ['nullable', 'string', 'max:2000'],
            'size_options' => ['nullable', 'string', 'max:1000'],
            'size_label' => ['nullable', 'string', 'max:40'],
            'engraving_enabled' => ['nullable', 'boolean'],
            'engraving_fee' => ['nullable', 'numeric', 'min:0'],
            'brand' => ['nullable', 'string', 'max:40'],
            'packaging_fee' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ] + \App\Support\SeoFields::rules(), [
            'sku.unique' => 'Another product already uses this SKU.',
            'sale_price.prohibited' => 'Live-rate products have no sale price: change the premium (or the making and wastage %) instead.',
            'metal.required' => 'Choose the metal: live-rate pricing needs it.',
            'purity.required' => 'Enter the purity: live-rate pricing needs it.',
            'weight.required' => 'Enter the weight: live-rate pricing needs it.',
        ]);

        $data = \App\Support\SeoFields::clean($request, $data);
        $data['pricing_method'] = $live ? 'live' : 'fixed';
        $data['weight_unit'] = $data['weight_unit'] ?? 'gram';
        foreach (['making_percent', 'wastage_percent'] as $field) {
            $data[$field] = (float) ($data[$field] ?? 0);
        }

        // The premium: follow the section's, have its own (percentage or fixed), or none. A request that sends none of the
        // premium fields (anything other than the product form) leaves an existing product's premium as it is.
        if ($product && ! $request->hasAny(['premium_mode', 'premium_type', 'premium_value', 'premium_unit'])) {
            unset($data['premium_mode'], $data['premium_type'], $data['premium_value'], $data['premium_unit']);
        } else {
            $data['premium_mode'] = $data['premium_mode'] ?? 'global';
            $data['premium_type'] = $data['premium_type'] ?? 'percent';
            $data['premium_value'] = (float) ($data['premium_value'] ?? 0);
            $data['premium_unit'] = $data['premium_type'] === 'fixed' ? ($data['premium_unit'] ?? 'piece') : 'piece';
            if ($data['premium_type'] === 'percent' && $data['premium_value'] > 1000) {
                throw \Illuminate\Validation\ValidationException::withMessages(['premium_value' => 'A percentage premium cannot be more than 1000%.']);
            }
        }

        if ($live) {
            $this->assertLivePriceWorksOut($data);
            unset($data['price'], $data['sale_price']); // calculated when the product is saved
        }

        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_active'] = $request->boolean('is_active');
        $data['sale_price'] = $data['sale_price'] ?? null;
        $data['sku'] = ($data['sku'] ?? '') !== '' ? $data['sku'] : null;
        $data['metal'] = ($data['metal'] ?? '') !== '' ? $data['metal'] : null;
        $data['purity'] = ($data['purity'] ?? '') !== '' ? $data['purity'] : null;
        $data['weight'] = ($data['weight'] ?? '') !== '' ? $data['weight'] : null;
        $data['metal_options'] = $this->parseMetals($data['metal_options'] ?? '');
        $data['size_options'] = $this->parseSizes($data['size_options'] ?? '');
        $data['size_label'] = $data['size_label'] ?? null;
        $data['engraving_enabled'] = $request->boolean('engraving_enabled');
        $data['engraving_fee'] = (float) ($data['engraving_fee'] ?? 0);
        unset($data['image_file'], $data['gallery']);

        // Keep existing image when neither URL nor file is provided.
        if (empty($data['image'])) {
            unset($data['image']);
        }

        return $data;
    }

    /**
     * "Yellow gold | 0" per line → [['name' => 'Yellow gold', 'price' => 0.0], …]
     */
    protected function parseMetals(string $input): ?array
    {
        $metals = [];

        foreach (preg_split('/\R/', $input) as $i => $line) {
            if (trim($line) === '') {
                continue;
            }

            [$name, $price] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '0');
            $price = str_replace(['+', ' '], '', $price === '' ? '0' : $price);

            if ($name === '' || ! is_numeric($price)) {
                throw ValidationException::withMessages([
                    'metal_options' => 'Line '.($i + 1).' should look like "Rose gold | 20" (name | extra price).',
                ]);
            }

            $metals[] = ['name' => $name, 'price' => round((float) $price, 2)];
        }

        return $metals ?: null;
    }

    /** "5, 6, 7" → ["5", "6", "7"] */
    protected function parseSizes(string $input): ?array
    {
        $sizes = collect(preg_split('/[,\n]/', $input))
            ->map(fn ($s) => trim($s))
            ->filter(fn ($s) => $s !== '')
            ->unique()
            ->values()
            ->all();

        return $sizes ?: null;
    }

    protected function storeGalleryImages(Request $request, Product $product): void
    {
        $offset = $product->images()->count();

        foreach ($request->file('gallery', []) as $i => $file) {
            $product->images()->create([
                'path' => $file->store('products', 'public'),
                'sort_order' => $offset + $i,
            ]);
        }
    }

    /** Delete an uploaded file, unless it's a URL or past orders still show it. */
    /** A live-rate product needs a recognised purity and a rate on the board for its metal. */
    protected function assertLivePriceWorksOut(array $data): void
    {
        if (ProductPricing::purityFactor($data['metal'], $data['purity']) === null) {
            throw ValidationException::withMessages([
                'purity' => $data['metal'] === 'Gold'
                    ? 'Purity not recognised. Use karats such as 24K, 22K, 21K or 18K.'
                    : 'Purity not recognised. Use a fineness such as 925 or 999.',
            ]);
        }

        if (app(ProductPricing::class)->rateFor($data['metal']) === null) {
            throw ValidationException::withMessages([
                'pricing_method' => "There is no {$data['metal']} price on the rates board yet. Add one in Admin → Live rates first.",
            ]);
        }
    }

    protected function deleteLocalFile(?string $path): void
    {
        if (! $path || Str::startsWith($path, ['http://', 'https://'])) {
            return;
        }

        if (OrderItem::where('product_image', $path)->exists()) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
