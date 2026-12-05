@extends('layouts.admin')

@section('title', $post->exists ? 'Edit article' : 'New article')

@section('content')
<form class="adm-form" method="POST" enctype="multipart/form-data"
      action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}">
    @csrf
    @if ($post->exists) @method('PUT') @endif

    <div class="adm-panel">
        <h2>Article</h2>
        <div class="form-grid">
            <div class="field">
                <label for="type">Section</label>
                <select id="type" name="type">
                    <option value="news" @selected(old('type', $post->type) === 'news')>News (/news)</option>
                    <option value="blog" @selected(old('type', $post->type) === 'blog')>Gold information (/blogs)</option>
                </select>
            </div>
            <div class="field">
                <label for="category">Category</label>
                <input id="category" type="text" name="category" list="post-cats" value="{{ old('category', $post->category) }}" placeholder="e.g. Announcements, Offers, Gold basics">
                <datalist id="post-cats">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
            </div>
            <div class="field full">
                <label for="title">Title</label>
                <input id="title" type="text" name="title" value="{{ old('title', $post->title) }}" maxlength="160" required>
                @error('title')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field full">
                <label for="slug">URL slug (optional)</label>
                <input id="slug" type="text" name="slug" value="{{ old('slug', $post->slug) }}" placeholder="made from the title if left empty">
            </div>
            <div class="field full">
                <label for="excerpt">Short description (shown on cards and in search results)</label>
                <textarea id="excerpt" name="excerpt" rows="2" maxlength="400">{{ old('excerpt', $post->excerpt) }}</textarea>
            </div>
            <div class="field full">
                <label for="body">Article text</label>
                <textarea id="body" name="body" rows="18" required style="font-family:ui-monospace,Consolas,monospace;font-size:14px">{{ old('body', $post->body) }}</textarea>
                <span class="form-note">Write in Markdown: <code>## Heading</code> for a section, <code>### Subheading</code>, <code>**bold**</code>, <code>* list item</code>, <code>[link text](/gold-rate)</code>. Raw HTML is removed. Only publish facts you can stand behind: no invented news or prices.</span>
                @error('body')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>
    </div>

    <div class="adm-panel">
        <h2>Featured image</h2>
        <div class="form-grid">
            <div class="field">
                <label for="image_file">Upload an image</label>
                <input id="image_file" type="file" name="image_file" accept="image/*">
                @error('image_file')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="image">…or paste an image URL</label>
                <input id="image" type="url" name="image" value="{{ old('image', \Illuminate\Support\Str::startsWith((string) $post->image, ['http://', 'https://']) ? $post->image : '') }}" placeholder="https://">
                @error('image')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>
        @if ($post->image_url)
            <div style="display:flex;align-items:center;gap:16px;margin-top:14px">
                <img src="{{ $post->image_url }}" alt="" style="width:160px;height:100px;object-fit:cover;border-radius:12px;border:1px solid var(--line)">
                <label class="switch-row" style="margin:0"><input type="checkbox" name="remove_image" value="1"> Remove this image</label>
            </div>
        @endif
    </div>

    <div class="adm-panel">
        <h2>Author and publishing</h2>
        <div class="form-grid">
            <div class="field">
                <label for="author_name">Author name</label>
                <input id="author_name" type="text" name="author_name" value="{{ old('author_name', $post->author_name) }}" required>
            </div>
            <div class="field">
                <label for="author_role">Author role (optional)</label>
                <input id="author_role" type="text" name="author_role" value="{{ old('author_role', $post->author_role) }}">
            </div>
            <div class="field">
                <label for="published_at">Publication date and time</label>
                <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}">
                <span class="form-note">A date in the future schedules the article.</span>
            </div>
        </div>
        <label class="switch-row">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $post->exists ? $post->is_published : true))>
            Published (untick to keep it as a draft)
        </label>
    </div>

    <div class="adm-panel">
        <h2>Search and sharing (optional)</h2>
        <div class="form-grid">
            <div class="field full">
                <label for="meta_title">Meta title (up to about 60 characters)</label>
                <input id="meta_title" type="text" name="meta_title" maxlength="70" value="{{ old('meta_title', $post->meta_title) }}" placeholder="the article title plus the store name is used if empty">
            </div>
            <div class="field full">
                <label for="meta_description">Meta description (up to about 160 characters)</label>
                <textarea id="meta_description" name="meta_description" rows="2" maxlength="170">{{ old('meta_description', $post->meta_description) }}</textarea>
            </div>
        </div>
    </div>

    <div style="display:flex;gap:12px">
        <button type="submit" class="btn-sm">{{ $post->exists ? 'Save changes' : 'Save article' }}</button>
        <a href="{{ route('admin.posts.index') }}" class="btn-sm ghost">Cancel</a>
    </div>
</form>
@endsection