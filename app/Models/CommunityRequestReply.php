<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A provider's answer to a community request: one per provider per request,
 * public only once an admin approves it.
 */
class CommunityRequestReply extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED];

    public const MAX_LENGTH = 1000;

    protected $fillable = [
        'community_request_id', 'service_provider_id', 'body', 'status', 'rejection_reason',
        'reviewed_by', 'reviewed_at', 'customer_notified_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'customer_notified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        $invalidate = fn () => CommunityRequest::forgetAdminCounts();
        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public function communityRequest(): BelongsTo
    {
        return $this->belongsTo(CommunityRequest::class)->withTrashed();
    }

    public function serviceProvider(): BelongsTo
    {
        return $this->belongsTo(ServiceProvider::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
