<?php

namespace App\Models;

use App\Models\Concerns\SendsOnce;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One provider invited by email to one community request. */
class CommunityRequestNotification extends Model
{
    use SendsOnce;

    protected $fillable = ['community_request_id', 'user_id', 'status', 'error', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public function communityRequest(): BelongsTo
    {
        return $this->belongsTo(CommunityRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
