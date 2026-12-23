<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BlogPostLocationsTest extends TestCase
{
    use RefreshDatabase;

    private function city(string $name): Location
    {
        return Location::factory()->create(['city' => $name, 'is_active' => true]);
    }

    private function form(Post $post, array $overrides = []): array
    {
        return array_merge($post->only([
            'title_en', 'title_ar', 'title_fr', 'slug', 'content_en', 'content_ar', 'content_fr',
            'excerpt_en', 'excerpt_ar', 'excerpt_fr', 'status',
        ]), array_fill_keys([
            'seo_title_en', 'seo_title_ar', 'seo_title_fr',
            'seo_description_en', 'seo_description_ar', 'seo_description_fr',
        ], ''), $overrides);
    }

    public function test_admin_saves_changes_and_clears_several_cities(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        [$montreal, $laval, $ottawa] = [$this->city('Montreal'), $this->city('Laval'), $this->city('Ottawa')];

        $this->post(route('admin.blog.posts.store'), $this->form(
            Post::factory()->make(['author_id' => null, 'category_id' => null]),
            ['location_ids' => [$montreal->id, $laval->id]]
        ))->assertSessionHasNoErrors()->assertRedirect();

        $post = Post::sole();
        $this->assertEqualsCanonicalizing([$montreal->id, $laval->id], $post->locations->modelKeys());

        $html = $this->get(route('admin.blog.posts.edit', $post))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/value="' . $laval->id . '"\s+checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="' . $ottawa->id . '"\s+checked/', $html);

        $this->put(route('admin.blog.posts.update', $post), $this->form($post, ['location_ids' => [$ottawa->id]]))
            ->assertSessionHasNoErrors();
        $this->assertSame([$ottawa->id], $post->fresh()->locations->modelKeys());

        $this->put(route('admin.blog.posts.update', $post), $this->form($post))->assertSessionHasNoErrors();
        $this->assertCount(0, $post->fresh()->locations);
    }

    public function test_unknown_city_is_rejected_and_saved_cities_stay(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $city = $this->city('Laval');
        $post = Post::factory()->create();
        $post->locations()->attach($city);

        $this->put(route('admin.blog.posts.update', $post), $this->form($post, ['location_ids' => [999999]]))
            ->assertSessionHasErrors('location_ids.0');
        $this->assertSame([$city->id], $post->fresh()->locations->modelKeys());
    }

    public function test_post_is_found_under_each_of_its_cities_only(): void
    {
        [$montreal, $laval, $ottawa] = [$this->city('Montreal'), $this->city('Laval'), $this->city('Ottawa')];
        $post = Post::factory()->published()->create();
        $post->locations()->attach([$montreal->id, $laval->id]);

        foreach ([$montreal, $laval] as $city) {
            $listed = $this->get(route('blogs.index', ['location_id' => $city->id]))->assertOk()->viewData('posts');
            $this->assertSame([$post->id], $listed->modelKeys());
        }

        $this->assertCount(0, $this->get(route('blogs.index', ['location_id' => $ottawa->id]))->viewData('posts'));

        $this->get(route('blogs.index'))
            ->assertSee($laval->localized_name . ' – ' . $montreal->localized_name);
    }

    public function test_migration_keeps_the_city_each_post_already_had(): void
    {
        $city = $this->city('Laval');
        $post = Post::factory()->create();
        $global = Post::factory()->create();
        DB::table('posts')->where('id', $post->id)->update(['location_id' => $city->id]);

        Schema::drop('location_post');
        (require database_path('migrations/2026_12_23_000003_create_location_post_table.php'))->up();

        $this->assertSame([$city->id], $post->locations()->get()->modelKeys());
        $this->assertCount(0, $global->locations()->get());
    }
}
