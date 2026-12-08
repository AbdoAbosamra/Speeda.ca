<?php

namespace Tests\Feature;

use App\Domain\SEO\Services\SitemapService;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Services\VisitorTrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Spec 2.4: profiles live at /pro/{name}; the slug is fixed once created and
 * the old numeric /service-providers/{id} links 301 to it.
 */
class ProviderSlugTest extends TestCase
{
    use RefreshDatabase;

    private function provider(string $name, array $attributes = []): ServiceProvider
    {
        return ServiceProvider::factory()->create($attributes + ['company_name' => $name, 'is_active' => true]);
    }

    public function test_slug_built_from_company_name(): void
    {
        $this->assertSame('omran-car-dealers', $this->provider('Omran Car Dealers')->slug);
    }

    public function test_duplicate_names_get_suffix(): void
    {
        $this->provider('Omran Car Dealers');

        $this->assertSame('omran-car-dealers-2', $this->provider('Omran Car Dealers')->slug);
        $this->assertSame('omran-car-dealers-3', $this->provider('Omran Car Dealers')->slug);
    }

    public function test_arabic_only_name_falls_back_to_id(): void
    {
        $provider = $this->provider('عمران', ['user_id' => User::factory()->create(['name' => 'محمد'])->id]);

        $this->assertSame("provider-{$provider->id}", $provider->slug);
        $this->assertSame("provider-{$provider->id}", $provider->fresh()->slug);
    }

    public function test_mixed_and_accented_names(): void
    {
        $this->assertSame('omran', $this->provider('Omran عمران')->slug);
        $this->assertSame('cafe-elite', $this->provider('Café Élite')->slug);
    }

    public function test_id_fallback_does_not_collide_with_a_name_slug(): void
    {
        $nextId = $this->provider('Seed Co')->id + 2;
        $this->provider("Provider {$nextId}");
        $arabic = $this->provider('عمران');
        $this->assertSame($nextId, $arabic->id);

        $this->assertSame("provider-{$nextId}-2", $arabic->slug);

        // The backfill takes rows in id order, so it meets the same collision.
        $migration = require database_path('migrations/2026_12_07_000003_add_slug_to_service_providers.php');
        $migration->down();
        $migration->up();

        $this->assertSame("provider-{$nextId}-2", $arabic->fresh()->slug);
    }

    public function test_slug_is_not_mass_assignable(): void
    {
        $this->assertNull((new ServiceProvider)->fill(['slug' => 'bad-slug'])->slug);
    }

    public function test_blank_company_name_uses_user_name(): void
    {
        $provider = $this->provider('', ['user_id' => User::factory()->create(['name' => 'Sara Haddad'])->id]);

        $this->assertSame('sara-haddad', $provider->slug);
    }

    public function test_slug_does_not_change_when_name_changes(): void
    {
        $provider = $this->provider('Omran Car Dealers');

        $provider->update(['company_name' => 'Totally New Name']);

        $this->assertSame('omran-car-dealers', $provider->fresh()->slug);
    }

    public function test_pro_link_shows_profile(): void
    {
        $provider = $this->provider('Omran Car Dealers');

        $this->assertSame(url('/pro/omran-car-dealers'), route('service-providers.show', $provider));
        $this->get('/pro/omran-car-dealers')->assertOk()->assertSee('Omran Car Dealers');
    }

    public function test_pro_link_for_inactive_provider_is_404(): void
    {
        $provider = $this->provider('Omran Car Dealers', ['is_active' => false]);

        $this->get("/pro/{$provider->slug}")->assertNotFound();
    }

    public function test_legacy_link_redirects_permanently(): void
    {
        $provider = $this->provider('Omran Car Dealers');

        $this->get("/service-providers/{$provider->id}")
            ->assertStatus(301)
            ->assertRedirect("/pro/{$provider->slug}");
    }

    public function test_legacy_link_keeps_query_string(): void
    {
        $provider = $this->provider('Omran Car Dealers');

        $this->get("/service-providers/{$provider->id}?lang=fr&fbclid=abc")
            ->assertStatus(301)
            ->assertRedirect("/pro/{$provider->slug}?lang=fr&fbclid=abc");
    }

    public function test_legacy_link_unknown_id_is_404(): void
    {
        $this->get('/service-providers/999999')->assertNotFound();
        $this->get('/service-providers/99999999999999999999')->assertNotFound();
    }

    public function test_sitemap_and_canonical_use_pro_link(): void
    {
        $provider = $this->provider('Omran Car Dealers');

        $this->get("/pro/{$provider->slug}")
            ->assertOk()
            ->assertSee('<link rel="canonical" href="' . url("/pro/{$provider->slug}") . '"', false);

        Storage::fake('sitemap-test');
        $originalPublicPath = public_path();
        $this->app->usePublicPath(Storage::disk('sitemap-test')->path(''));
        try {
            app(SitemapService::class)->generate('https://speeda.ca');
            $xml = file_get_contents(public_path('sitemap.xml'));
            $this->assertStringContainsString("/pro/{$provider->slug}</loc>", $xml);
            $this->assertStringNotContainsString("/service-providers/{$provider->id}", $xml);
        } finally {
            $this->app->usePublicPath($originalPublicPath);
        }
    }

    public function test_migration_backfills_existing_providers(): void
    {
        $a = $this->provider('Omran Car Dealers');
        $b = $this->provider('Omran Car Dealers');
        $arabic = $this->provider('عمران');
        $blank = $this->provider('', ['user_id' => User::factory()->create(['name' => 'Sara Haddad'])->id]);
        $migration = require database_path('migrations/2026_12_07_000003_add_slug_to_service_providers.php');

        $migration->down();
        $migration->up();

        $this->assertSame('omran-car-dealers', $a->fresh()->slug);
        $this->assertSame('omran-car-dealers-2', $b->fresh()->slug);
        $this->assertSame("provider-{$arabic->id}", $arabic->fresh()->slug);
        $this->assertSame('sara-haddad', $blank->fresh()->slug);

        // Re-runnable: column and unique index already there, slugs untouched.
        $migration->up();
        $this->assertSame('omran-car-dealers-2', $b->fresh()->slug);
    }

    public function test_visitor_tracking_names_pro_and_legacy_pages(): void
    {
        $provider = $this->provider('Omran Car Dealers');
        $tracking = app(VisitorTrackingService::class);

        $this->assertSame('Provider Profile: Omran Car Dealers', $tracking->getPageDisplayName("pro/{$provider->slug}"));
        $this->assertSame('Provider Profile: Omran Car Dealers', $tracking->getPageDisplayName("service-providers/{$provider->id}"));
    }
}
