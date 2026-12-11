@extends('layouts.admin')

@section('title', 'Customer reviews')

@section('content')
<div class="adm-toolbar">
    <form method="GET" action="{{ route('admin.customer-reviews.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or review…">
        <select name="status" onchange="this.form.submit()">
            <option value="">All reviews</option>
            <option value="published" @selected(request('status') === 'published')>Published</option>
            <option value="hidden" @selected(request('status') === 'hidden')>Hidden</option>
        </select>
        <button type="submit" class="btn-sm ghost">Filter</button>
    </form>
    <span style="display:flex;gap:10px;align-items:center">
        <a href="{{ route('page.reviews') }}" target="_blank" class="btn-sm ghost">View public page</a>
        <a href="{{ route('admin.customer-reviews.create') }}" class="btn-sm">+ Add review</a>
    </span>
</div>
<p style="color:var(--moss);font-size:13.5px;margin:0 0 16px">Reviews you add here (for example copied from Google) appear on the public Customer Reviews page when they are published. Nothing is imported automatically.</p>

<div class="adm-table-wrap">
    <table class="adm-table">
        <thead>
            <tr><th>Order</th><th>Customer</th><th>Rating</th><th style="min-width:280px">Review</th><th>Date</th><th>Status</th><th style="text-align:right">Actions</th></tr>
        </thead>
        <tbody>
            @forelse ($reviews as $review)
                <tr>
                    <td class="muted">{{ $review->sort_order }}</td>
                    <td>
                        <a class="row-link" href="{{ route('admin.customer-reviews.edit', $review) }}">{{ $review->name }}</a>
                        <div class="muted" style="font-size:12px">{{ $review->source }}{{ $review->photo ? ' · photo' : '' }}</div>
                    </td>
                    <td><span class="stars" style="font-size:12px">{{ str_repeat('★', $review->rating) }}</span></td>
                    <td class="muted" style="max-width:380px">{{ Str::limit($review->body, 140) }}</td>
                    <td class="muted">{{ $review->reviewed_on?->format('M j, Y') ?? '—' }}</td>
                    <td><span class="badge {{ $review->is_published ? 'b-verified' : 'b-cancelled' }}">{{ $review->is_published ? 'Published' : 'Hidden' }}</span></td>
                    <td>
                        <div class="actions">
                            <form method="POST" action="{{ route('admin.customer-reviews.toggle', $review) }}">
                                @csrf
                                <button type="submit" class="btn-sm ghost">{{ $review->is_published ? 'Unpublish' : 'Publish' }}</button>
                            </form>
                            <a href="{{ route('admin.customer-reviews.edit', $review) }}" class="btn-sm ghost">Edit</a>
                            <form method="POST" action="{{ route('admin.customer-reviews.destroy', $review) }}" onsubmit="return confirm('Delete this review? This cannot be undone.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-sm danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="adm-empty"><span class="gem">✦</span>No reviews yet. Add the first one with “+ Add review”.</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top:20px">{{ $reviews->links('partials.pager') }}</div>
@endsection