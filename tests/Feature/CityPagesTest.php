<?php

namespace Tests\Feature;

use App\Domain\SEO\Services\SitemapService;
use App\Models\Category;
use App\Models\CategoryCityPage;
use App\Models\Location;
use App\Models\Post;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Which /services/{category}/{city} pages Google may index on their own:
 * canonical, hreflang, sitemap and city links must always agree.
 */
class CityPagesTest extends TestCase
{
    use RefreshDatabase;

    private Category $section;

    private Category $brokers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->section = Category::factory()->create(['slug' => 'home-property-services', 'is_section' => true, 'parent_id' => null]);
        $this->brokers = $this->category('Insurance Brokers', 'insurance-brokers', $this->section);
    }

    private function category(string $name, string $slug, Category $parent): Category
    {
        return Category::factory()->create([
            'name' => $name, 'name_en' => $name, 'slug' => $slug,
            'parent_id' => $parent->id, 'is_section' => false, 'is_active' => true,
        ]);
    }

    private function providers(int $count, string $city, ?Category $category = null)
    {
        $location = Location::firstOrCreate(['city' => $city], ['is_active' => true, 'country' => 'Canada']);

        return ServiceProvider::factory()->count($count)->create([
            'user_id' => fn () => User::factory()->create(['is_active' => true])->id,
            'category_id' => ($category ?? $this->brokers)->id,
            'location_id' => $location->id,
            'is_active' => true,
        ]);
    }

    /** GET with the SEO tag singletons reset, as a real request would start. */
    private function html(string $path): string
    {
        foreach (['seotools', 'seotools.metatags', 'seotools.opengraph', 'seotools.twitter', 'seotools.json-ld', 'seotools.json-ld-multi'] as $binding) {
            app()->forgetInstance($binding);
        }
        \Illuminate\Support\Facades\Facade::clearResolvedInstances();
        $this->flushSession();

        return $this->get($path)->assertOk()->getContent();
    }

    private function assertCanonical(string $expectedPath, string $html): void
    {
        $this->assertStringContainsString('<link rel="canonical" href="'.url($expectedPath).'">', $html);
    }

    private function sitemap(): string
    {
        $path = public_path('sitemap.xml');
        $original = is_file($path) ? file_get_contents($path) : null;

        try {
            app(SitemapService::class)->generate('https://speeda.ca');

            return file_get_contents($path);
        } finally {
            $original === null ? @unlink($path) : file_put_contents($path, $original);
        }
    }

    private function setMode(string $mode, string $city = 'cluster_ottawa')
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->put(route('admin.categories.seo.update', $this->brokers), ['location_key' => $city, 'mode' => $mode]);
    }

    public function test_two_providers_make_a_city_page_its_own_page_everywhere(): void
    {
        $this->providers(2, 'Ottawa');
        $this->providers(1, 'Gatineau');

        $ottawa = $this->html('/services/insurance-brokers/ottawa');
        $this->assertCanonical('/services/insurance-brokers/ottawa', $ottawa);
        $this->assertStringContainsString('hreflang="en" href="'.url('/services/insurance-brokers/ottawa').'"', $ottawa);
        $this->assertStringContainsString('hreflang="fr" href="'.url('/services/insurance-brokers/ottawa?lang=fr').'"', $ottawa);
        $this->assertStringContainsString('<h1 class="mb-2">Insurance Brokers in Ottawa</h1>', $ottawa);
        $this->assertStringContainsString('<meta name="description" content="Compare trusted Insurance Brokers providers in Ottawa.', $ottawa);

        $this->assertCanonical('/services/insurance-brokers', $this->html('/services/insurance-brokers/gatineau'));

        // The category page links to the city pages Google may index, and only those.
        $main = $this->html('/services/insurance-brokers');
        $this->assertStringContainsString('href="'.url('/services/insurance-brokers/ottawa').'"', $main);
        $this->assertStringNotContainsString('/services/insurance-brokers/gatineau"', $main);

        $xml = $this->sitemap();
        $this->assertStringContainsString('/services/insurance-brokers/ottawa</loc>', $xml);
        $this->assertMatchesRegularExpression('#hreflang="en" href="[^"?]+/services/insurance-brokers/ottawa"#', $xml);
        $this->assertStringNotContainsString('/services/insurance-brokers/gatineau', $xml);
    }

    public function test_sitemap_lists_every_language_of_category_and_city_pages(): void
    {
        $this->providers(2, 'Ottawa');
        $this->providers(2, 'Ottawa', $this->category('Home Renovation', 'home-renovation', $this->section));
        $this->category('Empty', 'empty-category', $this->section);

        $xml = simplexml_load_string($this->sitemap());
        $entries = [];
        foreach ($xml->url as $url) {
            if (str_contains((string) $url->loc, '/services/')) {
                $links = [];
                foreach ($url->children('http://www.w3.org/1999/xhtml') as $link) {
                    $links[(string) $link->attributes()->hreflang] = (string) $link->attributes()->href;
                }
                $entries[] = [(string) $url->loc, $links];
            }
        }

        $expected = [];
        foreach (['home-property-services', 'home-property-services/ottawa', 'insurance-brokers', 'insurance-brokers/ottawa', 'renovation-and-construction', 'renovation-and-construction/ottawa'] as $page) {
            foreach (['', '?lang=ar', '?lang=fr'] as $lang) {
                $expected[] = "https://speeda.ca/services/{$page}{$lang}";
            }
        }
        $this->assertEqualsCanonicalizing($expected, array_column($entries, 0));

        // Each listed URL opens, is canonical to itself, may be indexed, and
        // names the same alternates as the sitemap.
        foreach ($entries as [$loc, $links]) {
            $html = $this->html(str_replace('https://speeda.ca', '', $loc));
            $this->assertCanonical(str_replace('https://speeda.ca', '', $loc), $html);
            $this->assertStringContainsString('content="index, follow"', $html);
            $this->assertSame(['en', 'ar', 'fr', 'x-default'], array_keys($links));
            foreach ($links as $lang => $href) {
                $this->assertStringContainsString('hreflang="'.$lang.'" href="'.url(str_replace('https://speeda.ca', '', $href)).'"', $html);
            }
        }
    }

    public function test_sitemap_lastmod_is_the_last_change_on_that_page(): void
    {
        [$ottawa] = $this->providers(2, 'Ottawa');
        $this->providers(2, 'Gatineau');
        $this->providers(2, 'Mississauga');
        \DB::table('categories')->update(['updated_at' => '2026-01-01 12:00:00']);
        \DB::table('service_providers')->update(['updated_at' => '2026-02-01 12:00:00']);
        \DB::table('service_providers')->where('id', $ottawa->id)->update(['updated_at' => '2026-03-01 12:00:00']);
        $this->brokers->seoSettings()->create(['location_key' => 'cluster_gatineau', 'seo_title_en' => 'Brokers in Gatineau']);
        \DB::table('category_seo_settings')->update(['updated_at' => '2026-04-01 12:00:00']);

        $dates = [];
        foreach (simplexml_load_string($this->sitemap())->url as $url) {
            $dates[(string) $url->loc] = substr((string) $url->lastmod, 0, 10);
        }

        $base = 'https://speeda.ca/services/insurance-brokers';
        $this->assertSame('2026-03-01', $dates[$base]);
        $this->assertSame('2026-03-01', $dates["{$base}/ottawa?lang=ar"]);
        $this->assertSame('2026-04-01', $dates["{$base}/gatineau?lang=fr"]);
        $this->assertSame('2026-02-01', $dates["{$base}/mississauga"]);
    }

    public function test_the_default_language_has_one_url(): void
    {
        $this->providers(2, 'Ottawa');

        $this->assertCanonical('/services/insurance-brokers/ottawa', $this->html('/services/insurance-brokers/ottawa?lang=en'));
        $this->assertCanonical('/services/insurance-brokers/ottawa?lang=fr', $this->html('/services/insurance-brokers/ottawa?lang=fr'));
        // City links keep the language for visitors without a session.
        $this->assertStringContainsString('href="'.url('/services/insurance-brokers/ottawa?lang=fr').'"', $this->html('/services/insurance-brokers?lang=fr'));
        $this->assertStringContainsString('par ville</h2>', $this->html('/services/insurance-brokers?lang=fr'));
        $this->assertStringContainsString('حسب المدينة</h2>', $this->html('/services/insurance-brokers?lang=ar'));
    }

    public function test_a_page_that_qualified_stays_its_own_page_when_providers_leave(): void
    {
        [$first, $second] = $this->providers(2, 'Ottawa');
        $this->providers(1, 'Gatineau'); // keeps the category itself in the sitemap
        $this->sitemap();

        $first->update(['is_active' => false]);
        $html = $this->html('/services/insurance-brokers/ottawa');
        $this->assertCanonical('/services/insurance-brokers/ottawa', $html);
        $this->assertStringContainsString('content="index, follow"', $html);

        $second->update(['is_active' => false]);
        $html = $this->html('/services/insurance-brokers/ottawa');
        $this->assertCanonical('/services/insurance-brokers/ottawa', $html);
        $this->assertStringContainsString('content="noindex, follow"', $html);
        $this->assertStringNotContainsString('/services/insurance-brokers/ottawa', $this->sitemap());
        $this->assertStringNotContainsString('/services/insurance-brokers/ottawa"', $this->html('/services/insurance-brokers'));
    }

    public function test_admin_can_switch_one_city_page_off_or_on(): void
    {
        $this->providers(2, 'Ottawa');
        $this->providers(1, 'Gatineau');

        $this->setMode('off')->assertSessionHasNoErrors();
        $this->setMode('on', 'cluster_gatineau')->assertSessionHasNoErrors();
        $this->setMode('maybe')->assertSessionHasErrors('mode');
        $this->get(route('admin.categories.seo.edit', ['category' => $this->brokers, 'city' => 'cluster_ottawa']))
            ->assertOk()->assertSee('Now: no. Providers here: 2.');
        auth()->logout();

        $this->assertCanonical('/services/insurance-brokers', $this->html('/services/insurance-brokers/ottawa'));
        $this->assertCanonical('/services/insurance-brokers/gatineau', $this->html('/services/insurance-brokers/gatineau'));
        $xml = $this->sitemap();
        $this->assertStringNotContainsString('/services/insurance-brokers/ottawa', $xml);
        $this->assertStringContainsString('/services/insurance-brokers/gatineau</loc>', $xml);
        // The nightly run keeps the admin's choice.
        $this->assertSame('off', CategoryCityPage::where('location_key', 'cluster_ottawa')->value('mode'));
    }

    public function test_merged_group_has_city_pages_too(): void
    {
        $this->providers(2, 'Ottawa', $this->category('Home Renovation', 'home-renovation', $this->section));

        $html = $this->html('/services/renovation-and-construction/ottawa');
        $this->assertCanonical('/services/renovation-and-construction/ottawa', $html);
        $this->assertStringContainsString('<h1 class="mb-2">Renovation and Construction in Ottawa</h1>', $html);
        $this->assertStringContainsString('/services/renovation-and-construction/ottawa</loc>', $this->sitemap());
    }

    public function test_cleaning_outdoor_is_retired_into_cleaning_services(): void
    {
        config(['seo.listing_redirect_status' => 301]);
        $group = $this->category('Cleaning & Outdoor', 'cleaning-outdoor', $this->section);
        $cleaning = $this->category('Cleaning Services', 'cleaning-services', $group);
        $garden = $this->category('Landscaping & Gardening', 'landscaping-gardening-outdoor', $group);
        $this->providers(1, 'Ottawa', $garden);
        $post = Post::factory()->create(['category_id' => $group->id]);

        $migration = require database_path('migrations/2026_12_23_000002_retire_cleaning_outdoor_category.php');
        $migration->up();
        $migration->up(); // a second run changes nothing

        foreach ([
            '/services/cleaning-outdoor' => '/services/cleaning-services',
            '/services/cleaning-outdoor/ottawa?lang=fr' => '/services/cleaning-services/ottawa?lang=fr',
            '/service-providers?category=cleaning-outdoor&location=cluster_ottawa' => '/services/cleaning-services/ottawa',
            '/categories/cleaning-outdoor' => '/services/cleaning-services',
        ] as $old => $new) {
            $this->get($old)->assertStatus(301)->assertRedirect(url($new));
        }

        // Both former children are filter options of their own; no provider is lost.
        $html = $this->html('/services/landscaping-gardening-outdoor/ottawa');
        $this->assertStringContainsString('<option value="cleaning-services"', $html);
        $this->assertStringContainsString('<option value="landscaping-gardening-outdoor" selected', $html);
        $this->assertStringNotContainsString('<option value="cleaning-outdoor"', $html);
        $this->assertStringContainsString('/pro/', $html);
        $this->assertSame($cleaning->id, $post->fresh()->category_id);

        $migration->down();
        $this->html('/services/cleaning-outdoor');
        $this->assertSame($group->id, $cleaning->fresh()->parent_id);
    }

    public function test_blog_links_command_plans_first_then_updates_only_our_links(): void
    {
        $provider = $this->providers(1, 'Ottawa')->first();
        $site = rtrim(config('app.url'), '/');
        $html = "<p><a href=\"{$site}/service-providers?category=insurance-brokers&amp;location=cluster_ottawa\">a</a>"
            ."<a href=\"{$site}/services/insurance-brokers?utm_source=chatgpt.com\">b</a>"
            ."<a href=\"{$site}/service-providers/{$provider->id}\">c</a>"
            ."<a href=\"{$site}/services/insurance-brokers?utm_source=newsletter\">d</a>"
            .'<a href="https://www.canada.ca/en.html?utm_source=chatgpt.com">e</a></p>';
        $post = Post::factory()->create(['content' => $html, 'content_en' => $html]);
        \DB::table('posts')->where('id', $post->id)->update(['updated_at' => '2026-01-01 00:00:00']);

        $this->artisan('blog:update-links')->assertSuccessful();
        $this->assertSame($html, $post->fresh()->content_en);

        $this->artisan('blog:update-links', ['--apply' => true])->assertSuccessful();
        $saved = $post->fresh();
        foreach (['/services/insurance-brokers/ottawa', '/services/insurance-brokers', "/pro/{$provider->slug}", '/services/insurance-brokers?utm_source=newsletter'] as $path) {
            $this->assertStringContainsString("href=\"{$site}{$path}\"", $saved->content_en);
        }
        $this->assertStringContainsString('https://www.canada.ca/en.html?utm_source=chatgpt.com', $saved->content_en);
        $this->assertSame($saved->content, $saved->content_en);
        $this->assertSame('2026-01-01 00:00:00', $saved->updated_at->format('Y-m-d H:i:s'));
    }
}
