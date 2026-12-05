<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    protected function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@posts.test', 'password' => 'password', 'role' => 'admin']);
    }

    protected function news(array $attrs = []): Post
    {
        return Post::create($attrs + [
            'type' => 'news', 'title' => 'New bridal collection arrives', 'slug' => 'new-bridal-collection',
            'excerpt' => 'A short summary.', 'body' => "First paragraph.\n\n## A section\n\nMore text.", 'category' => 'Collections',
            'author_name' => 'LAX Jewellers', 'is_published' => true, 'published_at' => now()->subHour(),
        ]);
    }

    public function test_the_ten_gold_guides_are_added_and_news_starts_empty(): void
    {
        $guides = Post::ofType('blog')->get();
        $this->assertCount(10, $guides);
        $this->assertSame(0, Post::ofType('news')->count()); // no invented news

        foreach ([
            'gold-purity-explained-24k-22k-21k-18k', 'how-to-calculate-gold-prices-in-pakistan', 'gold-rate-per-tola-and-per-gram',
            'difference-between-22k-and-24k-gold', 'gold-jewellery-buying-guide', 'how-gold-making-charges-work', 'gold-investment-basics',
            'gold-bars-and-bullion-information', 'how-to-identify-genuine-gold', 'gold-jewellery-care-and-maintenance',
        ] as $slug) {
            $this->assertTrue($guides->contains('slug', $slug), $slug);
        }
        // Guides are evergreen: no rupee prices, and an investment guide that says it is not advice.
        foreach ($guides as $g) {
            $this->assertDoesNotMatchRegularExpression('/\bRs\.?\s?\d/', $g->body, $g->slug);
        }
        $this->assertStringContainsString('not financial advice', $guides->firstWhere('slug', 'gold-investment-basics')->body);
    }

    public function test_blog_listing_has_cards_categories_pagination_and_seo(): void
    {
        $html = $this->get('/blogs')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(9, substr_count($html, '<article class="pc'));
        foreach (['Gold Purity Explained: 24K, 22K, 21K and 18K', 'Gold basics', 'Buying guides', 'Investing'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString('<time datetime=', $html);
        $this->assertStringContainsString('rel="canonical"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/blogs').'">', $html);
        $this->assertStringContainsString('Gold Information and Guides | LAX Jewellers Islamabad', $html);

        // Page 2 holds the tenth article, with its own canonical and title.
        $two = $this->get('/blogs?page=2')->assertOk()->getContent();
        $this->assertSame(1, substr_count($two, '<article class="pc'));
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/blogs?page=2').'">', $two);
        $this->assertStringContainsString('Page 2', $two);

        // Category filter.
        $cat = $this->get('/blogs?category=investing')->assertOk()->getContent();
        $this->assertSame(2, substr_count($cat, '<article class="pc'));
        $this->assertStringContainsString('Gold Investment Basics', $cat);
        $this->assertStringNotContainsString('Gold Jewellery Care and Maintenance', $cat);
    }

    public function test_article_page_has_structure_related_articles_links_and_structured_data(): void
    {
        Setting::set('hide_from_search', '0');
        $html = $this->get('/blogs/gold-purity-explained-24k-22k-21k-18k')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertGreaterThanOrEqual(4, substr_count($html, '<h2'));
        $this->assertGreaterThanOrEqual(2, substr_count($html, '<h3'));
        $this->assertStringContainsString('By <b>LAX Jewellers Editorial Team</b>', $html);
        $this->assertStringContainsString('min read', $html);
        $this->assertStringContainsString('<table>', $html);
        // Internal links to the rate page, collections and other guides.
        foreach (['href="/gold-rate"', 'href="/gold-jewellery"', 'href="/gold-bars"', 'href="/blogs/how-to-calculate-gold-prices-in-pakistan"'] as $link) {
            $this->assertStringContainsString($link, $html, $link);
        }
        // Related articles: three others, same category first.
        preg_match('/Related articles.*$/s', $html, $rel);
        $this->assertSame(3, substr_count($rel[0], '<article class="pc'));
        $this->assertStringContainsString('Difference Between 22K and 24K Gold', $rel[0]);

        // SEO and sharing.
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/blogs/gold-purity-explained-24k-22k-21k-18k').'">', $html);
        $this->assertStringContainsString('<title>Gold Purity Explained: 24K, 22K, 21K, 18K | LAX Jewellers</title>', $html);
        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertStringContainsString('property="og:image"', $html);
        $this->assertStringContainsString('property="article:published_time"', $html);
        $this->assertStringContainsString('name="twitter:title"', $html);
        $this->assertStringContainsString('content="index, follow', $html);

        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);
        $nodes = collect($m[1])->flatMap(fn ($j) => json_decode($j, true)['@graph'] ?? []);
        $this->assertContains('BreadcrumbList', $nodes->pluck('@type')->all());
        $article = $nodes->firstWhere('@type', 'BlogPosting');
        $this->assertNotNull($article);
        $this->assertSame('Gold Purity Explained: 24K, 22K, 21K and 18K', $article['headline']);
        $this->assertArrayHasKey('datePublished', $article);
        $this->assertArrayHasKey('dateModified', $article);
        $this->assertSame('Organization', $article['author']['@type']);
    }

    public function test_news_page_shows_an_honest_empty_state_then_published_articles_only(): void
    {
        $this->get('/news')->assertOk()->assertSee('No news has been published yet');

        $live = $this->news();
        $this->news(['title' => 'Draft piece', 'slug' => 'draft-piece', 'is_published' => false]);
        $this->news(['title' => 'Scheduled piece', 'slug' => 'scheduled-piece', 'published_at' => now()->addDay()]);

        $html = $this->get('/news')->assertOk()->getContent();
        $this->assertStringContainsString('New bridal collection arrives', $html);
        $this->assertStringNotContainsString('Draft piece', $html);
        $this->assertStringNotContainsString('Scheduled piece', $html);
        $this->assertStringContainsString('Collections', $html); // category chip

        $page = $this->get('/news/new-bridal-collection')->assertOk()->getContent();
        $this->assertStringContainsString('<h2>A section</h2>', $page);
        $this->assertMatchesRegularExpression('/"@type":"NewsArticle"/', $page);
        $this->get('/news/draft-piece')->assertNotFound();
        $this->get('/news/scheduled-piece')->assertNotFound();
        $this->get('/blogs/new-bridal-collection')->assertNotFound(); // slugs belong to their section
        $this->assertSame(url('/news/new-bridal-collection'), $live->url);
    }

    public function test_article_text_is_markdown_with_raw_html_removed(): void
    {
        $this->news(['title' => 'Safe', 'slug' => 'safe', 'body' => "Hello <script>alert(1)</script> **bold** [x](javascript:alert(1))"]);
        $html = $this->get('/news/safe')->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('<strong>bold</strong>', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
    }

    public function test_sitemap_lists_both_sections_and_only_published_articles(): void
    {
        $this->news();
        $this->news(['title' => 'Hidden', 'slug' => 'hidden', 'is_published' => false]);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        foreach (['/blogs', '/news', '/news/new-bridal-collection', '/blogs/how-to-identify-genuine-gold'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml, $path);
        }
        $this->assertStringNotContainsString('/news/hidden', $xml);
    }

    public function test_footer_and_mobile_menu_link_to_news_and_gold_information(): void
    {
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($home, 'href="'.route('blog.index').'"'));
        $this->assertGreaterThanOrEqual(2, substr_count($home, 'href="'.route('news.index').'"'));
    }

    public function test_admin_can_publish_edit_and_delete_articles_and_customers_cannot(): void
    {
        $this->actingAs(User::create(['name' => 'C', 'email' => 'c@posts.test', 'password' => 'password', 'role' => 'customer']));
        $this->get('/admin/posts')->assertForbidden();
        auth()->logout();

        $this->actingAs($this->admin());
        $this->get('/admin/posts')->assertOk()->assertSee('News &amp; Blog', false);
        $this->get('/admin/posts/create?type=news')->assertOk()->assertSee('Gold information');

        $this->post('/admin/posts', [
            'type' => 'news', 'title' => 'Store opens late on Friday', 'category' => 'Announcements', 'excerpt' => 'Hours.',
            'body' => "We open at 2 pm.\n\n## Why\n\nA short note.", 'author_name' => 'LAX Jewellers', 'is_published' => 1,
            'image' => 'https://example.test/a.jpg',
        ])->assertRedirect(route('admin.posts.index', ['type' => 'news']));

        $post = Post::where('title', 'Store opens late on Friday')->firstOrFail();
        $this->assertSame('store-opens-late-on-friday', $post->slug);
        $this->get('/news/store-opens-late-on-friday')->assertOk()->assertSee('https://example.test/a.jpg', false);

        // Same title again gets its own slug.
        $this->post('/admin/posts', ['type' => 'news', 'title' => 'Store opens late on Friday', 'body' => 'x', 'author_name' => 'A', 'is_published' => 1]);
        $this->assertTrue(Post::where('slug', 'store-opens-late-on-friday-2')->exists());

        // Edit, then unpublish.
        $this->put('/admin/posts/'.$post->id, [
            'type' => 'news', 'title' => 'Store opens late on Friday', 'slug' => 'friday-hours', 'body' => 'Updated text.', 'author_name' => 'LAX Jewellers',
        ])->assertRedirect();
        $post->refresh();
        $this->assertSame('friday-hours', $post->slug);
        $this->assertFalse($post->is_published); // checkbox left off
        $this->get('/news/friday-hours')->assertNotFound();

        // Delete.
        $this->delete('/admin/posts/'.$post->id)->assertRedirect();
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_admin_validation_rejects_bad_input(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/posts', ['type' => 'video', 'title' => '', 'body' => ''])->assertSessionHasErrors(['type', 'title', 'body', 'author_name']);
    }
}
