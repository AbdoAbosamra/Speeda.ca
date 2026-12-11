<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommunityRequestFactory extends Factory
{
    protected $model = CommunityRequest::class;

    public function definition(): array
    {
        return [
            'author_name' => 'Sara Nasser',
            'email' => fake()->unique()->safeEmail(),
            'locale' => 'en',
            'category_id' => Category::factory(),
            'location_id' => Location::factory(),
            'body' => 'My kitchen sink is leaking and I need somebody this week.',
            'status' => CommunityRequest::STATUS_PENDING,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => CommunityRequest::STATUS_APPROVED,
            'reviewed_at' => now(),
            'closes_at' => now()->addDays(CommunityRequest::OPEN_DAYS),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => CommunityRequest::STATUS_CLOSED,
            'reviewed_at' => now()->subDays(31),
            'closes_at' => now()->subDay(),
            'closed_at' => now()->subDay(),
            'closed_by' => 'auto',
        ]);
    }
}
