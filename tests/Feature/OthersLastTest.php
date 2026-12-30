<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Services\Admin\WhatsappAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** "Others" is the last option of every category list, whatever its name sorts as. */
class OthersLastTest extends TestCase
{
    use RefreshDatabase;

    private Category $others;

    protected function setUp(): void
    {
        parent::setUp();

        Category::query()->forceDelete();
        // Sorted by name or by sort_order alone, Others would come first or in the middle.
        $this->others = $this->tree(['Others', 'أخرى', 'Autres'], ['Others', 'أخرى', 'Autres'], 1, 'others');
        $this->tree(['Automotive', 'السيارات', 'Automobile'], ['Car Wash', 'غسيل السيارات', 'Lavage auto'], 2);
        $this->tree(['Personal', 'الشخصية', 'Personnel'], ['Photographers', 'المصورون', 'Photographes'], 3);
    }

    private function tree(array $section, array $child, int $order, ?string $slug = null): Category
    {
        $names = fn (array $n) => ['name' => $n[0], 'name_en' => $n[0], 'name_ar' => $n[1], 'name_fr' => $n[2], 'is_active' => true, 'sort_order' => $order];
        $parent = Category::factory()->create($names($section) + ['is_section' => true, 'parent_id' => null, 'slug' => $slug ?? strtolower($section[0])]);

        return Category::factory()->create($names($child) + ['is_section' => false, 'parent_id' => $parent->id, 'slug' => $slug ? "$slug-child" : \Str::slug($child[0])]);
    }

    /** The values of a select (or of the signup list), in page order, without the empty one. */
    private function optionValues(string $html, string $xpath, string $attribute = 'value'): array
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $values = array_map(fn ($node) => $node->getAttribute($attribute), iterator_to_array((new \DOMXPath($dom))->query($xpath)));

        return array_values(array_filter($values));
    }

    #[DataProvider('locales')]
    public function test_public_lists(string $locale): void
    {
        $id = (string) $this->others->id;

        foreach ([
            '/' => ['//select[@name="category"]/option', 'value', $this->others->slug],
            '/services' => ['//select[@id="categoryFilter"]/option', 'value', $this->others->slug],
            '/blogs' => ['//select[option[@value="'.$id.'"]]/option', 'value', $id],
            '/register' => ['//*[@id="profession-options"]/div[@data-value]', 'data-value', $id],
        ] as $path => [$xpath, $attribute, $expected]) {
            $options = $this->optionValues($this->get("$path?lang=$locale")->assertOk()->getContent(), $xpath, $attribute);
            $this->assertCount(3, $options, "$path $locale");
            $this->assertSame($expected, end($options), "$path $locale");
        }

        // Signing up to submit an offer: Others once, and no second "Other" after it.
        $this->actingAs(User::factory()->create(['role' => 'client']));
        $options = $this->optionValues($this->get("/provider/register?lang=$locale")->assertOk()->getContent(), '//select[@id="profession"]/option');
        $this->assertCount(3, $options);
        $this->assertSame($id, end($options));
    }

    public static function locales(): array
    {
        return ['en' => ['en'], 'ar' => ['ar'], 'fr' => ['fr']];
    }

    public function test_admin_lists(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $id = (string) $this->others->id;
        $section = (string) $this->others->parent_id;
        $provider = ServiceProvider::factory()->create(['category_id' => $this->others->id]);

        foreach ([
            route('admin.providers.edit', $provider) => ['//select[@name="category_id"]/option', $id],
            route('admin.blog.posts.create') => ['//select[@name="category_id"]/option', $id],
            route('admin.categories') => ['//select[@name="section"]/option', $section],
            route('admin.categories.edit', Category::where('slug', 'car-wash')->sole()) => ['//select[@name="parent_id"]/option', $id],
        ] as $url => [$xpath, $expected]) {
            $options = $this->optionValues($this->get($url)->assertOk()->getContent(), $xpath);
            $this->assertGreaterThan(2, count($options), $url);
            $this->assertSame($expected, end($options), $url);
        }

        $this->assertSame('Others', app(WhatsappAnalyticsService::class)->filterOptions()['categories']->last()->name_en);
    }
}
