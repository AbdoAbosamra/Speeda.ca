<?php

namespace App\Services;

use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestReply;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Support\MergedCategoryFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

    /** The customer's own page, without a login. Only they receive this link. */
    public function ownerUrl(CommunityRequest $request): string
    {
        return URL::temporarySignedRoute('requests.owner', now()->addDays(30), $request);
    }

    /** False when there is nothing open to close. */
    public function close(CommunityRequest $request): bool
    {
        return $this->markClosed(CommunityRequest::whereKey($request->id), 'customer') === 1;
    }

    public function closeExpired(): int
    {
        return $this->markClosed(CommunityRequest::where('closes_at', '<=', now()), 'auto');
    }

    private function markClosed(Builder $query, string $by): int
    {
        return $query->where('status', CommunityRequest::STATUS_APPROVED)
            ->update(['status' => CommunityRequest::STATUS_CLOSED, 'closed_at' => now(), 'closed_by' => $by]);
    }

    /** 12 months after it ended, a request keeps its text and loses its person. */
    public function anonymizeOld(): int
    {
        $old = now()->subMonths(12);

        return CommunityRequest::withTrashed()
            ->whereNotNull('email')
            ->where(fn ($q) => $q
                ->where('closed_at', '<', $old)
                ->orWhere('deleted_at', '<', $old)
                ->orWhere(fn ($w) => $w->where('status', CommunityRequest::STATUS_REJECTED)->where('reviewed_at', '<', $old)))
            ->update(['author_name' => null, 'email' => null, 'user_id' => null]);
    }

    /* ==================== Providers ==================== */

    /**
     * The services whose requests concern this one: itself, its branches, and
     * the main service above it, where customers post.
     */
    public function relatedCategoryIds(Category $category): array
    {
        $ids = $category->descendantAndSelfIds();
        for ($parent = $category, $level = 0; $parent && $level < 5; $parent = Category::find($parent->parent_id), $level++) {
            array_push($ids, $parent->id, ...MergedCategoryFilters::membersOf((string) $parent->slug)->pluck('id'));
        }

        return array_values(array_unique($ids));
    }

    /** Open requests in the provider's service and areas. */
    public function openFor(ServiceProvider $provider): Builder
    {
        return CommunityRequest::open()
            ->whereIn('category_id', $provider->category ? $this->relatedCategoryIds($provider->category) : [])
            ->whereIn('location_id', [$provider->location_id, ...$provider->serviceAreaLocationIds()])
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $provider->user_id));
    }

    /**
     * One reply per provider. Sending again edits it, and an edited reply is
     * hidden until an admin reads it again.
     */
    public function reply(CommunityRequest $request, ServiceProvider $provider, string $body): CommunityRequestReply
    {
        return DB::transaction(function () use ($request, $provider, $body) {
            // Locked: two taps at once must not create two replies.
            $locked = CommunityRequest::whereKey($request->id)->lockForUpdate()->first();
            if (! $locked?->isOpen()) {
                throw ValidationException::withMessages(['body' => __('requests.closed_text')]);
            }
            if ($locked->user_id && $locked->user_id === $provider->user_id) {
                throw ValidationException::withMessages(['body' => __('requests.reply_providers_only')]);
            }

            // Read after any approval still being saved, or it would publish this text.
            $reply = CommunityRequestReply::withTrashed()->lockForUpdate()->firstOrNew([
                'community_request_id' => $locked->id,
                'service_provider_id' => $provider->id,
            ]);
            if ($reply->trashed()) {
                throw ValidationException::withMessages(['body' => __('requests.reply_removed')]);
            }
            if ($reply->body === $body && $reply->status !== CommunityRequestReply::STATUS_REJECTED) {
                return $reply;
            }

            $reply->fill([
                'body' => $body,
                'status' => CommunityRequestReply::STATUS_PENDING,
                'rejection_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ])->save();

            return $reply;
        });
    }

    /** Providers to suggest on a request: same service and city, best first. */
    public function suggestedProviders(CommunityRequest $request, array $exceptIds, int $limit = 3): Collection
    {
        return ServiceProvider::publiclyVisible()
            ->with(['user', 'category', 'location'])
            ->withCount('activeReviews')
            ->whereIn('category_id', $request->providerCategoryIds())
            ->availableInLocations([$request->location_id])
            ->whereKeyNot($exceptIds)
            ->orderByDesc('calculated_rating')
            ->orderByDesc('profile_completion_percent')
            ->limit($limit)
            ->get();
    }

    /** The category × city page a request belongs to. */
    public function listingUrl(CommunityRequest $request): string
    {
        $clusters = app(LocationClusterService::class);
        $key = collect(array_keys($clusters->getPublicFilterClusters()))
            ->first(fn ($key) => in_array($request->location_id, $clusters->getClusterIdsByKey($key)));

        return route('service-providers.index', ['category' => $request->service()->slug, 'location' => $key ?? $request->location_id]);
    }
}
