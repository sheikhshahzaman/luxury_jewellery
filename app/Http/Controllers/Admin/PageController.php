<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\SeoFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin → Pages: policies and other editable pages shown at /pages/{slug} and linked from the footer. */
class PageController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.pages.index', [
            'pages' => Page::query()
                ->when($request->query('q'), fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
                ->orderBy('sort_order')->orderBy('title')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.pages.form', ['page' => new Page(['is_published' => true, 'show_in_footer' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Page::uniqueSlug(($data['slug'] ?? null) ?: $data['title']);
        Page::create($data);

        return redirect()->route('admin.pages.index')->with('success', 'Page saved.');
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.form', compact('page'));
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Page::uniqueSlug(($data['slug'] ?? null) ?: $data['title'], $page->id);
        $page->update($data);

        return redirect()->route('admin.pages.index')->with('success', 'Page updated.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', 'Page deleted.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:100000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ] + SeoFields::rules(false));

        $data = SeoFields::clean($request, $data);
        $data['is_published'] = $request->boolean('is_published');
        $data['show_in_footer'] = $request->boolean('show_in_footer');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}