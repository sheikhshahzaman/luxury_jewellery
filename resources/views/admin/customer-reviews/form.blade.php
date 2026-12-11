@extends('layouts.admin')

@section('title', $review->exists ? 'Edit review' : 'Add review')

@section('content')
<form class="adm-form" method="POST" enctype="multipart/form-data"
      action="{{ $review->exists ? route('admin.customer-reviews.update', $review) : route('admin.customer-reviews.store') }}">
    @csrf
    @if ($review->exists) @method('PUT') @endif

    <div class="adm-panel">
        <h2>Customer review</h2>
        <div class="form-grid">
            <div class="field">
                <label for="name">Customer name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $review->name) }}" maxlength="120" required>
                @error('name')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="rating">Star rating</label>
                <select id="rating" name="rating">
                    @for ($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" @selected((int) old('rating', $review->rating ?? 5) === $i)>{{ str_repeat('★', $i) }} ({{ $i }})</option>
                    @endfor
                </select>
                @error('rating')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field full">
                <label for="body">Review text</label>
                <textarea id="body" name="body" rows="6" maxlength="3000" required>{{ old('body', $review->body) }}</textarea>
                @error('body')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="reviewed_on">Review date</label>
                <input id="reviewed_on" type="date" name="reviewed_on" max="{{ now()->format('Y-m-d') }}" value="{{ old('reviewed_on', $review->reviewed_on?->format('Y-m-d')) }}">
                @error('reviewed_on')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="source">Source label</label>
                <input id="source" type="text" name="source" maxlength="40" value="{{ old('source', $review->source ?: 'Google') }}">
            </div>
            <div class="field">
                <label for="sort_order">Display order (lowest first)</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $review->sort_order ?? 0) }}">
            </div>
            <div class="field">
                <label for="photo_file">Customer photo (optional)</label>
                <input id="photo_file" type="file" name="photo_file" accept="image/png,image/jpeg,image/webp">
                @error('photo_file')<span class="field-error">{{ $message }}</span>@enderror
                @if ($review->photo_url)
                    <div style="display:flex;gap:14px;align-items:center;margin-top:10px">
                        <img class="img-preview" src="{{ $review->photo_url }}" alt="Current photo" style="width:56px;height:56px;border-radius:50%;object-fit:cover">
                        <label class="switch-row" style="margin:0"><input type="checkbox" name="remove_photo" value="1"> Remove this photo</label>
                    </div>
                @endif
            </div>
        </div>
        <label class="switch-row">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $review->exists ? $review->is_published : false))>
            Published (shown on the public Customer Reviews page)
        </label>
    </div>

    <div style="display:flex;gap:12px">
        <button type="submit" class="btn-sm">{{ $review->exists ? 'Save changes' : 'Add review' }}</button>
        <a href="{{ route('admin.customer-reviews.index') }}" class="btn-sm ghost">Cancel</a>
    </div>
</form>
@endsection