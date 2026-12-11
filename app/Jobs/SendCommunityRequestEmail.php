<?php

namespace App\Jobs;

use App\Mail\CommunityRequestMail;
use App\Models\CommunityRequestNotification;
use App\Support\UnsubscribeLink;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Invites one provider to one request, at most once (same rules as a broadcast). */
class SendCommunityRequestEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 30];

    public function __construct(public readonly int $notificationId)
    {
    }

    public function handle(): void
    {
        $row = CommunityRequestNotification::with(['communityRequest.category', 'communityRequest.location', 'user.serviceProvider'])->find($this->notificationId);

        if ($row?->status === CommunityRequestNotification::STATUS_SENDING) {
            // An earlier attempt was cut off: the email may already be out.
            $row->closeInterruptedSend();

            return;
        }
        if ($row?->status !== CommunityRequestNotification::STATUS_PENDING) {
            return;
        }

        // Checked again now: the queue may have been waiting for hours.
        $item = $row->communityRequest;
        $user = $row->user;
        if (! $item?->isOpen()) {
            $row->markFailed('The request is no longer open.');

            return;
        }
        if (! $user?->is_active || ! $user->serviceProvider?->is_active || $user->hasOptedOutOfBroadcasts()) {
            $row->markFailed('The provider is inactive or unsubscribed.');

            return;
        }

        if (! $row->claimForSending()) {
            return;
        }

        // The request's own language if the provider speaks it, else theirs.
        $spoken = $user->serviceProvider->languageCodes();
        $locale = in_array($item->locale, $spoken, true) ? $item->locale : ($spoken[0] ?? $item->locale);

        try {
            Mail::to($user->email, $user->name)->locale($locale)
                ->send(new CommunityRequestMail(CommunityRequestMail::PROVIDER, $item, UnsubscribeLink::for($user)));
        } catch (Throwable $e) {
            if ($this->attempts() < $this->tries) {
                $row->releaseClaim();

                throw $e;
            }
            $row->markFailed($e->getMessage());

            return;
        }

        // Outside the try: already delivered, so it must never be sent again.
        $row->markSent();
    }

    public function failed(?Throwable $e): void
    {
        $row = CommunityRequestNotification::find($this->notificationId);

        match ($row?->status) {
            CommunityRequestNotification::STATUS_SENDING => $row->closeInterruptedSend(),
            CommunityRequestNotification::STATUS_PENDING => $row->markFailed($e?->getMessage() ?: 'Job failed.'),
            default => null,
        };
    }
}
