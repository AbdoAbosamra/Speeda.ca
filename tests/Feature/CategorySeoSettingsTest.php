<?php

namespace Tests\Feature;

use App\Domain\SEO\Services\SitemapService;
use App\Models\Category;
use App\Models\CategorySeoSetting;
use App\Models\Location;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin › Categories › SEO Settings: SEO title, meta description, H1 and SEO
 * content per language, for all cities or one city, shown on the public
 * category page and listed in the sitemap.
 */
class CategorySeoSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $section;

    private Category $group;

    private Category $cleaning;

    private int $phoneSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);

        $this->section = Category::factory()->create([
            'name' => 'Home & Property Services', 'name_en' => 'Home & Property Services',
            'slug' => 'home-property-services', 'is_section' => true, 'parent_id' => null,
        ]);
        $this->group = Category::factory()->create([
            'name' => 'Cleaning & Outdoor', 'name_en' => 'Cleaning & Outdoor',
            'slug' => 'cleaning-outdoor', 'is_section' => false, 'parent_id' => $this->section->id,
        ]);
        $this->cleaning = Category::factory()->create([
            'name' => 'Cleaning Services', 'name_ar' => 'خدمات التنظيف', 'name_en' => 'Cleaning Services',
            'name_fr' => 'Services de nettoyage', 'slug' => 'cleaning-services',
            'description' => 'وصف عربي', 'description_ar' => 'وصف عربي', 'description_en' => 'English description',
            'is_section' => false, 'parent_id' => $this->group->id, 'is_active' => true,
        ]);
    }

    private function provider(string $city): ServiceProvider
    {
        $this->phoneSeq++;
        $location = Location::firstOrCreate(['city' => $city], ['is_active' => true, 'country' => 'Canada']);
        $location->update(['is_active' => true]);

        return ServiceProvider::factory()->create([
            'user_id' => User::factory()->create(['is_active' => true])->id,
            'category_id' => $this->cleaning->id,
            'location_id' => $location->id,
            'is_active' => true,
            'phone' => '+1613555'.str_pad((string) $this->phoneSeq, 4, '0', STR_PAD_LEFT),
            'whatsapp_number' => '+1613556'.str_pad((string) $this->phoneSeq, 4, '0', STR_PAD_LEFT),
        ]);
    }

    /** GET a public page with the SEO tag singletons reset, as a real request would start. */
    private function page(array $query)
    {
        foreach (['seotools', 'seotools.metatags', 'seotools.opengraph', 'seotools.twitter', 'seotools.json-ld', 'seotools.json-ld-multi'] as $binding) {
            app()->forgetInstance($binding);
        }
        \Illuminate\Support\Facades\Facade::clearResolvedInstances();
        app()->setLocale('en');

        return $this->get(\App\Support\ListingUrl::fromQuery($query))->assertOk();
    }

    /** Visible text (body only, scripts and styles removed) of a response. */
    private function visibleText($response): string
    {
        $html = preg_replace('#<(script|style)\b.*?</\1>#is', '', $response->getContent());
        $body = preg_match('#<body.*</body>#is', $html, $m) ? $m[0] : $html;

        return html_entity_decode(strip_tags($body));
    }

    private function saveSeo(string $city, array $fields)
    {
        return $this->actingAs($this->admin)
            ->put(route('admin.categories.seo.update', $this->cleaning), ['location_key' => $city] + $fields);
    }

    public function test_admin_can_open_seo_page_for_all_cities_and_for_a_city()
    {
        $this->actingAs($this->admin)
            ->get(route('admin.categories.seo.edit', $this->cleaning))
            ->assertOk()
            ->assertSee('All cities (main page)')
            ->assertSee('Ottawa');

        $this->actingAs($this->admin)
            ->get(route('admin.categories.seo.edit', ['category' => $this->cleaning, 'city' => 'cluster_ottawa']))
            ->assertOk()
            ->assertSee('SEO text for: Ottawa');
    }

    public function test_non_admin_cannot_open_or_save_seo_settings()
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get(route('admin.categories.seo.edit', $this->cleaning))->assertForbidden();
        $this->actingAs($client)
            ->put(route('admin.categories.seo.update', $this->cleaning), ['location_key' => 'all', 'seo_title_en' => 'x'])
            ->assertForbidden();
        $this->assertDatabaseCount('category_seo_settings', 0);
    }

    public function test_saving_seo_never_touches_the_category_itself()
    {
        $before = $this->cleaning->only(['name', 'name_ar', 'name_en', 'slug', 'parent_id', 'description', 'description_en', 'is_active']);

        $this->saveSeo('all', [
            'seo_title_en' => 'Cleaning Services in Ottawa, Gatineau & Montreal | SPEEDA',
            'seo_title_ar' => 'خدمات التنظيف | SPEEDA',
            'seo_title_fr' => 'Services de nettoyage | SPEEDA',
        ])->assertRedirect(route('admin.categories.seo.edit', ['category' => $this->cleaning, 'city' => 'all']));

        $this->assertSame($before, $this->cleaning->fresh()->only(array_keys($before)));
        $this->assertDatabaseHas('category_seo_settings', [
            'category_id' => $this->cleaning->id,
            'location_key' => 'all',
            'seo_title_ar' => 'خدمات التنظيف | SPEEDA',
        ]);
    }

    public function test_public_page_shows_the_seo_text_in_each_language()
    {
        $this->provider('Ottawa');
        $this->saveSeo('all', [
            'seo_title_en' => 'Cleaning Services Near You | SPEEDA',
            'meta_description_en' => 'Find local cleaning services and contact providers directly.',
            'h1_en' => 'Local Cleaning Services',
            'seo_content_en' => "## Why hire a cleaner\nHouse and office cleaning.\n\n- Deep cleaning\n- Carpet cleaning",
            'seo_title_ar' => 'خدمات تنظيف قريبة منك | SPEEDA',
            'h1_ar' => 'خدمات التنظيف المحلية',
        ]);

        $en = $this->page(['category' => 'cleaning-services', 'lang' => 'en']);
        $en->assertSee('<title>Cleaning Services Near You | SPEEDA</title>', false);
        $en->assertSee('<meta name="description" content="Find local cleaning services and contact providers directly.">', false);
        $en->assertSee('<h1 class="mb-2">Local Cleaning Services</h1>', false);
        $en->assertSee('<h2>Why hire a cleaner</h2>', false);
        $en->assertSee('<li>Deep cleaning</li>', false);
        // The English page shows the English description, not the legacy Arabic one.
        $en->assertSee('English description');
        $en->assertDontSee('وصف عربي');

        $ar = $this->page(['category' => 'cleaning-services', 'lang' => 'ar']);
        $ar->assertSee('<title>خدمات تنظيف قريبة منك | SPEEDA</title>', false);
        $ar->assertSee('<h1 class="mb-2">خدمات التنظيف المحلية</h1>', false);
        // Each language version is canonical to itself so Google can index it.
        $ar->assertSee('<link rel="canonical" href="'.route('service-providers.index', ['category' => 'cleaning-services']).'?lang=ar">', false);
        // Arabic has no content of its own: the English content is not shown instead.
        $ar->assertDontSee('Why hire a cleaner');
    }

    public function test_city_page_uses_its_own_text_and_never_the_all_cities_text()
    {
        $this->provider('Ottawa');
        $this->provider('Gatineau');
        $this->saveSeo('all', ['seo_title_en' => 'Cleaning Services | SPEEDA', 'h1_en' => 'Cleaning Services']);
        $this->saveSeo('cluster_ottawa', ['seo_title_en' => 'Cleaning Services in Ottawa | SPEEDA', 'seo_content_en' => 'Ottawa cleaning text.']);

        $ottawaUrl = \App\Support\ListingUrl::fromQuery(['category' => 'cleaning-services', 'location' => 'cluster_ottawa']);
        $ottawa = $this->page(['category' => 'cleaning-services', 'location' => 'cluster_ottawa']);
        $ottawa->assertSee('<title>Cleaning Services in Ottawa | SPEEDA</title>', false);
        // H1 left empty for Ottawa: the automatic one names the city.
        $ottawa->assertSee('<h1 class="mb-2">Cleaning Services in Ottawa</h1>', false);
        $ottawa->assertSee('Ottawa cleaning text.');
        $ottawa->assertSee('<link rel="canonical" href="'.$ottawaUrl.'">', false);

        // Gatineau has no text of its own and one provider: automatic text,
        // and it points search engines at the main category page.
        $gatineau = $this->page(['category' => 'cleaning-services', 'location' => 'cluster_gatineau']);
        $gatineau->assertSee('<title>Cleaning Services in Gatineau | Speeda</title>', false);
        $gatineau->assertDontSee('Ottawa cleaning text.');
        $gatineau->assertSee('<link rel="canonical" href="'.route('service-providers.index', ['category' => 'cleaning-services']).'">', false);
    }

    public function test_seo_content_is_escaped_not_rendered_as_html()
    {
        $this->provider('Ottawa');
        $this->saveSeo('all', ['seo_content_en' => '<script>alert(1)</script> Clean & tidy']);

        $this->get(route('service-providers.index', ['category' => 'cleaning-services', 'lang' => 'en']))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Clean &amp; tidy', false);
    }

    public function test_emptying_every_field_removes_the_city_text()
    {
        $this->saveSeo('cluster_ottawa', ['seo_title_en' => 'Ottawa | SPEEDA']);
        $this->assertDatabaseHas('category_seo_settings', ['location_key' => 'cluster_ottawa']);

        $this->saveSeo('cluster_ottawa', ['seo_title_en' => '   ']);
        $this->assertDatabaseMissing('category_seo_settings', ['location_key' => 'cluster_ottawa']);
    }

    public function test_unknown_city_and_too_long_title_are_rejected()
    {
        $this->saveSeo('cluster_atlantis', ['seo_title_en' => 'x'])->assertSessionHasErrors('location_key');
        $this->saveSeo('all', ['seo_title_en' => str_repeat('a', 256)])->assertSessionHasErrors('seo_title_en');
        $this->assertDatabaseCount('category_seo_settings', 0);
    }

    public function test_automatic_title_does_not_repeat_services()
    {
        $this->provider('Ottawa');

        $this->get(route('service-providers.index', ['category' => 'cleaning-services', 'lang' => 'en']))
            ->assertOk()
            ->assertSee('<title>Cleaning Services | Speeda</title>', false);
    }

    public function test_sitemap_lists_city_pages_that_have_their_own_text_and_providers()
    {
        $this->provider('Ottawa');
        $this->saveSeo('cluster_ottawa', ['seo_title_en' => 'Cleaning Services in Ottawa | SPEEDA']);
        // Gatineau has text but no cleaning provider there: not listed.
        $this->saveSeo('cluster_gatineau', ['seo_title_en' => 'Cleaning Services in Gatineau | SPEEDA']);

        $path = public_path('sitemap.xml');
        $original = is_file($path) ? file_get_contents($path) : null;

        try {
            app(SitemapService::class)->generate('https://speeda.ca');
            $xml = file_get_contents($path);
        } finally {
            $original === null ? @unlink($path) : file_put_contents($path, $original);
        }

        $this->assertStringContainsString('/services/cleaning-services/ottawa</loc>', $xml);
        $this->assertStringNotContainsString('/services/cleaning-services/gatineau', $xml);
    }

    public function test_category_list_has_an_seo_button_with_the_number_of_customised_pages()
    {
        $this->saveSeo('all', ['seo_title_en' => 'A | SPEEDA']);
        $this->saveSeo('cluster_ottawa', ['seo_title_en' => 'B | SPEEDA']);

        $this->actingAs($this->admin)
            ->get(route('admin.categories'))
            ->assertOk()
            ->assertSee(route('admin.categories.seo.edit', $this->cleaning), false);

        $this->assertSame(2, CategorySeoSetting::where('category_id', $this->cleaning->id)->count());
    }

    public function test_arabic_page_has_no_english_category_text_and_english_page_no_arabic()
    {
        $this->provider('Ottawa');
        // Production data: the English text copied into the Arabic and French descriptions.
        $this->cleaning->update([
            'description_ar' => 'Professional Cleaning Services in Laval, Montreal, Ottawa.',
            'description_en' => 'Professional Cleaning Services in Laval, Montreal, Ottawa.',
            'description_fr' => 'Professional Cleaning Services in Laval, Montreal, Ottawa.',
        ]);
        $this->saveSeo('all', [
            'seo_title_en' => 'Cleaning Services | SPEEDA',
            'seo_content_en' => 'English only content.',
            'seo_title_ar' => 'خدمات التنظيف | SPEEDA',
        ]);

        $ar = $this->page(['category' => 'cleaning-services', 'lang' => 'ar']);
        $arText = $this->visibleText($ar);
        $this->assertStringNotContainsString('Professional Cleaning Services', $ar->getContent());
        $this->assertStringNotContainsString('English only content', $ar->getContent());
        $this->assertStringContainsString(__('seo.category_description', ['name' => 'خدمات التنظيف'], 'ar'), $arText);
        // City filter labels are Arabic too.
        $this->assertStringContainsString('أوتاوا', $arText);
        $this->assertStringContainsString('لافال – مونتريال', $arText);
        $this->assertStringNotContainsString('City of Toronto', $arText);

        $fr = $this->page(['category' => 'cleaning-services', 'lang' => 'fr']);
        // The French field is only a copy of the English text: treated as untranslated.
        $this->assertStringNotContainsString('Professional Cleaning Services', $this->visibleText($fr));
        $this->assertStringContainsString('Laval – Montréal', $this->visibleText($fr));

        $en = $this->page(['category' => 'cleaning-services', 'lang' => 'en']);
        $this->assertStringContainsString('Professional Cleaning Services', $this->visibleText($en));
        $this->assertDoesNotMatchRegularExpression('/\\p{Arabic}/u', $this->visibleText($en));
    }

    public function test_seo_text_in_the_wrong_language_is_rejected()
    {
        $this->saveSeo('all', ['seo_title_ar' => 'Cleaning Services | SPEEDA'])->assertSessionHasErrors('seo_title_ar');
        $this->saveSeo('all', ['h1_en' => 'خدمات التنظيف'])->assertSessionHasErrors('h1_en');
        $this->saveSeo('all', ['seo_content_fr' => 'Nettoyage خدمات'])->assertSessionHasErrors('seo_content_fr');
        $this->assertDatabaseCount('category_seo_settings', 0);

        // Brand names and numbers are fine inside Arabic text.
        $this->saveSeo('all', ['seo_title_ar' => 'خدمات التنظيف في Ottawa | SPEEDA 2026'])->assertSessionHasNoErrors();
    }

    public function test_pagination_is_in_the_page_language()
    {
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(range(1, 12), 30, 12, 1, ['path' => '/service-providers']);

        app()->setLocale('ar');
        $ar = (string) $paginator->links('components.global-pagination');
        $this->assertStringContainsString('السابق', $ar);
        $this->assertStringContainsString('التالي', $ar);
        $this->assertStringNotContainsString('Showing', $ar);
        $this->assertStringNotContainsString('Prev', $ar);

        app()->setLocale('fr');
        $this->assertStringContainsString('Suiv.', (string) $paginator->links('components.global-pagination'));
    }
}
