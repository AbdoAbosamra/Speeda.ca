<?php

namespace App\Models;

use App\Models\Concerns\SendsOnce;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per provider a broadcast was addressed to.
 *
 * This is the delivery ledger. It exists so that a send which is interrupted
 * (queue restart, deploy, mail server hiccup) can be resumed without guessing,
 * and so an admin can see exactly who received the email and who did not.
 */
class ProviderBroadcastRecipient extends Model
{
    use SendsOnce;

    protected $fillable = [
        'provider_broadcast_id',
        'service_provider_id',
        'email',
        'name',
        'status',
        'error',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(ProviderBroadcast::class, 'provider_broadcast_id');
    }

    public function serviceProvider(): BelongsTo
    {
        return $this->belongsTo(ServiceProvider::class);
    }
}
