<?php

namespace App\Models;

use App\Notifications\Auth\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'profession',
        'role', // allow setting role during registration
        'is_active', // user account status
        'client_welcome_email_sent_at', // send-once guard: client welcome email
        'first_review_email_sent_at', // send-once guard: 1st approved review email
        'fifth_review_email_sent_at', // send-once guard: 5th approved review email
        'login_count', // number of successful logins
        'last_login_at', // timestamp of the most recent login
        'last_login_ip', // IP of the most recent login
        'last_seen_at', // presence heartbeat (updated on activity)
        'broadcast_opt_out_at', // unsubscribed from admin broadcast emails (CASL)
        'email_opt_out_at', // unsubscribed from ALL non-essential email
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'client_welcome_email_sent_at' => 'datetime',
            'first_review_email_sent_at' => 'datetime',
            'fifth_review_email_sent_at' => 'datetime',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'broadcast_opt_out_at' => 'datetime',
            'email_opt_out_at' => 'datetime',
            'google_linked_at' => 'datetime',
            'login_count' => 'integer',
        ];
    }

    // Legacy cleanup: ServiceProviderProfile relationship removed
    // Profile is now integrated into ServiceProvider model

    /**
     * A user may have one service provider record (if they registered as a provider).
     */
    public function serviceProvider()
    {
        return $this->hasOne(ServiceProvider::class, 'user_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'client_id');
    }

    /**
     * Providers saved/bookmarked by the user.
     * Uses a pivot table `saved_providers` (user_id, service_provider_id).
     */
    public function savedProviders()
    {
        return $this->belongsToMany(ServiceProvider::class, 'saved_providers', 'user_id', 'service_provider_id')
            ->withTimestamps();
    }

    /**
     * Endorsements made by this user.
     */
    public function endorsements()
    {
        return $this->hasMany(Endorsement::class);
    }

    /**
     * Admin notifications read by the user.
     */
    public function readAdminNotifications()
    {
        return $this->belongsToMany(AdminNotification::class, 'admin_notification_user')
            ->withPivot('read_at')
            ->withTimestamps();
    }

    /**
     * Reviews written by this user as a client.
     */
    public function reviews()
    {
        return $this->hasMany(Review::class, 'client_id');
    }

    /**
     * Comments posted by this user.
     */
    public function comments()
    {
        return $this->hasMany(Comment::class, 'user_id');
    }

    /**
     * Send a branded password reset notification.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    // Role management
    public function assignRole(string $role): void
    {
        if (!in_array($role, ['client', 'service_provider', 'admin'])) {
            throw new \InvalidArgumentException("Invalid role: {$role}");
        }

        $this->forceFill(['role' => $role]);
        $this->save();
    }

    /**
     * Whether this user has opted out of every non-essential email.
     *
     * Checked at SEND time, not only when a send is queued: someone who
     * unsubscribes while a batch is draining must not still be mailed.
     *
     * Transactional mail (password reset, email verification) intentionally
     * does not consult this — silencing it would lock the user out of their
     * own account, and it is not what an unsubscribe link promises to stop.
     */
    public function hasOptedOutOfEmail(): bool
    {
        return $this->email_opt_out_at !== null;
    }

    /**
     * Broadcasts are stopped by either the broadcast-only opt-out (the older,
     * narrower flag) or the global one.
     */
    public function hasOptedOutOfBroadcasts(): bool
    {
        return $this->broadcast_opt_out_at !== null || $this->hasOptedOutOfEmail();
    }

    /**
     * An account that can only be entered through Google: created by signing
     * in with Google and never given a password since.
     *
     * Used to explain a failed password login instead of repeating "these
     * credentials do not match", which is true but useless here.
     */
    public function isGoogleOnly(): bool
    {
        return $this->google_id !== null && blank($this->password);
    }

    /**
     * Offers this client saved. Favorites are a client-only feature.
     */
    public function favoriteOffers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Offer::class, 'offer_favorites')->withPivot('created_at');
    }

    public function isServiceProvider(): bool
    {
        return $this->role === 'service_provider';
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    public function isAdmin(): bool
    {
        // Consider user admin if role is 'admin' OR email is in admins config list
        if ($this->role === 'admin') {
            return true;
        }

        $admins = config('auth.admins', []);
        if ($this->email && in_array($this->email, $admins, true)) {
            return true;
        }

        return false;
    }

    /**
     * Check if user account is active
     */
    public function isActive(): bool
    {
        return $this->is_active ?? true; // Default to true if column doesn't exist
    }

    /** Minutes of inactivity after which a user is considered offline. */
    public const ONLINE_THRESHOLD_MINUTES = 5;

    /**
     * Whether the user is currently considered online (recent heartbeat).
     */
    public function isOnline(): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->gt(now()->subMinutes(self::ONLINE_THRESHOLD_MINUTES));
    }

    /**
     * Scope to users seen within the online threshold.
     */
    public function scopeOnline($query)
    {
        return $query->where('last_seen_at', '>', now()->subMinutes(self::ONLINE_THRESHOLD_MINUTES));
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    // Legacy cleanup: hasServiceProviderProfile() method removed
    // Use serviceProvider()->exists() instead
}
