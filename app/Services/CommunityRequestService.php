<?php

namespace App\Services;

use App\Models\CommunityRequest;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * What customers and providers do with a community request. Admin decisions
 * live in CommunityRequestReview.
 */
class CommunityRequestService
{
    /**
     * Store a request whose email is already confirmed. Always pending.
     *
     * @param  array{author_name?: ?string, email?: ?string, category_id: int, location_id: int, body: string, locale?: string}  $data
     */
    public function publish(array $data, ?User $user): CommunityRequest
    {
        return CommunityRequest::create([
            'user_id' => $user?->id,
            'author_name' => Str::limit(trim($user?->name ?? $data['author_name']), 60, ''),
            'email' => EmailCodeService::normalize($user?->email ?? $data['email']),
            'locale' => $data['locale'] ?? app()->getLocale(),
            'category_id' => $data['category_id'],
            'location_id' => $data['location_id'],
            'body' => $data['body'],
            'status' => CommunityRequest::STATUS_PENDING,
        ]);
    }
}
