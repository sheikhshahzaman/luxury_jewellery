<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostTranslation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Gold Information articles in English (/blogs/{slug}) and Roman Urdu (/ur/blogs/{slug}). Nothing else on the site is bilingual. */
class BilingualBlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        Setting::set('hide_from_search', '0'); // the store is launched: pages are indexable
    }

    protected function blogs()
    {
        return Post::where('type', 'blog')->with('translations')->orderBy('id')->get();
    }

    protected function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);
    }

    protected function structure(string $markdown): array
    {
        return [
            'h2' => preg_match_all('/^## /m', $markdown), 'h3' => preg_match_all('/^### /m', $markdown),
            'bullets' => preg_match_all('/^\s*[-*] /m', $markdown), 'numbered' => preg_match_all('/^\s*\d+\. /m', $markdown),
            'table' => preg_match_all('/^\|/m', $markdown), 'images' => preg_match_all('/!\[/', $markdown),
            'bold' => preg_match_all('/\*\*/', $markdown), 'blocks' => count(array_filter(preg_split('/\n\s*\n/', $markdown))),
        ];
    }

    protected function urls(string $markdown): array
    {
        preg_match_all('/\]\(([^)]+)\)/', $markdown, $m);

        return $m[1];
    }

    // ------------------------------------------------------------------
    // The translations themselves
    // ------------------------------------------------------------------

    public function test_every_published_article_has_a_complete_roman_urdu_translation(): void
    {
        $posts = $this->blogs();
        $this->assertGreaterThanOrEqual(10, $posts->count());

        foreach ($posts as $post) {
            $t = $post->translation('ur');
            $this->assertNotNull($t, "{$post->slug} has a Roman Urdu version");
            $this->assertTrue($t->is_published, $post->slug);
            foreach (['title', 'excerpt', 'body', 'category', 'meta_title', 'meta_description'] as $field) {
                $this->assertNotEmpty($t->{$field}, "{$post->slug}: {$field}");
            }
            $this->assertNotSame($post->title, $t->title, $post->slug);
            $this->assertNotSame($post->meta_title, $t->meta_title, $post->slug);
            $this->assertLessThanOrEqual(70, mb_strlen($t->meta_title), "{$post->slug}: SEO title length");
            $this->assertLessThanOrEqual(320, mb_strlen($t->meta_description), "{$post->slug}: meta description length");

            // Nothing dropped: same headings, lists, tables, images, bold text, paragraphs and the very same links.
            $this->assertSame($this->structure($post->body), $this->structure($t->body), "{$post->slug}: same structure");
            $this->assertSame($this->urls($post->body), $this->urls($t->body), "{$post->slug}: same links in the same order");

            // Roman letters only: no Urdu (Arabic) script anywhere.
            $this->assertSame(0, preg_match('/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $t->title.$t->excerpt.$t->category.$t->body.$t->meta_title.$t->meta_description), "{$post->slug}: Roman Urdu only");
        }
    }

    public function test_technical_terms_and_figures_are_kept_exactly(): void
    {
        $purity = Post::where('slug', 'gold-purity-explained-24k-22k-21k-18k')->firstOrFail()->translation('ur')->body;
        foreach (['24K', '22K', '21K', '18K', '999', '916', '875', '750', '99.9%', '91.7%', '87.5%', '75%'] as $figure) {
            $this->assertStringContainsString($figure, $purity, $figure);
        }
        $price = Post::where('slug', 'how-to-calculate-gold-prices-in-pakistan')->firstOrFail()->translation('ur')->body;
        $this->assertStringContainsString('11.6638', $price);
        $this->assertStringContainsString('22/24', $price);
        $rate = Post::where('slug', 'gold-rate-per-tola-and-per-gram')->firstOrFail()->translation('ur')->body;
        foreach (['11.6638', '11.664', '31.1035', 'per tola', '10 tola', '2.5 gram'] as $figure) {
            $this->assertStringContainsString($figure, $rate, $figure);
        }
    }

    // ------------------------------------------------------------------
    // The two URLs and the switch
    // ------------------------------------------------------------------

    public function test_both_language_urls_open_directly_and_show_their_own_text(): void
    {
        foreach ($this->blogs() as $post) {
            $t = $post->translation('ur');

            $en = $this->get('/blogs/'.$post->slug)->assertOk()->assertSee($post->title)->getContent();
            $ur = $this->get('/ur/blogs/'.$post->slug)->assertOk()->assertSee(e($t->title), false)->getContent();

            $this->assertStringContainsString('<html lang="en"', $en);
            $this->assertStringContainsString('<html lang="ur-Latn"', $ur);
            $this->assertStringNotContainsString(e($t->title), $en);
            $this->assertStringNotContainsString('class="display">'.e($post->title).'</h1>', $ur);
        }
    }

    public function test_the_switch_opens_the_same_article_in_the_other_language(): void
    {
        $post = Post::where('slug', 'gold-investment-basics')->firstOrFail();
        $en = url('/blogs/gold-investment-basics');
        $ur = url('/ur/blogs/gold-investment-basics');

        $english = $this->get('/blogs/gold-investment-basics')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/class="lang-switch"/', $english);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote($en, '#').'"\s+lang="en"\s+hreflang="en"\s+class="on"\s+aria-current="page"\s*>English</a>#', $english, 'English is the active button');
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote($ur, '#').'"\s+lang="ur-Latn"\s+hreflang="ur-Latn"\s*>Roman Urdu</a>#', $english, 'Roman Urdu is the inactive button');

        $roman = $this->get('/ur/blogs/gold-investment-basics')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote($ur, '#').'"\s+lang="ur-Latn"\s+hreflang="ur-Latn"\s+class="on"\s+aria-current="page"\s*>Roman Urdu</a>#', $roman, 'Roman Urdu is the active button');
        $this->assertStringContainsString('href="'.$en.'"', $roman);                       // English button goes to the same article, no /ur/
        $this->assertStringNotContainsString('href="'.$ur.'" lang="en"', $roman);
        $this->assertSame($post->slug, basename($en));
    }

    public function test_the_switch_never_points_at_another_article_or_the_listing(): void
    {
        foreach ($this->blogs() as $post) {
            $html = $this->get('/ur/blogs/'.$post->slug)->assertOk()->getContent();
            preg_match('#<nav class="lang-switch".*?</nav>#s', $html, $m);
            $this->assertNotEmpty($m, $post->slug);
            preg_match_all('#href="([^"]+)"#', $m[0], $hrefs);
            $this->assertEqualsCanonicalizing([url('/blogs/'.$post->slug), url('/ur/blogs/'.$post->slug)], $hrefs[1], $post->slug);
        }
    }

    public function test_an_article_without_a_published_translation_falls_back_to_its_own_english_version(): void
    {
        $post = Post::where('slug', 'gold-investment-basics')->firstOrFail();

        // unpublished translation
        $post->translation('ur')->update(['is_published' => false]);
        $this->get('/ur/blogs/gold-investment-basics')->assertRedirect(url('/blogs/gold-investment-basics'));
        $english = $this->get('/blogs/gold-investment-basics')->assertOk()->getContent();
        $this->assertStringContainsString('class="off" aria-disabled="true"', $english);   // Roman Urdu shown as not available
        $this->assertStringNotContainsString('hreflang="ur-Latn"', $english);

        // no translation at all
        PostTranslation::where('post_id', $post->id)->delete();
        $this->get('/ur/blogs/gold-investment-basics')->assertRedirect(url('/blogs/gold-investment-basics'));

        // an article that does not exist is simply not found
        $this->get('/ur/blogs/no-such-article')->assertNotFound();
    }

    public function test_a_draft_article_is_not_reachable_in_either_language(): void
    {
        Post::where('slug', 'gold-investment-basics')->update(['is_published' => false]);
        $this->get('/blogs/gold-investment-basics')->assertNotFound();
        $this->get('/ur/blogs/gold-investment-basics')->assertNotFound();
    }

    // ------------------------------------------------------------------
    // The listing
    // ------------------------------------------------------------------

    public function test_the_listing_shows_each_article_once_and_only_in_english(): void
    {
        $published = Post::published()->ofType('blog')->count();
        $this->assertGreaterThanOrEqual(10, $published);

        $page = $this->get('/blogs')->assertOk()->getContent();
        $this->assertSame(min($published, 9), preg_match_all('/<article class="pc[ "]/', $page), 'same number of cards as before (9 per page)');
        $this->assertStringNotContainsString('/ur/', $page);
        $this->assertStringNotContainsString('lang-switch', $page);

        $second = $this->get('/blogs?page=2')->assertOk()->getContent();
        $this->assertSame($published - 9, preg_match_all('/<article class="pc[ "]/', $second));
        $this->assertStringNotContainsString('/ur/', $second);
        foreach (Post::published()->ofType('blog')->get() as $post) {
            $this->assertSame(1, substr_count($page.$second, 'href="'.url('/blogs/'.$post->slug).'" tabindex'), "{$post->slug} listed once");
        }
    }

    // ------------------------------------------------------------------
    // SEO
    // ------------------------------------------------------------------

    public function test_each_version_has_its_own_canonical_and_both_have_hreflang(): void
    {
        $en = url('/blogs/how-gold-making-charges-work');
        $ur = url('/ur/blogs/how-gold-making-charges-work');
        $post = Post::where('slug', 'how-gold-making-charges-work')->firstOrFail();
        $t = $post->translation('ur');

        foreach ([['/blogs/how-gold-making-charges-work', $en, $post->meta_title], ['/ur/blogs/how-gold-making-charges-work', $ur, $t->meta_title]] as [$path, $canonical, $title]) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('<link rel="canonical" href="'.$canonical.'">', $html, $path);
            $this->assertStringContainsString('<title>'.e($title).'</title>', $html, $path);
            foreach (['en' => $en, 'ur-Latn' => $ur, 'x-default' => $en] as $lang => $href) {
                $this->assertStringContainsString('<link rel="alternate" hreflang="'.$lang.'" href="'.$href.'">', $html, "$path hreflang $lang");
            }
            preg_match('/name="robots" content="([^"]+)"/', $html, $robots);
            $this->assertSame('index, follow, max-image-preview:large', $robots[1] ?? null, "$path is indexable");
        }

        $roman = $this->get('/ur/blogs/how-gold-making-charges-work')->getContent();
        $this->assertStringContainsString('"inLanguage":"ur-Latn"', $roman);
        $this->assertMatchesRegularExpression('#"@id":"'.preg_quote(str_replace('/', '\/', $ur), '#').'"|"@id":"'.preg_quote($ur, '#').'"#', $roman);
        $this->assertStringContainsString('<meta name="description" content="'.e($t->meta_description).'">', $roman);
    }

    public function test_the_sitemap_lists_both_urls_with_alternates(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('xmlns:xhtml="http://www.w3.org/1999/xhtml"', $xml);

        foreach ($this->blogs() as $post) {
            $this->assertStringContainsString('<loc>'.url('/blogs/'.$post->slug).'</loc>', $xml, $post->slug);
            $this->assertStringContainsString('<loc>'.url('/ur/blogs/'.$post->slug).'</loc>', $xml, $post->slug);
            $this->assertStringContainsString('<xhtml:link rel="alternate" hreflang="ur-Latn" href="'.url('/ur/blogs/'.$post->slug).'"/>', $xml);
        }
        $this->assertSame(Post::published()->ofType('blog')->count(), substr_count($xml, '<loc>'.url('/ur/blogs/')), 'one Roman Urdu entry per article');

        // A hidden translation leaves the sitemap, and its English page stops pointing at it.
        Post::where('slug', 'gold-investment-basics')->firstOrFail()->translation('ur')->update(['is_published' => false]);
        $this->assertStringNotContainsString('/ur/blogs/gold-investment-basics', $this->get('/sitemap.xml')->getContent());
    }

    // ------------------------------------------------------------------
    // Only the blog is bilingual
    // ------------------------------------------------------------------

    public function test_only_one_route_lives_under_ur_and_every_other_ur_url_is_not_found(): void
    {
        $urRoutes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with(ltrim($r->uri(), '/'), 'ur'))->map(fn ($r) => $r->uri())->values()->all();
        $this->assertSame(['ur/blogs/{slug}'], $urRoutes);

        foreach (['/ur', '/ur/', '/ur/blogs', '/ur/news/x', '/ur/gold-bars', '/ur/gold-jewellery/rings', '/ur/product/psl-1-tola-silver-bar', '/ur/cart', '/ur/checkout', '/ur/about', '/ur/contact', '/ur/gold-rate', '/ur/rates', '/ur/customer-reviews', '/ur/account'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_other_pages_and_news_have_no_language_switch_or_ur_links(): void
    {
        foreach (['/', '/gold-bars', '/silver-bars', '/gold-jewellery/rings', '/product/ary-gold-bar-1-tola', '/gold-rate', '/rates', '/about', '/contact', '/offers', '/cart', '/blogs', '/news', '/customer-reviews'] as $url) {
            $html = $this->get($url)->getContent();
            $this->assertStringNotContainsString('lang-switch', $html, $url);
            $this->assertStringNotContainsString('/ur/', $html, $url);
            $this->assertStringContainsString('<html lang="en"', $html, $url);
        }

        $news = Post::create(['type' => 'news', 'title' => 'A news item', 'slug' => 'a-news-item', 'body' => 'Some news text.', 'author_name' => 'LAX', 'is_published' => true, 'published_at' => now()->subDay()]);
        $html = $this->get('/news/a-news-item')->assertOk()->getContent();
        $this->assertStringNotContainsString('lang-switch', $html);
        $this->assertStringNotContainsString('hreflang', $html);
        $this->get('/ur/news/a-news-item')->assertNotFound();
        $this->assertNull($news->localizedTo('ur'));
    }

    public function test_the_roman_urdu_page_words_around_the_article_are_roman_urdu(): void
    {
        $html = $this->get('/ur/blogs/gold-purity-explained-24k-22k-21k-18k')->assertOk()->getContent();
        foreach (['Likhne wale', 'Share karein', 'Aaj ka gold rate dekhein', 'Mazeed guides'] as $text) {
            $this->assertStringContainsString($text, $html, $text);
        }
        $this->assertStringNotContainsString('Related articles', $html);

        // related cards on the Roman Urdu page link to Roman Urdu versions
        $this->assertStringContainsString('/ur/blogs/', substr($html, strpos($html, 'Mazeed guides')));
        $this->assertStringContainsString('Guide parhein', $html);
    }

    // ------------------------------------------------------------------
    // Admin
    // ------------------------------------------------------------------

    /** What the Roman Urdu part of the edit form posts for an existing translation. */
    protected function urForm(PostTranslation $t): array
    {
        return ['ur_title' => $t->title, 'ur_body' => $t->body, 'ur_excerpt' => $t->excerpt, 'ur_category' => $t->category, 'ur_meta_title' => $t->meta_title, 'ur_meta_description' => $t->meta_description, 'ur_image_alt' => $t->image_alt, 'ur_is_published' => '1'];
    }

    protected function postForm(Post $post, array $over = []): array
    {
        return array_merge([
            'type' => 'blog', 'title' => $post->title, 'slug' => $post->slug, 'category' => $post->category, 'excerpt' => $post->excerpt, 'body' => $post->body,
            'author_name' => $post->author_name, 'published_at' => $post->published_at->format('Y-m-d\TH:i'), 'is_published' => '1',
            'meta_title' => $post->meta_title, 'meta_description' => $post->meta_description,
        ], $over);
    }

    public function test_the_admin_form_shows_the_roman_urdu_fields_and_the_list_shows_their_status(): void
    {
        $this->actingAs($this->admin());
        $post = Post::where('slug', 'gold-investment-basics')->firstOrFail();

        $this->get('/admin/posts/'.$post->id.'/edit')->assertOk()
            ->assertSee('Roman Urdu version')->assertSee('name="ur_title"', false)->assertSee('name="ur_body"', false)
            ->assertSee('name="ur_meta_title"', false)->assertSee('name="ur_meta_description"', false)->assertSee('name="ur_is_published"', false)
            ->assertSee($post->translation('ur')->title);
        $this->get('/admin/posts?type=blog')->assertOk()->assertSee('Roman Urdu');
    }

    public function test_either_language_can_be_edited_without_touching_the_other(): void
    {
        $this->actingAs($this->admin());
        $post = Post::where('slug', 'gold-investment-basics')->firstOrFail();
        $ur = $post->translation('ur');
        $originalUrdu = [$ur->title, $ur->body, $ur->meta_title];
        $originalEnglish = [$post->title, $post->body, $post->meta_title];

        // English only
        $this->put('/admin/posts/'.$post->id, $this->postForm($post, [
            'title' => 'Gold Investment Basics (updated)', 'meta_title' => 'English SEO title', 'meta_description' => 'English description',
        ] + $this->urForm($ur)))->assertSessionHasNoErrors();
        $this->assertSame('Gold Investment Basics (updated)', $post->fresh()->title);
        $this->assertSame($originalUrdu, [$ur->fresh()->title, $ur->fresh()->body, $ur->fresh()->meta_title]);

        // Roman Urdu only
        $post = $post->fresh();
        $this->put('/admin/posts/'.$post->id, $this->postForm($post, [
            'ur_title' => 'Naya Roman Urdu Title', 'ur_body' => "Naya matan.\n\n## Naya heading", 'ur_excerpt' => 'Nayi tafseel', 'ur_category' => 'Investment',
            'ur_meta_title' => 'Roman Urdu SEO title', 'ur_meta_description' => 'Roman Urdu meta description', 'ur_is_published' => '1',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(['Gold Investment Basics (updated)', $originalEnglish[1], 'English SEO title'], [$post->fresh()->title, $post->fresh()->body, $post->fresh()->meta_title]);
        $ur = $ur->fresh();
        $this->assertSame(['Naya Roman Urdu Title', 'Roman Urdu SEO title', 'Roman Urdu meta description', 'Nayi tafseel'], [$ur->title, $ur->meta_title, $ur->meta_description, $ur->excerpt]);
        $this->assertSame(1, PostTranslation::where('post_id', $post->id)->count(), 'still one linked translation, not a second record');
        $this->assertSame(1, Post::where('slug', 'gold-investment-basics')->count());

        // the public pages follow
        $this->get('/blogs/gold-investment-basics')->assertSee('Gold Investment Basics (updated)')->assertDontSee('Naya Roman Urdu Title');
        $this->get('/ur/blogs/gold-investment-basics')->assertSee('Naya Roman Urdu Title')->assertSee('Naya heading')->assertDontSee('Gold Investment Basics (updated)</h1>', false);
    }

    public function test_each_language_can_be_published_or_hidden_separately(): void
    {
        $this->actingAs($this->admin());
        $post = Post::where('slug', 'gold-investment-basics')->firstOrFail();
        $ur = $post->translation('ur');

        // hide only the Roman Urdu version (the checkbox is not sent), English stays live
        $this->put('/admin/posts/'.$post->id, $this->postForm($post, ['ur_is_published' => '0'] + $this->urForm($ur)))->assertSessionHasNoErrors();
        $this->assertFalse($ur->fresh()->is_published);
        $this->assertTrue($post->fresh()->is_published);
        $this->get('/blogs/gold-investment-basics')->assertOk();
        $this->get('/ur/blogs/gold-investment-basics')->assertRedirect(url('/blogs/gold-investment-basics'));
        $this->assertSame($ur->title, $ur->fresh()->title, 'hiding keeps the translated text');

        // publish it again
        $this->put('/admin/posts/'.$post->id, $this->postForm($post, ['ur_is_published' => '1']))->assertSessionHasNoErrors();
        $this->assertTrue($ur->fresh()->is_published);
        $this->get('/ur/blogs/gold-investment-basics')->assertOk();

        // hide the English article: it goes, and so does its Roman Urdu twin
        $this->put('/admin/posts/'.$post->id, $this->postForm($post, ['is_published' => '0', 'ur_is_published' => '1']))->assertSessionHasNoErrors();
        $this->get('/blogs/gold-investment-basics')->assertNotFound();
        $this->get('/ur/blogs/gold-investment-basics')->assertNotFound();
    }

    public function test_a_new_article_can_be_created_with_a_roman_urdu_version_linked_to_it(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/posts', [
            'type' => 'blog', 'title' => 'What Is a Masha?', 'category' => 'Gold basics', 'excerpt' => 'A short explanation.', 'body' => "A masha is a twelfth of a tola.\n\n## Why it matters\n\nJewellers still use it.",
            'author_name' => 'LAX Jewellers', 'is_published' => '1',
            'ur_title' => 'Masha Kya Hai?', 'ur_excerpt' => 'Mukhtasar wazahat.', 'ur_body' => "Masha tola ka barhwan hissa hota hai.\n\n## Yeh kyun ahem hai\n\nJewellers ab bhi ise istemal karte hain.",
            'ur_meta_title' => 'Masha Kya Hai | LAX Jewellers', 'ur_is_published' => '1',
        ])->assertSessionHasNoErrors();

        $post = Post::where('slug', 'what-is-a-masha')->firstOrFail();
        $this->assertSame(1, $post->translations()->count());
        $this->get('/blogs/what-is-a-masha')->assertOk()->assertSee('What Is a Masha?');
        $this->get('/ur/blogs/what-is-a-masha')->assertOk()->assertSee('Masha Kya Hai?')->assertSee('Yeh kyun ahem hai');

        // an English-only article: no Roman Urdu page and a disabled button
        $this->post('/admin/posts', ['type' => 'blog', 'title' => 'English Only', 'body' => 'Just English.', 'author_name' => 'LAX', 'is_published' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(0, Post::where('slug', 'english-only')->firstOrFail()->translations()->count());
        $this->get('/ur/blogs/english-only')->assertRedirect(url('/blogs/english-only'));
        $this->get('/blogs/english-only')->assertOk()->assertSee('aria-disabled="true"', false);
    }

    public function test_roman_urdu_title_and_text_must_be_given_together_and_news_ignores_them(): void
    {
        $this->actingAs($this->admin());
        $post = Post::where('slug', 'gold-investment-basics')->firstOrFail();

        $this->put('/admin/posts/'.$post->id, $this->postForm($post, ['ur_title' => 'Sirf title', 'ur_body' => '']))->assertSessionHasErrors('ur_body');
        $this->put('/admin/posts/'.$post->id, $this->postForm($post, ['ur_title' => '', 'ur_body' => 'Sirf matan']))->assertSessionHasErrors('ur_title');
        $this->put('/admin/posts/'.$post->id, $this->postForm($post, ['ur_meta_title' => str_repeat('x', 71), 'ur_title' => 'T', 'ur_body' => 'B']))->assertSessionHasErrors('ur_meta_title');

        $this->post('/admin/posts', ['type' => 'news', 'title' => 'News with urdu', 'body' => 'English news.', 'author_name' => 'LAX', 'is_published' => '1', 'ur_title' => 'Khabar', 'ur_body' => 'Khabar ka matan'])->assertSessionHasNoErrors();
        $this->assertSame(0, PostTranslation::whereHas('post', fn ($q) => $q->where('type', 'news'))->count());
    }

    public function test_emptying_the_roman_urdu_box_does_not_delete_the_translation_and_deleting_the_article_removes_its_translations(): void
    {
        $this->actingAs($this->admin());
        $post = Post::where('slug', 'gold-investment-basics')->firstOrFail();
        $id = $post->translation('ur')->id;

        $this->put('/admin/posts/'.$post->id, $this->postForm($post, ['ur_title' => '', 'ur_body' => '', 'ur_is_published' => '1']))->assertSessionHasNoErrors();
        $this->assertNotNull(PostTranslation::find($id), 'cleared boxes leave the saved translation alone');

        $this->delete('/admin/posts/'.$post->id)->assertRedirect();
        $this->assertNull(PostTranslation::find($id));
        $this->assertSame(0, PostTranslation::where('post_id', $post->id)->count());
    }

    public function test_the_starter_translations_are_only_added_where_missing(): void
    {
        $post = Post::where('slug', 'gold-investment-basics')->firstOrFail();
        $post->translation('ur')->update(['title' => 'Mera apna title']);

        // running the data step again must not overwrite an edited translation or add a duplicate
        $migration = require database_path('migrations/2026_12_20_000001_create_post_translations_table.php');
        $migration->up();

        $this->assertSame('Mera apna title', $post->fresh()->translation('ur')->title);
        $this->assertSame(1, PostTranslation::where('post_id', $post->id)->count());
    }
}
