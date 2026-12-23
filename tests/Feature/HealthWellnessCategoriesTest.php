<?php

namespace Tests\Feature;

use App\Models\Category;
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
}
