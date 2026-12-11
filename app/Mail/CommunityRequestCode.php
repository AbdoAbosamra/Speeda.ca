<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The 6-digit code that confirms the email behind a community request. */
class CommunityRequestCode extends Mailable
{
    public function __construct(public readonly string $code)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('requests.mail_code_subject', ['code' => $this->code]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.community.code');
    }
}
