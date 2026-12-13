<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OurStoryPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    public function test_the_approved_story_copy_appears_word_for_word_and_in_order(): void
    {
        $html = $this->get('/about')->assertOk()->getContent();
        $text = html_entity_decode(strip_tags(preg_replace('/<(script|style)\b.*?<\/\1>/s', '', $html)), ENT_QUOTES);
        $text = preg_replace('/\s+/', ' ', $text);

        $approved = [
            'Our Story',
            'A New Way to Experience Gold and Silver',
            'At LAX Jewellers, our story began with a simple belief: buying jewellery should be about the beauty of the piece and the value of the gold, not unnecessary extra charges.',
            'We started LAX with a vision to bring honesty, transparency, and trust back to jewellery shopping. We believe customers deserve to know exactly what they are paying for, without confusing pricing or unexpected costs.',
            'That is why we are committed to offering gold jewellery without polish and making charges, helping customers enjoy the beauty of gold with greater value and confidence.',
            'More Than Just Jewellery',
            'For us, jewellery is more than gold and silver. It represents love, memories, celebrations, achievements, and traditions that connect generations.',
            'Whether you are choosing a special gift, celebrating an important moment, or investing in precious metals, we want every experience with LAX Jewellers to feel simple, personal, and trustworthy.',
            'Our collection brings together carefully selected gold jewellery, 925 sterling silver jewellery, diamonds, gold bars, and silver bars.',
            'Our Vision for Pakistan',
            'We have a bigger vision than opening a jewellery store. We want to build a Pakistani jewellery brand that people can trust for quality, transparent pricing, and a better shopping experience.',
            "Our ambition is to become one of Pakistan's most recognised jewellery brands by putting our customers first and building lasting relationships through honesty and value.",
            'Based in F-7 Markaz, Islamabad, LAX Jewellers welcomes everyone who believes that true luxury should come with trust.',
            'The Beauty of Gold. The Grace of Silver.',
            'Every piece has a story. We are here to help you make yours special.',
            'Welcome to LAX Jewellers.',
        ];

        $cursor = 0;
        foreach ($approved as $i => $piece) {
            $pos = strpos($text, $piece, $cursor);
            $this->assertNotFalse($pos, "Missing or out of order (#$i): $piece");
            $cursor = $pos + strlen($piece);
        }
    }

    public function test_page_structure_links_and_old_demo_content_removed(): void
    {
        $html = $this->get('/about')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        foreach (['More Than Just Jewellery', 'Our Vision for Pakistan', 'The Beauty of Gold. The Grace of Silver.'] as $h2) {
            $this->assertMatchesRegularExpression('/<h2[^>]*>'.preg_quote($h2, '/').'<\/h2>/', $html, $h2);
        }
        $this->assertStringContainsString('css/story.css', $html);
        // Highlights the mission and the vision visually.
        $this->assertStringContainsString('Without polish charges', $html);
        $this->assertStringContainsString('st-vision-mark', $html);

        // Links: the five collections and the final call to action all lead somewhere that exists.
        preg_match_all('/class="st-tile[^"]*"|<a href="([^"]+)" class="st-tile/', $html, $m);
        preg_match_all('/<a href="([^"]+)" class="st-tile/', $html, $tiles);
        $this->assertCount(6, $tiles[1]); // gold, gold-plated, silver, diamonds, gold bars, silver bars
        foreach ($tiles[1] as $url) {
            $this->get(html_entity_decode($url))->assertOk();
        }
        $this->assertStringContainsString('href="'.route('home').'#collections" class="btn btn-gold">Explore Our Jewellery Collections', $html);
        $this->get('/gold-jewellery')->assertOk();
        $this->get('/silver-jewellery')->assertOk();

        // The old demo story and its unsupported claims are gone.
        foreach (['Since 1999', 'eleven pairs of hands', 'Eleven pairs of hands', 'Signed and numbered certificate', 'Lifetime warranty'] as $old) {
            $this->assertStringNotContainsString($old, $html);
        }
        // The shared navbar and footer are unchanged.
        $this->assertStringContainsString('class="nav-wrap"', $html);
        $this->assertStringContainsString('<footer>', $html);
    }

    public function test_footer_year_is_2027_from_the_start_and_then_follows_the_calendar(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 14));
        $this->get('/')->assertOk()->assertSee('© 2027 Lax Jewellers. All rights reserved.', false)->assertDontSee('© 2026', false);

        $this->travelTo(now()->setDate(2027, 6, 1));
        $this->get('/')->assertOk()->assertSee('© 2027 Lax Jewellers. All rights reserved.', false);

        $this->travelTo(now()->setDate(2028, 1, 1));
        $this->get('/')->assertOk()->assertSee('© 2028 Lax Jewellers. All rights reserved.', false);
        $this->travelBack();
    }}
