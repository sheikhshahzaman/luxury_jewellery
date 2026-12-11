<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CustomerReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $reviews = CustomerReview::query()
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('body', 'like', "%{$term}%")))
            ->when($status === 'published', fn ($q) => $q->where('is_published', true))
            ->when($status === 'hidden', fn ($q) => $q->where('is_published', false))
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        return view('admin.customer-reviews.index', compact('reviews'));
    }

    public function create(): View
    {
        return view('admin.customer-reviews.form', ['review' => new CustomerReview(['rating' => 5, 'source' => 'Google', 'reviewed_on' => now()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('photo_file')) {
            $data['photo'] = $request->file('photo_file')->store('customer-reviews', 'public');
        }
        CustomerReview::create($data);

        return redirect()->route('admin.customer-reviews.index')->with('success', 'Review added.');
    }

    public function edit(CustomerReview $customerReview): View
    {
        return view('admin.customer-reviews.form', ['review' => $customerReview]);
    }

    public function update(Request $request, CustomerReview $customerReview): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('photo_file')) {
            $this->deleteFile($customerReview->photo);
            $data['photo'] = $request->file('photo_file')->store('customer-reviews', 'public');
        } elseif ($request->boolean('remove_photo')) {
            $this->deleteFile($customerReview->photo);
            $data['photo'] = null;
        }
        $customerReview->update($data);

        return redirect()->route('admin.customer-reviews.index')->with('success', 'Review updated.');
    }

    public function destroy(CustomerReview $customerReview): RedirectResponse
    {
        $this->deleteFile($customerReview->photo);
        $customerReview->delete();

        return redirect()->route('admin.customer-reviews.index')->with('success', 'Review deleted.');
    }

    /** Publish or unpublish from the list. */
    public function toggle(CustomerReview $customerReview): RedirectResponse
    {
        $customerReview->update(['is_published' => ! $customerReview->is_published]);

        return back()->with('success', $customerReview->is_published ? 'Review published.' : 'Review hidden.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'max:3000'],
            'reviewed_on' => ['nullable', 'date', 'before_or_equal:today'],
            'source' => ['nullable', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_published' => ['nullable', 'boolean'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        unset($data['photo_file']);
        $data['is_published'] = $request->boolean('is_published');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['source'] = trim((string) ($data['source'] ?? '')) ?: 'Google';

        return $data;
    }

    protected function deleteFile(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }
}