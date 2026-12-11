{{-- Search-engine fields shared by products, categories, articles and pages. $model, optional $altField (adds the image alt text box). --}}
<div class="adm-panel">
    <h2>Search engines (SEO)</h2>
    <p class="muted" style="font-size:13px;margin:0 0 14px">All optional. Anything left empty keeps the automatic title, description and link.</p>
    <div class="form-grid">
        <div class="field full">
            <label for="meta_title">Page title (about 60 characters)</label>
            <input id="meta_title" type="text" name="meta_title" maxlength="70" value="{{ old('meta_title', $model->meta_title) }}" placeholder="Shown in Google results and the browser tab">
            @error('meta_title')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="field full">
            <label for="meta_description">Meta description (about 160 characters)</label>
            <textarea id="meta_description" name="meta_description" rows="2" maxlength="320">{{ old('meta_description', $model->meta_description) }}</textarea>
            @error('meta_description')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        @if (! empty($altField))
            <div class="field full">
                <label for="image_alt">Image description (alt text, for accessibility and image search)</label>
                <input id="image_alt" type="text" name="image_alt" maxlength="255" value="{{ old('image_alt', $model->image_alt) }}" placeholder="e.g. 22K gold ring with floral pattern">
                @error('image_alt')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        @endif
        <div class="field full">
            <label for="canonical_url">Canonical URL (only if this page duplicates another)</label>
            <input id="canonical_url" type="url" name="canonical_url" maxlength="500" value="{{ old('canonical_url', $model->canonical_url) }}" placeholder="https://laxjewellers.com/…">
            @error('canonical_url')<span class="field-error">{{ $message }}</span>@enderror
        </div>
    </div>
    <label class="switch-row">
        <input type="checkbox" name="noindex" value="1" @checked(old('noindex', $model->noindex))>
        Hide this page from search engines (noindex)
    </label>
</div>