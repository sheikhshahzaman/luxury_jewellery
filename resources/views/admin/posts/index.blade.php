@extends('layouts.admin')

@section('title', 'News & Blog')

@section('content')
<div class="adm-toolbar">
    <span style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('admin.posts.index') }}" @class(['btn-sm', 'ghost' => $type !== null])>All</a>
        <a href="{{ route('admin.posts.index', ['type' => 'news']) }}" @class(['btn-sm', 'ghost' => $type !== 'news'])>News</a>
        <a href="{{ route('admin.posts.index', ['type' => 'blog']) }}" @class(['btn-sm', 'ghost' => $type !== 'blog'])>Gold information</a>
    </span>
    <span style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('admin.posts.create', ['type' => 'news']) }}" class="btn-sm ghost">+ New news article</a>
        <a href="{{ route('admin.posts.create', ['type' => 'blog']) }}" class="btn-sm">+ New blog article</a>
    </span>
</div>
<p style="color:var(--moss);font-size:13.5px;margin:-6px 0 16px">Articles appear at <a href="{{ route('news.index') }}" target="_blank" style="text-decoration:underline">/news</a> and <a href="{{ route('blog.index') }}" target="_blank" style="text-decoration:underline">/blogs</a> once published and their date has arrived.</p>

<div class="adm-table-wrap">
    <table class="adm-table">
        <thead>
            <tr><th style="min-width:260px">Title</th><th>Section</th><th>Category</th><th>Published</th><th>Status</th><th>Roman Urdu</th><th style="text-align:right">Actions</th></tr>
        </thead>
        <tbody>
            @forelse ($posts as $post)
                @php $live = $post->is_published && $post->published_at && $post->published_at->lte(now()); @endphp
                <tr>
                    <td><a class="row-link" href="{{ route('admin.posts.edit', $post) }}">{{ $post->title }}</a></td>
                    <td class="muted">{{ $post->type === 'news' ? 'News' : 'Gold information' }}</td>
                    <td class="muted">{{ $post->category ?: '—' }}</td>
                    <td class="muted">{{ $post->published_at?->format('j M Y, H:i') ?? '—' }}</td>
                    <td><span class="badge {{ $live ? 'b-verified' : 'b-cancelled' }}">{{ $live ? 'Live' : ($post->is_published ? 'Scheduled' : 'Draft') }}</span></td>
                    <td>
                        @if ($post->type === 'blog')
                            @php $ur = $post->translations->firstWhere('locale', 'ur'); @endphp
                            @if ($ur)
                                <span class="badge {{ $ur->is_published ? 'b-verified' : 'b-cancelled' }}">{{ $ur->is_published ? 'Live' : 'Hidden' }}</span>
                            @else
                                <span class="muted">None</span>
                            @endif
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td>
                        <div class="actions">
                            @if ($live)<a href="{{ $post->url }}" target="_blank" class="btn-sm ghost">View</a>@endif
                            <a href="{{ route('admin.posts.edit', $post) }}" class="btn-sm ghost">Edit</a>
                            <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm('Delete this article? This cannot be undone.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-sm danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="adm-empty"><span class="gem">✦</span>No articles yet.</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $posts->links('partials.pager') }}
@endsection