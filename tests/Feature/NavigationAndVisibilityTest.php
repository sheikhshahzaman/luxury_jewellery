<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationAndVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    public function test_hidden_categories_are_left_out_and_counts_include_sub_categories(): void
    {
        $gold = Category::where('slug', 'gold-jewellery')->firstOrFail();
        $chains = $gold->children()->where('slug', 'chains')->firstOrFail();
        $gold->children()->where('slug', 'bangles')->update(['is_active' => false]);
        Product::create(['category_id' => $chains->id, 'name' => 'Rope Chain', 'slug' => 'rope-chain', 'price' => 100, 'stock' => 3, 'is_active' => true]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.url('/gold-jewellery/chains').'"', $html);
        $this->assertStringNotContainsString('/gold-jewellery/bangles', $html);

        // Home shows the four groups; empty ones say so.
        $this->get('/')->assertSee('1 piece')->assertSee('Coming soon');
        $this->get('/gold-jewellery/chains')->assertOk()->assertSee('Rope Chain');
        $this->get('/gold-jewellery/bangles')->assertNotFound();
    }

    public function test_old_shop_and_category_query_urls_are_gone(): void
    {
        $this->get('/shop')->assertNotFound();
        $this->get('/shop?category=rings')->assertNotFound();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('?category=', $html);
        $this->assertStringNotContainsString(url('/shop'), $html);

        foreach (['/gold-jewellery/rings', '/silver-bars/1-gram', '/search?q=ring'] as $page) {
            $page = $this->get($page)->assertOk()->getContent();
            $this->assertStringNotContainsString('?category=', $page);
            $this->assertStringNotContainsString(url('/shop'), $page);
        }
    }

    public function test_mangalsutra_is_gone(): void
    {
        $this->assertDatabaseMissing('categories', ['slug' => 'mangalsutra']);
        $this->get('/gold-jewellery/mangalsutra')->assertNotFound();
        $this->get('/silver-jewellery/mangalsutra')->assertNotFound();
        $this->get('/')->assertDontSee('angalsutra');
    }

    public function test_shop_sidebar_is_the_new_collapsible_category_list(): void
    {
        $html = $this->get('/gold-bars/1-tola')->assertOk()->getContent();

        // Four collapsible groups, only the current one open; old flat categories gone.
        $this->assertSame(5, substr_count($html, 'class="cat-group" name="cat-group"')); // desktop sidebar
        $this->assertSame(5, substr_count($html, 'class="cat-group" name="m-cat-group"')); // phone Categories drawer
        $this->assertSame(1, preg_match_all('/<details class="cat-group" name="cat-group"\s+open\s*>/', $html));
        foreach (['Gold piece', 'All jewelry', 'Chain<'] as $old) {
            $this->assertStringNotContainsString($old, $html);
        }
        $this->assertStringContainsString('href="'.url('/gold-bars/2-5-grams').'"', $html);
    }

    public function test_legacy_categories_are_moved_into_the_new_structure(): void
    {
        $legacy = Category::create(['name' => 'Gold piece', 'slug' => 'gold-piece']);
        $chain = Category::create(['name' => 'Chain', 'slug' => 'chain']);
        $a = Product::create(['category_id' => $legacy->id, 'name' => 'Piece A', 'slug' => 'piece-a', 'price' => 10, 'stock' => 1, 'is_active' => true]);
        $b = Product::create(['category_id' => $chain->id, 'name' => 'Chain B', 'slug' => 'chain-b', 'price' => 10, 'stock' => 1, 'is_active' => true]);
        $goldChains = Category::where('slug', 'chains')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->firstOrFail();
        $mangal = Category::create(['parent_id' => $goldChains->parent_id, 'name' => 'Mangalsutra', 'slug' => 'mangalsutra']);
        $c = Product::create(['category_id' => $mangal->id, 'name' => 'Piece C', 'slug' => 'piece-c', 'price' => 10, 'stock' => 1, 'is_active' => true]);

        (include database_path('migrations/2026_12_03_000001_remove_legacy_categories_and_mangalsutra.php'))->up();

        $this->assertDatabaseMissing('categories', ['slug' => 'gold-piece']);
        $this->assertDatabaseMissing('categories', ['slug' => 'chain']);
        $this->assertDatabaseMissing('categories', ['slug' => 'mangalsutra']);
        $this->assertSame($goldChains->id, $b->fresh()->category_id);
        $this->assertSame($goldChains->parent_id, $a->fresh()->category_id);
        $this->assertSame($goldChains->parent_id, $c->fresh()->category_id);

        $this->get('/gold-jewellery')->assertSee('Piece A')->assertSee('Chain B')->assertSee('Piece C');
    }

    public function test_admin_adds_sub_categories_only_inside_a_menu_group(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);
        $silver = Category::where('slug', 'silver-jewellery')->firstOrFail();

        $this->actingAs($admin)->post('/admin/categories', ['name' => 'Toe Rings'])->assertSessionHasErrors('parent_id');
        $this->post('/admin/categories', ['name' => 'Toe Rings', 'parent_id' => $silver->id, 'is_active' => 1])->assertRedirect();

        $this->get('/silver-jewellery/toe-rings')->assertOk();
        $this->get('/gold-jewellery/toe-rings')->assertNotFound();
        $this->delete('/admin/categories/'.$silver->id)->assertSessionHas('error');
    }

    public function test_header_menu_has_the_four_groups_with_nested_links(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['Gold Jewellery', 'Silver Jewellery', 'Gold Bars', 'Silver Bars'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->assertStringNotContainsString('id="categoryMenu"', $html);

        foreach ([
            '/gold-jewellery', '/gold-jewellery/rings', '/gold-jewellery/sets',
            '/silver-jewellery/necklaces', '/gold-bars/2-5-grams', '/gold-bars/1-kg',
            '/silver-bars/1-tola', '/silver-bars/10-tola',
        ] as $path) {
            $this->assertStringContainsString('href="'.url($path).'"', $html, $path);
            $this->get($path)->assertOk();
        }

        $this->get('/rates')->assertOk();
    }

    public function test_category_pages_only_show_their_own_products(): void
    {
        $goldRings = Category::where('slug', 'rings')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->first();
        $silverRings = Category::where('slug', 'rings')->whereHas('parent', fn ($q) => $q->where('slug', 'silver-jewellery'))->first();
        Product::create(['category_id' => $goldRings->id, 'name' => 'Gold Band', 'slug' => 'gold-band', 'price' => 100, 'stock' => 3, 'is_active' => true]);
        Product::create(['category_id' => $silverRings->id, 'name' => 'Silver Band', 'slug' => 'silver-band', 'price' => 50, 'stock' => 3, 'is_active' => true]);

        $this->get('/gold-jewellery/rings')->assertOk()->assertSee('Gold Band')->assertDontSee('Silver Band');
        $this->get('/silver-jewellery/rings')->assertOk()->assertSee('Silver Band')->assertDontSee('Gold Band');
        $this->get('/gold-jewellery')->assertOk()->assertSee('Gold Band')->assertDontSee('Silver Band');
    }

    public function test_unknown_category_urls_are_404(): void
    {
        $this->get('/gold-jewellery/nope')->assertNotFound();
        $this->get('/gold-bars/rings')->assertNotFound();
        $this->get('/random-page/rings')->assertNotFound();
    }

    public function test_store_is_noindex_nofollow_by_default_and_can_be_opened_up(): void
    {
        $this->get('/')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        Setting::set('hide_from_search', '0');

        $response = $this->get('/');
        $this->assertFalse($response->headers->has('X-Robots-Tag'));
        $response->assertDontSee('noindex', false);
    }

    public function test_admin_is_always_noindex(): void
    {
        Setting::set('hide_from_search', '0');
        $admin = User::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);

        $this->actingAs($admin)->get('/admin')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_admin_toggles_search_visibility(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);

        $this->actingAs($admin)->get('/admin/settings')->assertSee('Hide the store from Google');
        $this->post('/admin/settings', ['hide_from_search' => '0'])->assertSessionHas('success');

        Setting::flushCache();
        $this->assertSame('0', setting('hide_from_search'));
    }
}
