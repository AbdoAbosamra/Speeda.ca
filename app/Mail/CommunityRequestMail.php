<?php

namespace App\Mail;

use App\Models\CommunityRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/**
 * Every email about a community request, sent only when an admin presses a
 * button. Always carries a one-click opt-out.
 */
class CommunityRequestMail extends Mailable
{
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const REPLIES = 'replies';
    /** To providers: "a customer needs you". */
    public const PROVIDER = 'provider';

    /** @param  Collection<int, \App\Models\CommunityRequestReply>|null  $replies */
    public function __construct(
        public readonly string $type,
        public readonly CommunityRequest $item,
        public readonly string $unsubscribeUrl,
        public readonly ?Collection $replies = null,
        public readonly ?string $ownerUrl = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $count = $this->replies?->count() ?? 0;

        return new Envelope(
            subject: match ($this->type) {
                self::REPLIES => trans_choice('requests.mail_replies_subject', $count, ['count' => $count]),
                default => __("requests.mail_{$this->type}_subject", ['heading' => $this->item->heading()]),
            },
            using: [
                function (\Symfony\Component\Mime\Email $message) {
                    $headers = $message->getHeaders();
                    $headers->addTextHeader('List-Unsubscribe', '<' . $this->unsubscribeUrl . '>');
                    $headers->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
                },
            ],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.community.request');
    }
}
