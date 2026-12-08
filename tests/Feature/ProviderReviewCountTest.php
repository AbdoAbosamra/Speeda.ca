<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\ServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
