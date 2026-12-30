<?php

namespace Database\Factories;

use App\Models\CommunityRequest;
use App\Models\CommunityRequestReply;
use App\Models\ServiceProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommunityRequestReplyFactory extends Factory
{
    protected $model = CommunityRequestReply::class;

    public function definition(): array
    {
        return [
            'community_request_id' => CommunityRequest::factory()->approved(),
            'service_provider_id' => ServiceProvider::factory(),
            'body' => 'I can come tomorrow morning and fix it.',
            'status' => CommunityRequestReply::STATUS_APPROVED,
            'reviewed_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => CommunityRequestReply::STATUS_APPROVED, 'reviewed_at' => now()]);
    }
}
