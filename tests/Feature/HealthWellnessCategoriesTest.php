<?php

namespace Tests\Feature;

use App\Domain\SEO\Services\SitemapService;
use App\Models\Category;
use App\Models\Location;
use App\Models\ServiceProvider;
use App\Services\CategoryCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthWellnessCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dental_is_renamed_and_listed_first_and_can_be_rolled_back(): void
    {
        Category::query()->forceDelete();
        $section = Category::factory()->create(['name' => 'Personal', 'name_en' => 'Personal', 'slug' => 'personal-lifestyle-services', 'is_section' => true, 'parent_id' => null, 'is_active' => true]);
        $health = Category::factory()->create(['name' => 'Health & Wellness', 'name_en' => 'Health & Wellness', 'slug' => 'health-wellness', 'is_section' => false, 'parent_id' => $section->id, 'is_active' => true]);

        foreach (['massage-therapy' => 'Massage Therapy', 'fitness-trainers' => 'Fitness Trainers', 'dental-oral-care' => 'Dental & Oral Care'] as $slug => $name) {
            Category::factory()->create([
                'name' => $name, 'name_en' => $name, 'name_ar' => null, 'name_fr' => null, 'slug' => $slug,
                'is_section' => false, 'parent_id' => $health->id, 'is_active' => true,
                'sort_order' => $health->children()->count() + 1,
                'meta_title' => "$name | Professional Services",
            ]);
        }

        // The descriptions production has today.
        $old = [
            'description_en' => 'Professional Dental & Oral Care services in Laval, Montreal, Ottawa, Gatineau.',
            'description_ar' => 'خدمات احترافية لرعاية الأسنان والفم في لافال ومونتريال وأوتاوا وغاتينو.',
            'description_fr' => 'Services professionnels de soins dentaires et buccaux à Laval, Montréal, Ottawa et Gatineau.',
        ];
        Category::where('slug', 'dental-oral-care')->sole()->update($old);

        // Fills the 24-hour category cache, so the assertions below also prove it is cleared.
        $this->get(route('categories'))->assertSeeInOrder(['Health & Wellness', 'Massage Therapy', 'Fitness Trainers', 'Dental & Oral Care']);

        $migration = require database_path('migrations/2026_12_23_000001_rename_dental_to_dental_eye_care_physiotherapy.php');
        $migration->up();
        $this->travel(6)->minutes(); // the page itself is cached for 5 minutes

        $this->get(route('categories'))
            ->assertSeeInOrder(['Health & Wellness', 'Dental, Eye Care & Physiotherapy', 'Massage Therapy', 'Fitness Trainers'])
            ->assertDontSee('Dental & Oral Care');

        $dental = Category::where('slug', 'dental-oral-care')->sole();
        $this->assertSame('الأسنان والعيون والعلاج الطبيعي', $dental->name_ar);
        $this->assertSame('Soins dentaires, soins de la vue et physiothérapie', $dental->name_fr);
        $this->assertSame('Dental, Eye Care & Physiotherapy | Professional Services', $dental->meta_title);

        $this->assertSame('Professional Dental, Eye Care & Physiotherapy services in Laval, Montreal, Ottawa, Gatineau.', $dental->description_en);
        $this->assertSame('خدمات احترافية لرعاية الأسنان والعيون والعلاج الطبيعي في لافال ومونتريال وأوتاوا وغاتينو.', $dental->description_ar);
        $this->assertSame('Services professionnels de soins dentaires, soins de la vue et physiothérapie à Laval, Montréal, Ottawa et Gatineau.', $dental->description_fr);

        $migration->down();
        $this->assertSame($old, $dental->fresh()->only(array_keys($old)));
        $this->travel(6)->minutes();

        $this->get(route('categories'))->assertSeeInOrder(['Massage Therapy', 'Fitness Trainers', 'Dental & Oral Care']);
    }

    public function test_signup_offers_dental_eye_care_and_physiotherapy_separately(): void
    {
        Category::query()->forceDelete();
        $section = Category::factory()->create(['name' => 'Personal', 'name_en' => 'Personal', 'slug' => 'personal-lifestyle-services', 'is_section' => true, 'parent_id' => null, 'is_active' => true]);
        $health = Category::factory()->create(['name' => 'Health & Wellness', 'name_en' => 'Health & Wellness', 'slug' => 'health-wellness', 'is_section' => false, 'parent_id' => $section->id, 'is_active' => true]);
        $group = Category::factory()->create(['name' => 'Dental, Eye Care & Physiotherapy', 'name_en' => 'Dental, Eye Care & Physiotherapy', 'slug' => 'dental-oral-care', 'is_section' => false, 'parent_id' => $health->id, 'is_active' => true]);
        $dentist = ServiceProvider::factory()->create(['category_id' => $group->id, 'company_name' => 'Old Dentist', 'is_active' => true]);
        Location::firstOrCreate(['city' => 'Montreal'], ['is_active' => true, 'country' => 'Canada']);

        $names = fn () => app(CategoryCacheService::class)->getGroupedTerminalCategories()->get('Personal')->pluck('name_en')->all();
        $this->assertSame(['Dental, Eye Care & Physiotherapy'], $names()); // also fills the cache

        $migration = require database_path('migrations/2026_12_25_000001_split_dental_eye_care_physiotherapy_for_signup.php');
        $migration->up();

        $this->assertSame(['Dental Care', 'Eye Care', 'Physiotherapy'], $names());
        $this->get('/register')->assertOk()
            ->assertSeeInOrder(['Dental Care', 'Eye Care', 'Physiotherapy'])
            ->assertDontSee('Dental, Eye Care & Physiotherapy');

        $signup = fn (int $profession, string $email, string $mobile) => $this->post('/register', [
            'name' => 'Provider User', 'email' => $email, 'mobile' => $mobile, 'role' => 'service_provider',
            'profession' => (string) $profession, 'city' => 'Montreal', 'terms' => true,
            'password' => 'SecureReset123!', 'password_confirmation' => 'SecureReset123!',
        ]);
        $signup($group->id, 'group@example.com', '514-555-1234')->assertSessionHasErrors('profession');

        $eyeCare = Category::where('slug', 'eye-care')->sole();
        $signup($eyeCare->id, 'eye@example.com', '514-555-1235')->assertSessionHasNoErrors();
        $optician = ServiceProvider::where('category_id', $eyeCare->id)->sole();
        $optician->update(['company_name' => 'New Optician']);
        auth()->logout();

        // The public page keeps its name and link, and lists the old provider and the new one.
        $this->get(route('categories'))->assertSee('Dental, Eye Care & Physiotherapy')->assertDontSee('services/eye-care', false);
        $this->get('/services/dental-oral-care')->assertOk()->assertSee('Old Dentist')->assertSee('New Optician');
        $this->get('/services/eye-care')->assertOk()->assertSee('New Optician')->assertDontSee('Old Dentist');

        $path = public_path('sitemap.xml');
        $original = is_file($path) ? file_get_contents($path) : null;
        try {
            app(SitemapService::class)->generate('https://speeda.ca');
            $this->assertStringContainsString('/services/health-wellness</loc>', file_get_contents($path));
        } finally {
            $original === null ? @unlink($path) : file_put_contents($path, $original);
        }

        $migration->down();
        $this->assertSame([$group->id, $group->id], [$dentist->fresh()->category_id, $optician->fresh()->category_id]);
        $this->assertSame(['Dental, Eye Care & Physiotherapy'], $names());
    }
}
