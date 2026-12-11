<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Public News (/news) and Gold Information blog (/blogs). One controller, two post types. */
class PostController extends Controller
{
    public const PER_PAGE = 9;

    /** Labels and copy for each section. */
    public static function section(string $type): array
    {
        return $type === Post::NEWS
            ? [
                'type' => Post::NEWS, 'label' => 'News', 'h1' => 'News and announcements',
                'eyebrow' => 'Latest from LAX Jewellers',
                'intro' => 'Updates from LAX Jewellers: new collections, offers, store announcements and developments in jewellery.',
                'index' => 'news.index', 'show' => 'news.show', 'item' => 'news article',
                'empty' => 'No news has been published yet. New announcements will appear here.',
                'title' => 'News and Announcements | LAX Jewellers Islamabad',
                'description' => 'News from LAX Jewellers, Islamabad: new jewellery collections, offers, store announcements and updates from the jewellery industry.',
            ]
            : [
                'type' => Post::BLOG, 'label' => 'Gold Information', 'h1' => 'Gold information and guides',
                'eyebrow' => 'The LAX Jewellers gold guide',
                'intro' => 'Plain-language guides to gold purity, gold rates, jewellery prices, making charges, bars and caring for your gold.',
                'index' => 'blog.index', 'show' => 'blog.show', 'item' => 'article',
                'empty' => 'No articles have been published yet.',
                'title' => 'Gold Information and Guides | LAX Jewellers Islamabad',
                'description' => 'Gold guides from LAX Jewellers: gold purity (24K, 22K, 21K, 18K), gold rates in Pakistan, making charges, buying advice, bars and care.',
            ];
    }

    public function newsIndex(Request $request): View
    {
        return $this->index($request, Post::NEWS);
    }

    public function blogIndex(Request $request): View
    {
        return $this->index($request, Post::BLOG);
    }

    public function newsShow(string $slug): View
    {
        return $this->show(Post::NEWS, $slug);
    }

    public function blogShow(string $slug): View
    {
        return $this->show(Post::BLOG, $slug);
    }

    protected function index(Request $request, string $type): View
    {
        $section = self::section($type);
        $base = Post::published()->ofType($type);

        // Categories with their counts (the filter chips).
        $categories = (clone $base)->whereNotNull('category')->get(['category'])
            ->groupBy(fn ($p) => Str::slug($p->category))
            ->map(fn ($g) => ['name' => $g->first()->category, 'slug' => Str::slug($g->first()->category), 'count' => $g->count()])
            ->sortBy('name')->values();

        $active = $categories->firstWhere('slug', (string) $request->query('category'));
        $query = (clone $base)->when($active, fn ($q) => $q->where('category', $active['name']))->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('id');

        $posts = $query->paginate(self::PER_PAGE)->withQueryString();
        $page = $posts->currentPage();

        return view('posts.index', [
            'section' => $section,
            'posts' => $posts,
            'categories' => $categories,
            'active' => $active,
            'seo' => Seo::postIndex($section, $active, $page),
        ]);
    }

    protected function show(string $type, string $slug): View
    {
        $post = Post::published()->ofType($type)->where('slug', $slug)->firstOrFail();

        // Related: same category first, then the newest of the rest.
        $related = Post::published()->ofType($type)->where('id', '!=', $post->id)
            ->orderByRaw('case when category = ? then 0 else 1 end', [$post->category])
            ->orderByDesc('published_at')->take(3)->get();

        return view('posts.show', [
            'section' => self::section($type),
            'post' => $post,
            'related' => $related,
            'seo' => Seo::post($post, self::section($type)),
        ]);
    }
}