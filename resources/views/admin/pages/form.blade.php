@extends('layouts.admin')

@section('title', $page->exists ? 'Edit page' : 'New page')

@section('content')
<form class="adm-form" method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}">
    @csrf
    @if ($page->exists) @method('PUT') @endif

    <div class="adm-panel">
        <h2>Page</h2>
        <div class="form-grid">
            <div class="field full">
                <label for="title">Title</label>
                <input id="title" type="text" name="title" value="{{ old('title', $page->title) }}" maxlength="160" required placeholder="e.g. Shipping policy">
                @error('title')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="slug">URL slug (optional)</label>
                <input id="slug" type="text" name="slug" value="{{ old('slug', $page->slug) }}" placeholder="made from the title if empty">
            </div>
            <div class="field">
                <label for="sort_order">Order in the footer</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $page->sort_order ?? 0) }}">
            </div>
            <div class="field full">
                <label for="body">Page text</label>
                <textarea id="body" name="body" rows="18" required style="font-family:ui-monospace,Consolas,monospace;font-size:14px">{{ old('body', $page->body) }}</textarea>
                <span class="form-note">Write in Markdown: <code>## Heading</code>, <code>**bold**</code>, <code>* list item</code>, <code>[link text](/gold-rate)</code>. Raw HTML is removed. Only state policies you actually follow.</span>
                @error('body')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>
        <label class="switch-row">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->exists ? $page->is_published : true))>
            Published (untick to keep it as a draft)
        </label>
        <label class="switch-row">
            <input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $page->exists ? $page->show_in_footer : true))>
            Show a link to this page in the website footer
        </label>
    </div>

    @include('admin.partials.seo-fields', ['model' => $page])

    <div style="display:flex;gap:12px">
        <button type="submit" class="btn-sm">{{ $page->exists ? 'Save changes' : 'Save page' }}</button>
        <a href="{{ route('admin.pages.index') }}" class="btn-sm ghost">Cancel</a>
    </div>
</form>
@endsection