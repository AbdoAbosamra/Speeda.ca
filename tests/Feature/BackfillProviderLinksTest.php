<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Repairs rows the old release writes between `migrate` and the cutover. */
class BackfillProviderLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_fills_null_slugs_and_leaves_existing_ones(): void
    {
        $kept = ServiceProvider::factory()->create(['company_name' => 'Omran Car Dealers']);
        $named = ServiceProvider::factory()->create(['company_name' => 'Omran Car Dealers Two']);
        $arabic = ServiceProvider::factory()->create([
            'company_name' => 'عمران',
            'user_id' => User::factory()->create(['name' => 'محمد'])->id,
        ]);
        // What the old release leaves: no slug at all (query builder skips the model events).
        DB::table('service_providers')->whereIn('id', [$named->id, $arabic->id])->update(['slug' => null]);

        $this->artisan('providers:backfill-links')->assertSuccessful();

        $this->assertSame('omran-car-dealers', $kept->fresh()->slug);
        $this->assertSame('omran-car-dealers-two', $named->fresh()->slug);
        $this->assertSame("provider-{$arabic->id}", $arabic->fresh()->slug);
        $this->get(route('service-providers.show', $named->fresh()))->assertOk();
    }

    public function test_is_idempotent(): void
    {
        $provider = ServiceProvider::factory()->create(['company_name' => 'Omran']);
        DB::table('service_providers')->where('id', $provider->id)->update(['slug' => null]);

        $this->artisan('providers:backfill-links')->assertSuccessful();
        $before = DB::table('service_providers')->orderBy('id')->get()->toArray();
        $this->artisan('providers:backfill-links')->assertSuccessful();

        $this->assertEquals($before, DB::table('service_providers')->orderBy('id')->get()->toArray());
        $this->assertSame('omran', $provider->fresh()->slug);
    }

    public function test_recounts_stale_total_reviews(): void
    {
        $provider = ServiceProvider::factory()->create();
        Review::factory()->count(2)->create(['service_provider_id' => $provider->id, 'is_active' => true]);
        Review::factory()->create(['service_provider_id' => $provider->id, 'is_active' => false]);
        DB::table('service_providers')->update(['total_reviews' => 0]);

        $this->artisan('providers:backfill-links')->assertSuccessful();

        $this->assertSame(2, $provider->fresh()->total_reviews);
    }

    public function test_clears_cached_provider_seo_meta(): void
    {
        $provider = ServiceProvider::factory()->create();
        foreach (['ar', 'en', 'fr'] as $locale) {
            Cache::put("seo_meta_provider_{$provider->id}_{$locale}", 'stale', 3600);
        }

        $this->artisan('providers:backfill-links')->assertSuccessful();

        foreach (['ar', 'en', 'fr'] as $locale) {
            $this->assertFalse(Cache::has("seo_meta_provider_{$provider->id}_{$locale}"));
        }
    }
}
