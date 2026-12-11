@extends('layouts.admin')

@section('title', 'SEO')

@section('content')
@if ($hidden)
    <div class="reject-note" style="margin-bottom:18px">The whole store is currently hidden from Google (Admin → Settings → Search engines). Nothing below is indexed until you untick that box.</div>
@endif
<p class="muted" style="font-size:13.5px;margin:0 0 16px">Set the title and description Google shows for each main page. Leave a box empty to keep the automatic text. Product, category, article and policy-page SEO is edited on their own pages. The sitemap (<a class="row-link" href="{{ route('seo.sitemap') }}" target="_blank" rel="noopener">/sitemap.xml</a>) and robots file (<a class="row-link" href="{{ route('seo.robots') }}" target="_blank" rel="noopener">/robots.txt</a>) are generated automatically.</p>

<form class="adm-form" method="POST" action="{{ route('admin.seo.update') }}">
    @csrf
    @foreach ($pages as $route => $page)
        <div class="adm-panel">
            <h2>{{ $page['label'] }} <a href="{{ $page['url'] }}" target="_blank" rel="noopener" class="muted" style="font-size:12px;font-weight:400;margin-left:8px">{{ $page['url'] }}</a></h2>
            <div class="form-grid">
                <div class="field full">
                    <label for="{{ $page['key'] }}_title">Page title (about 60 characters)</label>
                    <input id="{{ $page['key'] }}_title" type="text" name="{{ $page['key'] }}_title" maxlength="70" value="{{ old($page['key'].'_title', $page['title']) }}">
                    @error($page['key'].'_title')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field full">
                    <label for="{{ $page['key'] }}_description">Meta description (about 160 characters)</label>
                    <textarea id="{{ $page['key'] }}_description" name="{{ $page['key'] }}_description" rows="2" maxlength="320">{{ old($page['key'].'_description', $page['description']) }}</textarea>
                    @error($page['key'].'_description')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field full">
                    <label for="{{ $page['key'] }}_canonical">Canonical URL (leave empty unless this page duplicates another)</label>
                    <input id="{{ $page['key'] }}_canonical" type="url" name="{{ $page['key'] }}_canonical" maxlength="500" value="{{ old($page['key'].'_canonical', $page['canonical']) }}" placeholder="https://laxjewellers.com/…">
                    @error($page['key'].'_canonical')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            </div>
            <label class="switch-row">
                <input type="checkbox" name="{{ $page['key'] }}_noindex" value="1" @checked(old($page['key'].'_noindex', $page['noindex']))>
                Hide this page from search engines (noindex)
            </label>
        </div>
    @endforeach
    <button type="submit" class="btn-sm">Save SEO settings</button>
</form>
@endsection