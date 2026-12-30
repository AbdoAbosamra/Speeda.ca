<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The sections added from the client's December 2026 home page mockup. */
class HomeAdditionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_language_shows_the_new_sections_without_a_missing_text(): void
    {
        foreach (['en', 'ar', 'fr'] as $locale) {
            $html = $this->get(route('home', ['lang' => $locale]))->assertOk()
                ->assertSee(__('home.requests_headline', [], $locale))
                ->assertSee(__('home.app_title', [], $locale))
                ->assertSee(__('home.how_it_works_title', [], $locale))
                ->assertSee(__('home.provider_step3', [], $locale))
                ->assertSee(route('requests.create'))
                ->assertSee(route('requests.index'))
                ->getContent();

            $this->assertDoesNotMatchRegularExpression('/>\s*(home|requests|general|offers)\.[a-z_0-9]+\s*</', $html, $locale);
        }
    }

    public function test_a_store_badge_is_a_link_only_once_its_address_is_set(): void
    {
        $this->get(route('home'))->assertSee(__('home.app_soon'))->assertDontSee('class="app-link"', false);

        config(['services.mobile_app' => ['app_store' => 'https://apps.apple.com/app/id1', 'google_play' => 'https://play.google.com/store/apps/details?id=x']]);
        $this->get(route('home'))->assertDontSee(__('home.app_soon'))
            ->assertSee('href="https://apps.apple.com/app/id1"', false)
            ->assertSee('href="https://play.google.com/store/apps/details?id=x"', false);
    }
}
