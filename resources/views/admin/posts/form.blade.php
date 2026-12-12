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

    {{-- Roman Urdu version: a second language of the same article (Gold information only) --}}
    @php $tr = $post->exists ? $post->translations->firstWhere('locale', 'ur') : null; @endphp
    <div class="adm-panel" id="urPanel">
        <h2>Roman Urdu version</h2>
        <p class="muted" style="font-size:13px;margin:0 0 14px">
            The same article written in Roman Urdu (Urdu in English letters). It is shown at <code>/ur/blogs/{{ $post->slug ?: 'article-slug' }}</code> with an English / Roman Urdu switch on both versions. It has its own title, text and SEO fields, and is edited and published separately from the English article. Leave it empty to publish in English only. Used for Gold information articles only.
            @if ($tr && $tr->is_published && $post->exists)<a href="{{ route('blog.show.ur', $post->slug) }}" target="_blank" style="text-decoration:underline">View it live</a>@endif
        </p>
        <div class="form-grid">
            <div class="field full">
                <label for="ur_title">Title (Roman Urdu)</label>
                <input id="ur_title" type="text" name="ur_title" value="{{ old('ur_title', $tr?->title) }}" maxlength="160" lang="ur-Latn">
                @error('ur_title')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="ur_category">Category label (Roman Urdu)</label>
                <input id="ur_category" type="text" name="ur_category" value="{{ old('ur_category', $tr?->category) }}" maxlength="80" lang="ur-Latn">
            </div>
            <div class="field full">
                <label for="ur_excerpt">Short description (Roman Urdu)</label>
                <textarea id="ur_excerpt" name="ur_excerpt" rows="2" maxlength="400" lang="ur-Latn">{{ old('ur_excerpt', $tr?->excerpt) }}</textarea>
            </div>
            <div class="field full">
                <label for="ur_body">Article text (Roman Urdu)</label>
                <textarea id="ur_body" name="ur_body" rows="18" lang="ur-Latn" style="font-family:ui-monospace,Consolas,monospace;font-size:14px">{{ old('ur_body', $tr?->body) }}</textarea>
                <span class="form-note">Same Markdown as the English article. Keep the same headings, lists and links so both versions say the same thing.</span>
                @error('ur_body')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field full">
                <label for="ur_meta_title">SEO page title, Roman Urdu (about 60 characters)</label>
                <input id="ur_meta_title" type="text" name="ur_meta_title" maxlength="70" value="{{ old('ur_meta_title', $tr?->meta_title) }}" lang="ur-Latn">
                @error('ur_meta_title')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field full">
                <label for="ur_meta_description">SEO meta description, Roman Urdu (about 160 characters)</label>
                <textarea id="ur_meta_description" name="ur_meta_description" rows="2" maxlength="320" lang="ur-Latn">{{ old('ur_meta_description', $tr?->meta_description) }}</textarea>
                @error('ur_meta_description')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field full">
                <label for="ur_image_alt">Featured image description, Roman Urdu (optional)</label>
                <input id="ur_image_alt" type="text" name="ur_image_alt" maxlength="255" value="{{ old('ur_image_alt', $tr?->image_alt) }}" lang="ur-Latn">
            </div>
        </div>
        <label class="switch-row">
            <input type="checkbox" name="ur_is_published" value="1" @checked(old('ur_is_published', $tr ? $tr->is_published : true))>
            Roman Urdu version is published (untick to hide it; the English article is not affected)
        </label>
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

    @include('admin.partials.seo-fields', ['model' => $post, 'altField' => true])

    <div class="adm-panel">
        <label class="switch-row" style="margin:0">
            <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $post->is_featured))>
            Feature this article (shown first on its list page)
        </label>
    </div>

    <div style="display:flex;gap:12px">
        <button type="submit" class="btn-sm">{{ $post->exists ? 'Save changes' : 'Save article' }}</button>
        <a href="{{ route('admin.posts.index') }}" class="btn-sm ghost">Cancel</a>
    </div>
</form>
@endsection