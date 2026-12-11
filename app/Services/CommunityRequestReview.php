<?php

namespace App\Services;

use App\Jobs\SendCommunityRequestEmail;
use App\Mail\CommunityRequestMail;
use App\Models\AdminNotification;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestNotification;
use App\Models\CommunityRequestReply;
use App\Models\ProviderBroadcast;
use App\Models\User;
use App\Support\UnsubscribeLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * The admin side of community requests: decisions, then emails. A decision
 * never sends an email by itself; every email is a button of its own.
 */
class CommunityRequestReview
{
    public const APPROVE = 'approved';
    public const REJECT = 'rejected';

    /** Who to invite: providers of this service and city, or wider. */
    public const AUDIENCES = [
        'matching' => 'Same service and city',
        'all' => 'All providers',
        'incomplete' => 'Providers with incomplete profiles',
    ];

    public const SENT = 'sent';
    public const NOTHING = 'nothing';
    public const OPTED_OUT = 'opted_out';
    public const FAILED = 'failed';

    public function __construct(
        private CommunityRequestService $requests,
        private ProviderBroadcastService $broadcasts,
    ) {
    }

    /* ==================== Decisions ==================== */

    /** False when the request's state no longer allows this decision. */
    public function decideRequest(CommunityRequest $request, string $decision, User $admin, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($request, $decision, $admin, $reason) {
            $locked = CommunityRequest::whereKey($request->id)->lockForUpdate()->first();
            if (! $this->canDecide($locked, $decision) || $locked->status === CommunityRequest::STATUS_CLOSED) {
                return false;
            }

            $approved = $decision === self::APPROVE;

            return $locked->update([
                'status' => $decision,
                'rejection_reason' => $approved ? null : trim((string) $reason),
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                // A new decision is news the customer has not had yet.
                'customer_notified_at' => null,
                'closes_at' => $approved ? now()->addDays(CommunityRequest::OPEN_DAYS) : null,
            ]);
        });
    }

    /** @param  int|null  $seenAt  when the admin's page was opened: text edited since was never read */
    public function decideReply(CommunityRequestReply $reply, string $decision, User $admin, ?string $reason = null, ?int $seenAt = null): bool
    {
        $decided = DB::transaction(function () use ($reply, $decision, $admin, $reason, $seenAt) {
            $locked = CommunityRequestReply::whereKey($reply->id)->lockForUpdate()->first();
            if (! $this->canDecide($locked, $decision) || ($seenAt && $locked->updated_at->timestamp > $seenAt)) {
                return false;
            }

            $approved = $decision === self::APPROVE;
            $locked->update([
                'status' => $decision,
                'rejection_reason' => $approved ? null : trim((string) $reason),
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            if ($approved) {
                CommunityRequest::whereKey($locked->community_request_id)->whereNull('first_reply_at')->update(['first_reply_at' => now()]);
            }

            return true;
        });

        if ($decided) {
            $reply->refresh()->load(['communityRequest', 'serviceProvider']);
            AdminNotification::tell($reply->serviceProvider, $admin, fn (string $locale) => [
                __("requests.notify_reply_{$decision}_title", [], $locale),
                __("requests.notify_reply_{$decision}_message", [
                    'request' => $reply->communityRequest->excerpt(60),
                    'reason' => (string) $reply->rejection_reason,
                ], $locale),
            ]);
        }

        return $decided;
    }

    private function canDecide(CommunityRequest|CommunityRequestReply|null $item, string $decision): bool
    {
        return $item && in_array($decision, [self::APPROVE, self::REJECT], true) && $item->status !== $decision;
    }

    /* ==================== Emails to the customer ==================== */

    public function notifyDecision(CommunityRequest $request): string
    {
        return $this->mailCustomer($request, function (CommunityRequest $fresh) {
            if ($fresh->customer_notified_at || ! in_array($fresh->status, [self::APPROVE, self::REJECT], true)) {
                return null;
            }

            return [
                new CommunityRequestMail($fresh->status, $fresh, $this->unsubscribeUrl($fresh),
                    ownerUrl: $fresh->status === self::APPROVE ? $this->requests->ownerUrl($fresh) : null),
                fn () => $fresh->update(['customer_notified_at' => now()]),
            ];
        });
    }

    /** One email with every approved reply the customer has not been told about. */
    public function notifyReplies(CommunityRequest $request): string
    {
        return $this->mailCustomer($request, function (CommunityRequest $fresh) {
            $replies = $this->newReplies($fresh);
            if (! $fresh->isPublic() || $replies->isEmpty()) {
                return null;
            }

            return [
                new CommunityRequestMail(CommunityRequestMail::REPLIES, $fresh, $this->unsubscribeUrl($fresh), $replies, $this->requests->ownerUrl($fresh)),
                fn () => CommunityRequestReply::whereKey($replies->modelKeys())->update(['customer_notified_at' => now()]),
            ];
        });
    }

    /** @return Collection<int, CommunityRequestReply> */
    public function newReplies(CommunityRequest $request): Collection
    {
        return $request->publicReplies()->whereNull('customer_notified_at')->with('serviceProvider.user')->oldest('id')->get();
    }

    public function customerOptedOut(CommunityRequest $request): bool
    {
        $email = (string) $request->email;

        return $request->user?->hasOptedOutOfEmail()
            || User::where('email', $email)->whereNotNull('email_opt_out_at')->exists()
            || DB::table('community_email_suppressions')->where('email_hash', hash('sha256', $email))->exists();
    }

    /** @param  callable(CommunityRequest): ?array{0: CommunityRequestMail, 1: callable}  $prepare */
    private function mailCustomer(CommunityRequest $request, callable $prepare): string
    {
        // One at a time: a double click must not send two emails.
        return Cache::lock("community-mail:{$request->id}", 60)->get(function () use ($request, $prepare) {
            $fresh = CommunityRequest::with(['category', 'location', 'user'])->find($request->id);
            if (! $fresh?->email || ! ($prepared = $prepare($fresh))) {
                return self::NOTHING;
            }
            if ($this->customerOptedOut($fresh)) {
                return self::OPTED_OUT;
            }

            [$mail, $done] = $prepared;
            try {
                Mail::to($fresh->email)->locale($fresh->locale)->send($mail);
            } catch (\Throwable $e) {
                Log::error('[Community] Customer email failed', ['request_id' => $fresh->id, 'error' => $e->getMessage()]);

                return self::FAILED;
            }
            $done();

            return self::SENT;
        }) ?: self::NOTHING;
    }

    private function unsubscribeUrl(CommunityRequest $request): string
    {
        return $request->user
            ? UnsubscribeLink::for($request->user)
            : URL::signedRoute('requests.unsubscribe', ['hash' => hash('sha256', $request->email)]);
    }

    /* ==================== Emails to providers ==================== */

    /** Providers who can still be invited: not yet invited, not yet replied. */
    public function audienceQuery(CommunityRequest $request, string $audience): Builder
    {
        return $this->broadcasts
            ->recipientQuery($audience === 'incomplete' ? ProviderBroadcast::AUDIENCE_INCOMPLETE : ProviderBroadcast::AUDIENCE_ALL)
            ->when($audience === 'matching', fn ($q) => $q
                ->whereIn('category_id', $request->category->descendantAndSelfIds())
                ->availableInLocations([$request->location_id]))
            ->when($request->user_id, fn ($q, $id) => $q->where('user_id', '!=', $id))
            ->whereNotIn('user_id', CommunityRequestNotification::where('community_request_id', $request->id)->select('user_id'))
            ->whereNotIn('id', $request->replies()->withTrashed()->select('service_provider_id'));
    }

    /** @return int providers queued */
    public function inviteProviders(CommunityRequest $request, string $audience): int
    {
        if (! $request->isOpen() || ! isset(self::AUDIENCES[$audience])) {
            return 0;
        }

        $queued = 0;
        $now = now();
        foreach ($this->audienceQuery($request, $audience)->pluck('user_id')->unique()->chunk(500) as $userIds) {
            // Unique by (request, user): pressing twice cannot mail twice.
            $queued += CommunityRequestNotification::insertOrIgnore($userIds->map(fn ($id) => [
                'community_request_id' => $request->id,
                'user_id' => $id,
                'status' => CommunityRequestNotification::STATUS_PENDING,
                'created_at' => $now,
                'updated_at' => $now,
            ])->values()->all());

            CommunityRequestNotification::pending()
                ->where('community_request_id', $request->id)
                ->whereIn('user_id', $userIds)
                ->pluck('id')
                ->each(fn ($id) => SendCommunityRequestEmail::dispatch($id));
        }

        return $queued;
    }
}
