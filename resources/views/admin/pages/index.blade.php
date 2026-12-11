@extends('layouts.admin')

@section('title', 'Pages')

@section('content')
<div class="adm-toolbar">
    <form method="GET" action="{{ route('admin.pages.index') }}">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search pages…">
        <button type="submit" class="btn-sm ghost">Search</button>
    </form>
    <a href="{{ route('admin.pages.create') }}" class="btn-sm">+ New page</a>
</div>
<p class="muted" style="font-size:13.5px;margin:0 0 14px">Policies and other pages (shipping, returns, privacy, terms…). Published pages open at <code>/pages/your-slug</code> and can be linked from the footer.</p>

<div class="adm-table-wrap">
    <table class="adm-table">
        <thead><tr><th>Title</th><th>Address</th><th>Footer</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
        <tbody>
            @forelse ($pages as $page)
                <tr>
                    <td><a class="row-link" href="{{ route('admin.pages.edit', $page) }}">{{ $page->title }}</a></td>
                    <td class="muted">/pages/{{ $page->slug }}</td>
                    <td class="muted">{{ $page->show_in_footer ? 'Yes' : 'No' }}</td>
                    <td><span class="badge {{ $page->is_published ? 'b-verified' : 'b-cancelled' }}">{{ $page->is_published ? 'Published' : 'Draft' }}</span></td>
                    <td>
                        <div class="actions">
                            @if ($page->is_published)<a href="{{ $page->url }}" class="btn-sm ghost" target="_blank" rel="noopener">View</a>@endif
                            <a href="{{ route('admin.pages.edit', $page) }}" class="btn-sm ghost">Edit</a>
                            <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm({{ Js::from('Delete the page “'.$page->title.'”?') }})">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-sm danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="adm-empty"><span class="gem">✦</span>No pages yet. Add your shipping, returns, privacy and terms pages here.</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="adm-pager">{{ $pages->links() }}</div>
@endsection