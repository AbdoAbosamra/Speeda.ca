<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\ServiceProvider;
use App\Models\SlugRedirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Provider list links: /services/{category}/{city}, and every old link
 * (?category=…&location=…, /categories/{slug}, renamed slugs) sent there.
 */
class FriendlyListingUrlsTest extends TestCase
{
    use RefreshDatabase;

    private Category $plumbing;

    private Location $ottawa;

    protected function setUp(): void
    {
        parent::setUp();

        $section = Category::factory()->create(['slug' => 'home-property-services', 'is_section' => true, 'parent_id' => null]);
        $this->plumbing = Category::factory()->create([
            'name' => 'Plumbing', 'name_en' => 'Plumbing', 'slug' => 'plumbing',
            'parent_id' => $section->id, 'is_section' => false, 'is_active' => true,
        ]);
        $this->ottawa = Location::firstOrCreate(['city' => 'ottawa'], ['is_active' => true, 'country' => 'Canada']);
        ServiceProvider::factory()->create([
            'user_id' => User::factory()->create(['is_active' => true])->id,
            'category_id' => $this->plumbing->id,
            'location_id' => $this->ottawa->id,
            'is_active' => true,
            'company_name' => 'Ottawa Pipes',
        ]);
    }

    public function test_route_builds_short_links(): void
    {
        $this->assertSame(url('/services'), route('service-providers.index'));
        $this->assertSame(url('/services/plumbing'), route('service-providers.index', ['category' => 'plumbing']));
        $this->assertSame(url('/services?search=pipe'), route('service-providers.index', ['search' => 'pipe']));
    }

    public function test_city_page_lists_the_providers_there(): void
    {
        $this->get('/services/plumbing/ottawa')
            ->assertOk()
            ->assertSee('Ottawa Pipes');
    }

    public function test_old_query_links_redirect_to_the_short_link_keeping_search_page_and_lang(): void
    {
        $this->get('/service-providers?category=plumbing&location=cluster_ottawa&search=pipe&page=2&lang=fr')
            ->assertStatus(302)
            ->assertRedirect(url('/services/plumbing/ottawa?search=pipe&page=2&lang=fr'));

        $this->get('/service-providers')->assertRedirect(url('/services'));
        $this->get('/service-providers?category='.$this->plumbing->id)->assertRedirect(url('/services/plumbing'));
        $this->get('/service-providers?category=plumbing&location='.$this->ottawa->id)
            ->assertRedirect(url('/services/plumbing/ottawa'));
    }

    public function test_a_single_city_filter_with_no_path_form_stays_in_the_query(): void
    {
        $this->get('/service-providers?category=plumbing&location='.$this->ottawa->id.'&exact_location=1')
            ->assertRedirect(url('/services/plumbing?location='.$this->ottawa->id.'&exact_location=1'));
        $this->get('/services/plumbing?location='.$this->ottawa->id.'&exact_location=1')->assertOk();
    }

    public function test_home_search_form_with_query_filters_goes_to_the_path_form(): void
    {
        $this->get('/services?category=plumbing&location=cluster_ottawa')
            ->assertRedirect(url('/services/plumbing/ottawa'));
    }

    public function test_old_category_link_redirects_once(): void
    {
        $this->get('/categories/plumbing?lang=ar')->assertRedirect(url('/services/plumbing?lang=ar'));
        $this->get('/categories/no-such-category')->assertNotFound();
    }

    public function test_unknown_category_or_city_is_404_and_capitals_redirect(): void
    {
        $this->get('/services/no-such-category')->assertNotFound();
        $this->get('/services/plumbing/atlantis')->assertNotFound();
        $this->get('/services/Plumbing/Ottawa')->assertRedirect(url('/services/plumbing/ottawa'));
    }

    public function test_renamed_category_slug_keeps_redirecting(): void
    {
        $this->plumbing->update(['slug' => 'plumbers']);

        $this->assertSame($this->plumbing->id, SlugRedirect::target(SlugRedirect::CATEGORY, 'plumbing'));
        $this->get('/services/plumbing/ottawa?page=2')->assertRedirect(url('/services/plumbers/ottawa?page=2'));
        $this->get('/categories/plumbing')->assertRedirect(url('/services/plumbers'));
    }

    public function test_renamed_provider_slug_keeps_redirecting(): void
    {
        $provider = ServiceProvider::where('company_name', 'Ottawa Pipes')->firstOrFail();
        $old = $provider->slug;
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('admin.providers.update', $provider), [
            'company_name' => $provider->company_name,
            'slug' => 'ottawa-pipes-co',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $this->assertSame('ottawa-pipes-co', $provider->fresh()->slug);

        $this->get("/pro/{$old}?lang=ar")->assertStatus(301)->assertRedirect(url('/pro/ottawa-pipes-co?lang=ar'));
        $this->get('/pro/never-existed')->assertNotFound();
    }

    public function test_merged_group_members_land_on_the_group_page(): void
    {
        $this->assertSame(url('/services/renovation-and-construction/ottawa'),
            \App\Support\ListingUrl::fromQuery(['category' => 'construction-services', 'location' => 'cluster_ottawa']));
    }

    public function test_canonical_hreflang_and_pagination_use_the_path(): void
    {
        ServiceProvider::factory()->count(12)->create([
            'category_id' => $this->plumbing->id,
            'location_id' => $this->ottawa->id,
            'is_active' => true,
        ]);

        $page = $this->get('/services/plumbing?lang=ar')->assertOk();
        $page->assertSee('<link rel="canonical" href="'.url('/services/plumbing?lang=ar').'">', false);
        $page->assertSee('hreflang="fr" href="'.url('/services/plumbing?lang=fr').'"', false);
        $page->assertDontSee('category=plumbing', false);

        $this->get('/services/plumbing?page=2')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/services/plumbing?page=2').'">', false);
    }

    public function test_sitemap_lists_short_category_links(): void
    {
        $path = public_path('sitemap.xml');
        $original = is_file($path) ? file_get_contents($path) : null;

        try {
            app(\App\Domain\SEO\Services\SitemapService::class)->generate('https://speeda.ca');
            $xml = file_get_contents($path);
        } finally {
            $original === null ? @unlink($path) : file_put_contents($path, $original);
        }

        $this->assertStringContainsString('<loc>https://speeda.ca/services/plumbing</loc>', $xml);
        $this->assertStringNotContainsString('service-providers?category=', $xml);
    }

    public function test_tidy_slugs_plans_first_then_renames_and_keeps_redirects(): void
    {
        $roofer = Category::factory()->create([
            'name' => 'Roofer', 'name_en' => 'Roofer', 'slug' => 'roofer-95',
            'parent_id' => $this->plumbing->parent_id, 'is_section' => false, 'is_active' => true,
        ]);
        $others = Category::factory()->create([
            'name' => 'Others', 'name_en' => 'Others', 'slug' => 'others-4',
            'parent_id' => $this->plumbing->parent_id, 'is_section' => false, 'is_active' => true,
        ]);

        $this->artisan('categories:tidy-slugs')->assertSuccessful();
        $this->assertSame('roofer-95', $roofer->fresh()->slug);

        $this->artisan('categories:tidy-slugs --apply')->assertSuccessful();
        $this->assertSame('roofer', $roofer->fresh()->slug);
        $this->assertStringStartsWith('other-', $others->fresh()->slug);
        $this->assertSame('plumbing', $this->plumbing->fresh()->slug);
        $this->get('/services/roofer-95')->assertRedirect(url('/services/roofer'));
    }
}
