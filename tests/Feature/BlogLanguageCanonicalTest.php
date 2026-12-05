<?php

namespace Tests\Feature;

use App\Domain\SEO\Services\SitemapService;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Each translated blog language is its own indexable page: canonical,
 * hreflang and sitemap all name the same URL for it.
 */
class BlogLanguageCanonicalTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(array $attrs = []): Post
    {
        return Post::factory()->published()->create(array_merge(['slug' => 'best-driving-schools-in-ottawa'], $attrs));
    }

    private function base(): string
    {
        return route('blogs.show', 'best-driving-schools-in-ottawa');
    }

    public function test_each_translated_language_is_canonical_to_itself(): void
    {
        $this->makePost();

        $this->get($this->base() . '?lang=fr')->assertOk()
            ->assertSee('<link rel="canonical" href="' . $this->base() . '?lang=fr">', false);
        $this->get($this->base() . '?lang=ar')->assertOk()
            ->assertSee('<link rel="canonical" href="' . $this->base() . '?lang=ar">', false);
        $this->get($this->base() . '?lang=en')->assertOk()
            ->assertSee('<link rel="canonical" href="' . $this->base() . '">', false);
    }

    public function test_hreflang_set_is_reciprocal_with_one_english_url_and_no_tracking(): void
    {
        $this->makePost();

        $html = $this->get($this->base() . '?lang=fr&utm_source=fb&fbclid=abc')->assertOk()->getContent();

        $this->assertStringContainsString('hreflang="en" href="' . $this->base() . '"', $html);
        $this->assertStringContainsString('hreflang="ar" href="' . $this->base() . '?lang=ar"', $html);
        $this->assertStringContainsString('hreflang="fr" href="' . $this->base() . '?lang=fr"', $html);
        $this->assertStringContainsString('hreflang="x-default" href="' . $this->base() . '"', $html);
        $this->assertDoesNotMatchRegularExpression('/(hreflang|canonical)[^>]*lang=en"/', $html);
        $this->assertStringNotContainsString('utm_source', $html);
        $this->assertStringNotContainsString('fbclid', $html);
    }

    public function test_an_untranslated_language_points_at_the_default_page(): void
    {
        $this->makePost(['title_fr' => null, 'content_fr' => null]);

        $html = $this->get($this->base() . '?lang=fr')->assertOk()->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="' . $this->base() . '">', $html);
        $this->assertStringNotContainsString('hreflang="fr"', $html);
    }

    public function test_title_does_not_repeat_the_site_name(): void
    {
        $this->makePost(['seo_title_fr' => 'Meilleures écoles | ' . config('app.name')]);

        $this->get($this->base() . '?lang=fr')->assertOk()
            ->assertDontSee(config('app.name') . ' | ' . config('app.name'));
    }

    public function test_sitemap_lists_every_translated_language_with_alternates(): void
    {
        $this->makePost();
        Storage::fake('sitemap-test');
        $original = public_path();
        $this->app->usePublicPath(Storage::disk('sitemap-test')->path(''));
        try {
            app(SitemapService::class)->generate('https://speeda.ca');
            $xml = file_get_contents(public_path('sitemap.xml'));
        } finally {
            $this->app->usePublicPath($original);
        }

        $base = 'https://speeda.ca/blogs/best-driving-schools-in-ottawa';
        $this->assertStringContainsString("<loc>{$base}</loc>", $xml);
        $this->assertStringContainsString("<loc>{$base}?lang=ar</loc>", $xml);
        $this->assertStringContainsString("<loc>{$base}?lang=fr</loc>", $xml);
        $this->assertStringNotContainsString("{$base}?lang=en", $xml);
        $this->assertSame(3, substr_count($xml, 'hreflang="fr" href="' . $base . '?lang=fr"'));
    }
}
