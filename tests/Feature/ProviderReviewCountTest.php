<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\ServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProviderReviewCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_recalculate_rating_sets_total_reviews(): void
    {
        $provider = ServiceProvider::factory()->create();
        Review::factory()->count(2)->create(['service_provider_id' => $provider->id, 'is_active' => true]);
        Review::factory()->create(['service_provider_id' => $provider->id, 'is_active' => false]);

        $provider->recalculateRating();

        $this->assertSame(2, $provider->fresh()->total_reviews);
    }

    public function test_backfill_migration_corrects_existing_counts(): void
    {
        [$a, $b, $c] = ServiceProvider::factory()->count(3)->create();
        Review::factory()->count(2)->create(['service_provider_id' => $a->id, 'is_active' => true]);
        Review::factory()->create(['service_provider_id' => $a->id, 'is_active' => false]);
        Review::factory()->count(2)->create(['service_provider_id' => $b->id, 'is_active' => false]);
        DB::table('service_providers')->update(['total_reviews' => 99]);

        (require database_path('migrations/2026_12_07_000002_backfill_provider_total_reviews.php'))->up();

        $this->assertSame(2, $a->fresh()->total_reviews);
        $this->assertSame(0, $b->fresh()->total_reviews);
        $this->assertSame(0, $c->fresh()->total_reviews);
    }
}
