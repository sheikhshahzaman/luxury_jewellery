<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomerReview;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Product pages carry no ratings or reviews; the Customer Reviews page shows only hand-added, published reviews; every bar is shown once. */
class ReviewsAndSingleCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    protected function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'password', 'role' => 'admin']);
    }

    protected function review(array $attributes = []): CustomerReview
    {
        return CustomerReview::create($attributes + ['name' => 'Ayesha K.', 'rating' => 5, 'body' => 'Lovely service and beautiful pieces.', 'reviewed_on' => '2026-11-02', 'source' => 'Google', 'is_published' => true, 'sort_order' => 0]);
    }

    // ------------------------------------------------------------------
    // 1. Product pages: no ratings or reviews anywhere
    // ------------------------------------------------------------------

    public function test_no_product_page_or_listing_shows_ratings_or_reviews(): void
    {
        $slugs = ['ary-gold-bar-1-tola', 'ary-gold-bar-10-tola', 'gold-bar-1-kg', 'psl-10-tola-silver-bar', 'rgl-1-kg-silver-bar', 'kbe-1-tola-silver-bar'];
        $jewellery = Product::create(['category_id' => Category::where('slug', 'rings')->whereHas('parent', fn ($q) => $q->where('slug', 'gold-jewellery'))->value('id'), 'name' => 'Test Ring', 'slug' => 'test-ring', 'price' => 1000, 'stock' => 3, 'is_active' => true, 'metal' => 'Gold', 'purity' => '22K', 'weight' => 5, 'weight_unit' => 'gram']);
        $silver = Product::create(['category_id' => Category::where('slug', 'rings')->whereHas('parent', fn ($q) => $q->where('slug', 'silver-jewellery'))->value('id'), 'name' => 'Test Silver Ring', 'slug' => 'test-silver-ring', 'price' => 900, 'stock' => 3, 'is_active' => true, 'metal' => 'Silver', 'purity' => '925', 'weight' => 5, 'weight_unit' => 'gram']);

        foreach (array_merge($slugs, [$jewellery->slug, $silver->slug]) as $slug) {
            $html = $this->get('/product/'.$slug)->assertOk()->getContent();
            foreach (['class="stars"', 'Write a review', 'Submit review', 'review-form', 'review-card', 'review-list', 'id="reviews"', 'Reviews (', 'No reviews yet', 'rating-input', 'aggregateRating', 'VERIFIED BUYER'] as $needle) {
                $this->assertStringNotContainsString($needle, $html, "$slug still shows: $needle");
            }
        }

        foreach (['/gold-bars', '/silver-bars', '/gold-jewellery/rings', '/silver-jewellery/rings'] as $listing) {
            $html = $this->get($listing)->assertOk()->getContent();
            $this->assertStringNotContainsString('class="stars"', $html, $listing);
            $this->assertStringNotContainsString('Top rated', $html, $listing);
        }

        // The submit route is gone.
        $this->post('/product/test-ring/review', ['rating' => 5, 'comment' => 'x'])->assertStatus(404);
    }

    // ------------------------------------------------------------------
    // 2. Customer Reviews page
    // ------------------------------------------------------------------

    public function test_the_page_is_empty_until_a_review_is_added_and_published_and_fabricates_nothing(): void
    {
        $this->assertSame(0, CustomerReview::count());
        $this->get('/customer-reviews')->assertOk()->assertSee('Customer reviews')->assertSee('Reviews are on their way')->assertDontSee('cr-card', false)->assertDontSee('average');

        $this->review(['name' => 'Hidden Person', 'body' => 'Not published yet.', 'is_published' => false]);
        $this->get('/customer-reviews')->assertOk()->assertDontSee('Hidden Person')->assertSee('Reviews are on their way');
    }

    public function test_only_published_reviews_show_with_name_stars_text_date_source_and_order(): void
    {
        $this->review(['name' => 'Second Shown', 'rating' => 4, 'body' => 'Good value for the price.', 'reviewed_on' => '2026-10-10', 'sort_order' => 2]);
        $this->review(['name' => 'First Shown', 'rating' => 5, 'body' => 'Excellent gold bar service.', 'reviewed_on' => '2026-11-20', 'sort_order' => 1]);
        $this->review(['name' => 'Never Shown', 'body' => 'Unpublished text', 'is_published' => false, 'sort_order' => 0]);

        $html = $this->get('/customer-reviews')->assertOk()
            ->assertSee('First Shown')->assertSee('Excellent gold bar service.')->assertSee('November 20, 2026')
            ->assertSee('Second Shown')->assertSee('Rated 4 out of 5', false)->assertSee('Rated 5 out of 5', false)
            ->assertSee('Posted on Google')->assertSee('2 reviews')->assertSee('4.5')
            ->assertDontSee('Never Shown')->assertDontSee('Unpublished text')->getContent();

        $this->assertLessThan(strpos($html, 'Second Shown'), strpos($html, 'First Shown'), 'lowest display order first');
        $this->assertSame(2, substr_count($html, 'class="cr-card'));
    }

    public function test_page_has_a_footer_link_a_sitemap_entry_and_an_optional_google_button(): void
    {
        $this->get('/')->assertOk()->assertSee(route('page.reviews'), false)->assertSee('Customer reviews');
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('page.reviews'), false);

        $this->get('/customer-reviews')->assertDontSee('Write a review on Google');
        Setting::set('google_review_url', 'https://g.page/r/example/review');
        $this->get('/customer-reviews')->assertSee('Write a review on Google')->assertSee('https://g.page/r/example/review', false);
    }

    // ------------------------------------------------------------------
    // 3. Admin management
    // ------------------------------------------------------------------

    public function test_only_an_admin_can_manage_reviews(): void
    {
        $this->get('/admin/customer-reviews')->assertRedirect();
        $customer = User::create(['name' => 'C', 'email' => 'c@test.com', 'password' => 'password', 'role' => 'customer']);
        $this->actingAs($customer)->get('/admin/customer-reviews')->assertStatus(403);
        $this->post('/admin/customer-reviews', ['name' => 'X', 'rating' => 5, 'body' => 'x'])->assertStatus(403);
        $this->assertSame(0, CustomerReview::count());
    }

    public function test_admin_can_add_edit_publish_order_and_delete_reviews_with_a_photo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->get('/admin/customer-reviews')->assertOk()->assertSee('No reviews yet')->assertSee('Customer reviews');
        $this->get('/admin/customer-reviews/create')->assertOk()->assertSee('Star rating')->assertSee('Review date');

        $this->post('/admin/customer-reviews', [
            'name' => 'Sana R.', 'rating' => 4, 'body' => 'Great experience at the F-7 shop.', 'reviewed_on' => '2026-09-14', 'source' => '', 'sort_order' => 3,
            'is_published' => '1', 'photo_file' => UploadedFile::fake()->image('sana.jpg', 300, 300),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.customer-reviews.index'));

        $review = CustomerReview::firstOrFail();
        $this->assertSame('Sana R.', $review->name);
        $this->assertSame(4, $review->rating);
        $this->assertSame('Google', $review->source);            // blank source falls back to Google
        $this->assertSame('2026-09-14', $review->reviewed_on->format('Y-m-d'));
        $this->assertTrue($review->is_published);
        $this->assertSame(3, $review->sort_order);
        Storage::disk('public')->assertExists($review->photo);
        $this->get('/customer-reviews')->assertSee('Sana R.')->assertSee($review->photo_url, false);

        // Edit: change text and rating, keep photo, hide it.
        $this->put('/admin/customer-reviews/'.$review->id, ['name' => 'Sana R.', 'rating' => 5, 'body' => 'Updated text.', 'reviewed_on' => '2026-09-14', 'source' => 'Google', 'sort_order' => 1])->assertSessionHasNoErrors();
        $review->refresh();
        $this->assertSame(5, $review->rating);
        $this->assertSame('Updated text.', $review->body);
        $this->assertFalse($review->is_published);                // checkbox not sent = unpublished
        Storage::disk('public')->assertExists($review->photo);
        $this->get('/customer-reviews')->assertDontSee('Updated text.');

        // Publish / unpublish from the list.
        $this->post('/admin/customer-reviews/'.$review->id.'/toggle')->assertRedirect();
        $this->assertTrue($review->fresh()->is_published);
        $this->get('/customer-reviews')->assertSee('Updated text.');
        $this->post('/admin/customer-reviews/'.$review->id.'/toggle');
        $this->assertFalse($review->fresh()->is_published);

        // Remove the photo, then delete the review.
        $old = $review->photo;
        $this->put('/admin/customer-reviews/'.$review->id, ['name' => 'Sana R.', 'rating' => 5, 'body' => 'Updated text.', 'remove_photo' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($review->fresh()->photo);
        Storage::disk('public')->assertMissing($old);

        $this->get('/admin/customer-reviews')->assertOk()->assertSee('Sana R.')->assertSee('Publish');
        $this->delete('/admin/customer-reviews/'.$review->id)->assertRedirect();
        $this->assertSame(0, CustomerReview::count());
    }

    public function test_review_form_is_validated(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/customer-reviews', ['name' => '', 'rating' => 9, 'body' => ''])->assertSessionHasErrors(['name', 'rating', 'body']);
        $this->post('/admin/customer-reviews', ['name' => 'A', 'rating' => 0, 'body' => 'x'])->assertSessionHasErrors('rating');
        $this->post('/admin/customer-reviews', ['name' => 'A', 'rating' => 5, 'body' => 'x', 'reviewed_on' => now()->addYear()->format('Y-m-d')])->assertSessionHasErrors('reviewed_on');
        $this->post('/admin/customer-reviews', ['name' => 'A', 'rating' => 5, 'body' => 'x', 'photo_file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSessionHasErrors('photo_file');
        $this->assertSame(0, CustomerReview::count());
    }

    public function test_admin_review_text_is_escaped_on_the_public_page(): void
    {
        $this->review(['name' => '<b>Bold</b> Name', 'body' => '<script>alert(1)</script> nice']);
        $html = $this->get('/customer-reviews')->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    // ------------------------------------------------------------------
    // 4. Each bar is shown once
    // ------------------------------------------------------------------

    public function test_every_bar_is_listed_once_in_the_database_and_on_its_listing(): void
    {
        $bars = Product::where('is_active', true)->where(fn ($q) => $q->where('slug', 'like', 'ary-gold-bar-%')->orWhere('slug', 'gold-bar-1-kg')->orWhereNotNull('brand'))->get();
        $this->assertSame(25, $bars->count());                         // 12 gold bars + 13 branded silver bars
        $this->assertSame($bars->count(), $bars->pluck('slug')->unique()->count());
        $this->assertSame($bars->count(), $bars->pluck('name')->unique()->count());
        $this->assertSame(0, Product::select('slug')->groupBy('slug')->havingRaw('count(*) > 1')->get()->count());

        foreach (['/gold-bars' => 12, '/silver-bars' => 13] as $listing => $count) {
            $html = $this->get($listing)->assertOk()->getContent();
            preg_match_all('#href="[^"]*/product/((?:ary-gold-bar|gold-bar|psl|rgl|kbe)-[0-9a-z-]+)"#', $html, $m);
            $this->assertCount($count, array_unique($m[1]), $listing);
            $counts = array_count_values($m[1]);
            foreach ($counts as $slug => $n) {
                $this->assertLessThanOrEqual(2, $n, "$slug is linked $n times on $listing (image + title only)");
            }
        }
    }

    public function test_each_bar_page_shows_one_product_with_a_single_card_picture(): void
    {
        Product::query()->update(['stock' => 5]); // so the add-to-cart form is on the page
        foreach (Product::where('is_active', true)->where(fn ($q) => $q->where('slug', 'like', 'ary-gold-bar-%')->orWhere('slug', 'gold-bar-1-kg')->orWhereNotNull('brand'))->get() as $bar) {
            $html = $this->get('/product/'.$bar->slug)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'action="'.route('cart.add', $bar).'"'), "{$bar->slug}: one add-to-cart form");
            $this->assertSame(1, preg_match_all('#<h1[ >]#', $html), "{$bar->slug}: one title");
            $this->assertSame(1, substr_count($html, 'class="pd-main"'), "{$bar->slug}: one main picture area");
            $this->assertStringNotContainsString('pd-grid', substr($html, strpos($html, 'pd-grid') + 7), "{$bar->slug}: product block rendered once");

            // The main picture is a single card / bar. No combined front+back picture is used any more.
            $this->assertStringNotContainsString('ARY-10-Tola-Gold-Bar.png', $html);
            $this->assertStringNotContainsString('Generic-1-KG-Gold-Bar.png', $html);
            if (str_starts_with($bar->slug, 'ary-gold-bar-') && ! in_array($bar->slug, ['ary-gold-bar-10-tola'], true)) {
                $this->assertStringEndsWith('.webp', $bar->image, $bar->slug);
                $this->assertCount(1, $bar->images, "{$bar->slug}: the back of the card is the only extra picture");
                $this->assertStringContainsString('-Back.webp', $bar->images->first()->path);
            }
        }
    }
}
