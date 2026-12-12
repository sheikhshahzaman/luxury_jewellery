<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The footer shows every social account saved in Admin → Settings, as icon links, on every page. */
class FooterSocialLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function footer(string $path = '/'): string
    {
        preg_match('#<li class="footer-social">(.*?)</li>#s', $this->get($path)->assertOk()->getContent(), $m);

        return $m[1] ?? '';
    }

    public function test_every_saved_account_is_linked_in_the_footer_in_order(): void
    {
        Setting::set('instagram_url', 'https://www.instagram.com/laxjeweller/');
        Setting::set('facebook_url', 'https://www.facebook.com/laxjeweller/');
        Setting::set('tiktok_url', 'https://www.tiktok.com/@lax.jewellers');
        Setting::set('youtube_url', 'https://www.youtube.com/@LaxJeweller');
        Setting::set('linkedin_url', 'https://www.linkedin.com/company/lax-jewellers');
        Setting::set('whatsapp_number', '+923261167111');
        Setting::flushCache();

        foreach (['/', '/gold-bars', '/blogs', '/cart'] as $page) {
            $html = $this->footer($page);
            preg_match_all('#<a href="([^"]+)"[^>]*aria-label="([^"]+)"#', $html, $m);
            $this->assertSame(['Instagram', 'Facebook', 'TikTok', 'YouTube', 'LinkedIn', 'WhatsApp'], $m[2], $page);
            $this->assertSame([
                'https://www.instagram.com/laxjeweller/', 'https://www.facebook.com/laxjeweller/', 'https://www.tiktok.com/@lax.jewellers',
                'https://www.youtube.com/@LaxJeweller', 'https://www.linkedin.com/company/lax-jewellers', 'https://wa.me/923261167111',
            ], $m[1], $page);
            $this->assertSame(6, substr_count($html, '<svg'), 'one icon each');
            $this->assertSame(6, substr_count($html, 'target="_blank" rel="noopener me"'));
        }
    }

    public function test_only_accounts_that_have_a_link_are_shown_and_none_means_no_row(): void
    {
        foreach (['instagram_url', 'facebook_url', 'tiktok_url', 'youtube_url', 'linkedin_url', 'whatsapp_number'] as $key) {
            Setting::set($key, '');
        }
        Setting::set('youtube_url', 'https://www.youtube.com/@LaxJeweller');
        Setting::set('linkedin_url', '   ');   // blank spaces do not make a link
        Setting::flushCache();

        $html = $this->footer();
        preg_match_all('#aria-label="([^"]+)"#', $html, $m);
        $this->assertSame(['YouTube'], $m[1]);

        Setting::set('youtube_url', '');
        Setting::flushCache();
        $this->get('/')->assertOk()->assertDontSee('footer-social', false);
    }
}