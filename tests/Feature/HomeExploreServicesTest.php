<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Explore Services on the home page shows exactly what the provider filter offers. */
class HomeExploreServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $section = $this->category('Services', 'services-section', null, ['is_section' => true]);
        $this->category('Others', 'others-child', $section, ['sort_order' => 1, 'name_ar' => 'أخرى']);
        $this->category('Moving Services', 'moving-services', $section, ['name_ar' => 'خدمات النقل']);
        $this->category('Drone Filming', 'drone-filming', $section, ['icon' => 'fas fa-plane']);
        $this->category('Closed Service', 'closed-service', $section, ['is_active' => false]);
        $repair = $this->category('Home Repair & Maintenance', 'home-repair-maintenance', $section);
        $this->category('Electrical Services', 'electrical-services', $repair);
    }

    public function test_cards_and_home_search_match_the_provider_filter(): void
    {
        $home = $this->get(route('home'))->assertOk()->getContent();
        $listing = $this->get(route('service-providers.index'))->assertOk()->getContent();
        $filter = $this->filterOptions($listing, 'id="categoryFilter"');

        $this->assertSame([
            'drone-filming' => 'Drone Filming',
            'moving-services' => 'Moving Services',
            'renovation-and-construction' => 'Renovation and Construction',
            'others-child' => 'Others',
        ], $filter);
        $this->assertSame($filter, $this->filterOptions($home, 'name="category"'));
        $this->assertSame($filter, $this->cards($home));

        foreach (array_keys($filter) as $slug) {
            $this->get(route('service-providers.index', ['category' => $slug]))->assertOk();
        }
    }

    public function test_others_stays_last_in_arabic(): void
    {
        $home = $this->get(route('home', ['lang' => 'ar']))->assertOk()->getContent();

        $this->assertSame('others-child', array_key_last($this->cards($home)));
    }

    public function test_a_category_without_a_drawing_shows_the_admin_icon(): void
    {
        $home = $this->get(route('home'))->assertOk()->getContent();

        $this->assertSame(3, substr_count($home, 'class="service-icon"'));
        $this->assertStringContainsString('<i class="fas fa-plane"', $home);
    }

    private function category(string $name, string $slug, ?Category $parent, array $extra = []): Category
    {
        return Category::factory()->create($extra + [
            'name' => $name, 'name_en' => $name, 'slug' => $slug,
            'parent_id' => $parent?->id, 'is_section' => false, 'is_active' => true,
        ]);
    }

    /** @return array<string, string> slug => name */
    private function filterOptions(string $html, string $selectAttribute): array
    {
        $this->assertSame(1, preg_match('/<select[^>]*'.preg_quote($selectAttribute, '/').'.*?<\/select>/s', $html, $select));
        preg_match_all('/<option value="([^"]+)"[^>]*>(.*?)<\/option>/s', $select[0], $found);

        return $this->pairs($found[1], $found[2]);
    }

    /** @return array<string, string> slug => name */
    private function cards(string $html): array
    {
        preg_match_all('/<a href="([^"]+)" class="home-category-card.*?<h3[^>]*>(.*?)<\/h3>/s', $html, $found);

        // The slug ends the link in both forms: /services/{slug} and ?category={slug}.
        return $this->pairs(preg_replace('~^.*(/|category=)~', '', $found[1]), $found[2]);
    }

    private function pairs(array $slugs, array $names): array
    {
        return array_combine($slugs, array_map(fn ($name) => trim(html_entity_decode($name)), $names));
    }
}
