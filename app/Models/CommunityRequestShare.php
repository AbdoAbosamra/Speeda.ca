<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A press of "Share on WhatsApp" or "Copy link" on a community request.
 * WhatsApp never tells us whether the message was really sent.
 */
class CommunityRequestShare extends Model
{
    public const UPDATED_AT = null;

    public const WHATSAPP = 'whatsapp';
    public const COPY = 'copy';
    public const CHANNELS = [self::WHATSAPP, self::COPY];

    protected $fillable = ['community_request_id', 'channel', 'session_hash', 'created_at'];
}
