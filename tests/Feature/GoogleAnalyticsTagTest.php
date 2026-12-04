<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Where the GA4 tag appears, and that it starts privacy-first.
 */
class GoogleAnalyticsTagTest extends TestCase
{
    use RefreshDatabase;

    private const ID = 'G-TEST123456';

    private function enable(): void
    {
        config(['services.google_analytics.measurement_id' => self::ID]);
    }

    public function test_tag_is_absent_when_no_measurement_id_is_configured(): void
    {
        config(['services.google_analytics.measurement_id' => null]);

        $this->get('/')->assertOk()->assertDontSee('googletagmanager.com/gtag/js', false);
    }

    public function test_home_page_loads_the_tag_exactly_once_with_consent_denied_by_default(): void
    {
        $this->enable();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'googletagmanager.com/gtag/js?id=' . self::ID));
        $this->assertSame(1, substr_count($html, "gtag('config'"));
        $this->assertStringContainsString("ad_storage: 'denied'", $html);
        $this->assertStringContainsString("ad_user_data: 'denied'", $html);
        $this->assertStringContainsString('allow_google_signals: false', $html);
        $this->assertStringNotContainsString('user_id', $html);
        $this->assertStringNotContainsString('GTM-', $html);
    }

    public function test_static_public_pages_carry_the_tag(): void
    {
        $this->enable();

        foreach (['/about-us', '/help-center', '/privacy-policy', '/terms-of-service', '/login'] as $url) {
            $response = $this->get($url);
            if ($response->isOk()) {
                $response->assertSee('googletagmanager.com/gtag/js', false);
            }
        }
    }

    public function test_password_reset_page_never_loads_the_tag(): void
    {
        $this->enable();

        $this->get('/reset-password/secret-token?email=someone@example.com')
            ->assertOk()
            ->assertDontSee('googletagmanager.com/gtag/js', false);
    }

    public function test_admins_are_not_tracked(): void
    {
        $this->enable();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/')
            ->assertDontSee('googletagmanager.com/gtag/js', false);
    }

    public function test_signed_in_clients_are_tracked_without_their_identity(): void
    {
        $this->enable();
        $user = User::factory()->client()->create(['email' => 'client-ga@example.com']);

        $html = $this->actingAs($user)->get('/')->getContent();

        $this->assertStringContainsString('googletagmanager.com/gtag/js', $html);
        $script = substr($html, strpos($html, 'var MEASUREMENT_ID'));
        $script = substr($script, 0, strpos($script, '</script>'));
        $this->assertStringNotContainsString('client-ga@example.com', $script);
        $this->assertStringNotContainsString('user_id', $script);
    }
}
