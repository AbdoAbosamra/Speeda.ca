<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RevealContactTest extends TestCase
{
    use RefreshDatabase;

    private function provider(?string $whatsapp, ?string $phone = '6135550123'): ServiceProvider
    {
        return ServiceProvider::factory()->create([
            'user_id' => User::factory()->create(['role' => 'service_provider'])->id,
            'category_id' => Category::factory()->create()->id,
            'location_id' => Location::firstOrCreate(['city' => 'Ottawa'], ['is_active' => true])->id,
            'whatsapp_number' => $whatsapp,
            'phone' => $phone,
        ]);
    }

    #[Test]
    public function test_profile_html_has_no_full_whatsapp_number(): void
    {
        $provider = $this->provider('+16135550123');

        $html = $this->get(route('service-providers.show', $provider))->assertOk()->getContent();

        $this->assertStringNotContainsString('16135550123', $html);
        $this->assertStringNotContainsString('wa.me/', $html);
    }

    #[Test]
    public function test_reveal_contact_returns_whatsapp_url(): void
    {
        $provider = $this->provider('+16135550123');

        $this->postJson(route('service-providers.reveal-contact', $provider))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('whatsapp_url', $provider->whatsappContactUrl())
            ->assertJsonPath('whatsapp_display', $provider->whatsappDisplay());
    }

    #[Test]
    public function test_reveal_contact_daily_limit(): void
    {
        $provider = $this->provider('+16135550123');

        // 30 allowed per IP per day; step past throttle:5,1 every 5 calls.
        for ($i = 1; $i <= 30; $i++) {
            $this->postJson(route('service-providers.reveal-contact', $provider))->assertOk();
            if ($i % 5 === 0) {
                $this->travel(61)->seconds();
            }
        }

        $this->postJson(route('service-providers.reveal-contact', $provider))
            ->assertStatus(429)
            ->assertJsonPath('message', __('service_provider.contact_limit_reached'));
    }

    #[Test]
    public function test_reveal_contact_without_whatsapp_returns_null_url(): void
    {
        $provider = $this->provider(null, null);

        $this->postJson(route('service-providers.reveal-contact', $provider))
            ->assertOk()
            ->assertJsonPath('whatsapp_url', null);

        $this->get(route('service-providers.show', $provider))
            ->assertOk()
            ->assertDontSee('Contact via WhatsApp');
    }

    #[Test]
    public function test_reveal_contact_404s_for_inactive_provider_or_owner(): void
    {
        $inactive = $this->provider('+16135550123');
        $inactive->update(['is_active' => false]);
        $this->postJson(route('service-providers.reveal-contact', $inactive))
            ->assertNotFound()->assertJsonMissingPath('whatsapp_url');

        $ownerOff = $this->provider('+16135550124', '6135550999');
        $ownerOff->user->update(['is_active' => false]);
        $this->postJson(route('service-providers.reveal-contact', $ownerOff))
            ->assertNotFound()->assertJsonMissingPath('whatsapp_url');
    }

    #[Test]
    public function test_revealed_session_still_gets_masked_html(): void
    {
        $provider = $this->provider('+16135550123');

        $this->postJson(route('service-providers.reveal-contact', $provider))->assertOk();
        $html = $this->get(route('service-providers.show', $provider))->assertOk()->getContent();

        $this->assertStringNotContainsString('16135550123', $html);
        $this->assertStringNotContainsString('(613) 555-0123', $html);
        $this->assertStringNotContainsString('wa.me/', $html);
    }

    #[Test]
    public function test_expired_token_retry_with_csrf_token_route_is_accepted(): void
    {
        // The test kernel skips CSRF checks; turn them on to exercise the
        // page's 419 path: stale token rejected, /csrf-token one accepted.
        $this->app->instance(ValidateCsrfToken::class, new class($this->app, $this->app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
        $provider = $this->provider('+16135550123');
        $url = route('service-providers.reveal-contact', $provider);

        $this->startSession();
        $this->postJson($url, [], ['X-CSRF-TOKEN' => 'expired'])->assertStatus(419);

        $token = $this->getJson('/csrf-token')->assertOk()->json('token');
        $this->assertNotEmpty($token);

        $this->postJson($url, [], ['X-CSRF-TOKEN' => $token])
            ->assertOk()
            ->assertJsonPath('whatsapp_url', $provider->whatsappContactUrl());
    }

    #[Test]
    public function test_profile_has_translated_refresh_message(): void
    {
        $html = $this->get(route('service-providers.show', $this->provider('+16135550123')))->assertOk()->getContent();

        $this->assertStringContainsString("fetch('/csrf-token'", $html);
        $this->assertStringContainsString(Js::from(__('service_provider.contact_refresh_page'))->toHtml(), $html);
    }
}
