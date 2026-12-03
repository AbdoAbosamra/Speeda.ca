<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\Post;
use App\Models\ServiceProvider;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Text the site itself writes (not what providers type) shows in the page's
 * language only: no "GTA", English dates, "Administrator" or the English
 * signup placeholder on the Arabic and French pages.
 */
class PageLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_tagline_and_badge_have_no_english_in_arabic_or_gta_in_french()
    {
        foreach (['hero_tagline', 'expansion_badge'] as $key) {
            $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', __("home.{$key}", [], 'ar'), "ar {$key}");
            $this->assertStringNotContainsString('GTA', __("home.{$key}", [], 'fr'), "fr {$key}");
        }
    }

    public function test_blog_date_is_written_in_the_page_language()
    {
        $post = Post::factory()->create(['published_at' => Carbon::parse('2026-11-21 10:00')]);

        app()->setLocale('ar');
        $this->assertSame('21 نوفمبر 2026', $post->published_date);

        app()->setLocale('fr');
        $this->assertStringContainsString('nov', $post->published_date);

        app()->setLocale('en');
        $this->assertSame('Nov 21, 2026', $post->published_date);
    }

    public function test_blog_byline_uses_the_site_name_for_the_admin_account()
    {
        $admin = User::factory()->create(['name' => 'Administrator']);
        $writer = User::factory()->create(['name' => 'Sara Haddad']);

        $this->assertSame(config('app.name'), Post::factory()->create(['author_id' => $admin->id])->author_name);
        $this->assertSame('Sara Haddad', Post::factory()->create(['author_id' => $writer->id])->author_name);
    }

    public function test_placeholder_is_removed_when_the_provider_wrote_after_it()
    {
        $provider = new ServiceProvider(['bio' => ServiceProvider::PLACEHOLDER_BIO.' Je fais les travaux suivants']);

        $this->assertSame('Je fais les travaux suivants', $provider->localized_bio);
    }

    public function test_legal_page_date_is_written_in_the_page_language()
    {
        $page = \App\Models\LegalPage::factory()->create([
            'status' => \App\Models\LegalPage::STATUS_PUBLISHED,
            'published_at' => Carbon::parse('2026-11-05'),
            'last_reviewed_at' => Carbon::parse('2026-11-05'),
        ]);

        $html = $this->get(route('legal-pages.show', [$page->slug, 'lang' => 'ar']))->assertOk()->getContent();

        $this->assertStringContainsString('5 نوفمبر 2026', $html);
        $this->assertStringNotContainsString('Nov 05, 2026', $html);
    }

    public function test_provider_page_hides_signup_placeholder_and_names_the_city_in_arabic()
    {
        $category = Category::factory()->create(['name_en' => 'Plumbing', 'name_ar' => 'السباكة', 'name_fr' => 'Plomberie', 'is_active' => true]);
        $location = Location::firstOrCreate(['city' => 'Ottawa'], ['is_active' => true, 'country' => 'Canada']);
        $provider = ServiceProvider::factory()->create([
            'user_id' => User::factory()->create(['is_active' => true])->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'is_active' => true,
            'company_name' => 'Pipe Pro',
            'bio' => ServiceProvider::PLACEHOLDER_BIO,
            'phone' => '+16135550199',
            'whatsapp_number' => '+16135560199',
        ]);

        $this->assertSame('', $provider->localized_bio);

        $html = $this->get(route('service-providers.show', [$provider, 'lang' => 'ar']))->assertOk()->getContent();

        $this->assertStringNotContainsString(ServiceProvider::PLACEHOLDER_BIO, $html);
        $this->assertStringContainsString(__('service_provider.no_description', [], 'ar'), $html);
        $this->assertMatchesRegularExpression('#<title>[^<]*أوتاوا[^<]*</title>#u', $html);
        $this->assertDoesNotMatchRegularExpression('#<title>[^<]*Ottawa[^<]*</title>#', $html);
    }
}
