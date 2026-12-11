<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::ordered()->with('parent')->withCount('products')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category, 'groups' => Category::groups()->get()]);
    }

    /** New categories are always a sub-category of one of the five menu groups. */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['parent_id'] = $request->validate([
            'parent_id' => ['required', Rule::exists('categories', 'id')->whereNull('parent_id')->whereIn('slug', Category::GROUP_SLUGS)],
        ])['parent_id'];

        // Slug = URL segment (/gold-jewellery/<slug>); unique within its group.
        $base = Str::slug($data['name']) ?: 'category';
        $data['slug'] = $base;
        for ($n = 2; Category::where('parent_id', $data['parent_id'])->where('slug', $data['slug'])->exists(); $n++) {
            $data['slug'] = $base.'-'.$n;
        }

        if ($request->hasFile('image_file')) {
            $data['image'] = $request->file('image_file')->store('categories', 'public');
        }

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request);

        // The slug is part of the public URL (/gold-jewellery/rings), so renaming never changes it.

        if ($request->hasFile('image_file')) {
            $data['image'] = $request->file('image_file')->store('categories', 'public');
        }

        // Image replaced (by an upload or a URL): drop the old file.
        if (isset($data['image']) && $data['image'] !== $category->image) {
            $this->deleteLocalFile($category->image);
        }

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->isGroup()) {
            return back()->with('error', 'Gold, Silver and Gold-Plated Jewellery and Gold/Silver Bars are the store menu and cannot be deleted.');
        }

        if ($category->children()->exists()) {
            return back()->with('error', 'This category has sub-categories. Delete them first.');
        }

        if ($category->products()->exists()) {
            return back()->with('error', 'This category still has products. Move or delete them first.');
        }

        $this->deleteLocalFile($category->image);
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'url', 'max:1000'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ] + \App\Support\SeoFields::rules());

        $data = \App\Support\SeoFields::clean($request, $data);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        unset($data['image_file']);

        if (empty($data['image'])) {
            unset($data['image']);
        }

        return $data;
    }

    protected function deleteLocalFile(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk('public')->delete($path);
        }
    }
}
