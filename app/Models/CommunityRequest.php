<?php

namespace App\Models;

use App\Support\ContactText;
use App\Support\MergedCategoryFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * A customer's public request for a service. Nothing is public until an admin
 * approves it. Only an approved request can become closed, so "closed" always
 * means "reviewed, public, no more replies".
 */
class CommunityRequest extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CLOSED = 'closed';
    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CLOSED];

    /** Days a request takes replies after approval. */
    public const OPEN_DAYS = 30;
    /** Days an unanswered request stays up after closing. */
    public const UNANSWERED_DAYS = 90;
    /** Shorter requests and replies are not worth a Google result. */
    public const INDEX_MIN_LENGTH = 150;

    /** Names nobody may post under: they read as the site speaking. */
    private const RESERVED_NAMES = ['speeda', 'admin', 'سبيدا', 'أدمن', 'ادمن'];

    protected $fillable = [
        'user_id', 'author_name', 'email', 'locale', 'category_id', 'location_id', 'body', 'slug',
        'status', 'rejection_reason', 'reviewed_by', 'reviewed_at', 'customer_notified_at',
        'first_reply_at', 'closes_at', 'closed_at', 'closed_by',
    ];

    protected $hidden = ['email'];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'customer_notified_at' => 'datetime',
        'first_reply_at' => 'datetime',
        'closes_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Latin slug from the category and city, fixed for life: shared links
        // must survive a later rename.
        static::creating(function (self $request) {
            $category = $request->service();
            $request->slug = Str::limit(Str::slug(implode(' ', [
                $category?->name_en ?: $category?->name,
                $request->location?->city,
            ])), 150, '') ?: 'request';
        });

        $invalidate = fn () => static::forgetAdminCounts();
        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public static function forgetAdminCounts(): void
    {
        Cache::forget('admin_pending_requests');
        Cache::forget('admin_dash_action_center');
    }

    /* ---------- Routing: /requests/{id}-{slug} ---------- */

    public function getRouteKey(): string
    {
        return $this->id . '-' . $this->slug;
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->whereKey((int) $value)->first();
    }

    /* ---------- Relations ---------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(CommunityRequestReply::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(CommunityRequestShare::class);
    }

    /** What a visitor sees: approved, from a provider who is still listed. */
    public function publicReplies(): HasMany
    {
        return $this->replies()
            ->where('community_request_replies.status', CommunityRequestReply::STATUS_APPROVED)
            ->whereHas('serviceProvider', fn ($q) => $q->publiclyVisible());
    }

    /* ---------- Scopes ---------- */

    /** Adds replies_count, whatsapp_shares_count and copy_shares_count. */
    public function scopeWithActivityCounts(Builder $query): Builder
    {
        return $query->withCount([
            'replies',
            'shares as whatsapp_shares_count' => fn ($q) => $q->where('channel', CommunityRequestShare::WHATSAPP),
            'shares as copy_shares_count' => fn ($q) => $q->where('channel', CommunityRequestShare::COPY),
        ]);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /** Reviewed and on the site, minus the unanswered ones that aged out. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q
            ->where('status', self::STATUS_APPROVED)
            ->orWhere(fn ($closed) => $closed
                ->where('status', self::STATUS_CLOSED)
                ->where(fn ($w) => $w
                    ->where('closed_at', '>=', now()->subDays(self::UNANSWERED_DAYS))
                    ->orWhereHas('publicReplies'))));
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->where(fn ($q) => $q->whereNull('closes_at')->orWhere('closes_at', '>', now()));
    }

    /** Worth a Google result: a real question with a real answer. */
    public function scopeIndexable(Builder $query): Builder
    {
        // MySQL LENGTH() counts bytes (Arabic letters are two); SQLite has no CHAR_LENGTH.
        $length = $query->getConnection()->getDriverName() === 'sqlite' ? 'LENGTH' : 'CHAR_LENGTH';

        return $query->visible()
            ->whereRaw("{$length}(community_requests.body) >= ?", [self::INDEX_MIN_LENGTH])
            ->whereHas('publicReplies', fn ($q) => $q
                ->whereRaw("{$length}(community_request_replies.body) >= ?", [self::INDEX_MIN_LENGTH]));
    }

    /* ---------- Sharing ---------- */

    /** Opens WhatsApp with the message written; the visitor picks who gets it. */
    public function whatsappShareUrl(): string
    {
        return 'https://wa.me/?text=' . rawurlencode("*{$this->heading()}*\n{$this->excerpt(140)}\n\n" . route('requests.show', $this));
    }

    /* ---------- State ---------- */

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_APPROVED && ! $this->closes_at?->isPast();
    }

    public function isPublic(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_CLOSED], true);
    }

    /* ---------- What the public reads ---------- */

    public static function isReservedName(?string $name): bool
    {
        return Str::contains(preg_replace('/[^\p{L}]/u', '', mb_strtolower((string) $name)), self::RESERVED_NAMES);
    }

    /** "Ahmed Mohamed" → "Ahmed M."; anything unsuitable → a neutral "User". */
    public function publicName(): string
    {
        $name = trim((string) $this->author_name);

        if ($name === '' || self::isReservedName($name) || ContactText::containsContact($name)) {
            return __('requests.anonymous');
        }

        [$first, $second] = array_pad(preg_split('/\s+/u', $name, 3), 2, null);

        return $second ? $first . ' ' . mb_substr($second, 0, 1) . '.' : $first;
    }

    public function publicBody(): string
    {
        return ContactText::mask($this->body);
    }

    public function excerpt(int $length): string
    {
        return Str::limit(Str::squish($this->publicBody()), $length);
    }

    /** The service as the site lists it ("Renovation and Construction" stands for several). */
    public function service(): ?Category
    {
        return $this->category ? MergedCategoryFilters::optionFor($this->category) : null;
    }

    /** Every service whose providers this request is for: the chosen one and all its branches. */
    public function providerCategoryIds(): array
    {
        $members = MergedCategoryFilters::membersOf((string) $this->category->slug);

        return ($members->isEmpty() ? collect([$this->category]) : $members)
            ->flatMap(fn (Category $category) => $category->descendantAndSelfIds())->unique()->values()->all();
    }

    /** "Plumbing in Laval", in the reader's language. */
    public function heading(): string
    {
        return __('requests.heading', [
            'category' => $this->service()?->localized_name,
            'city' => $this->location?->localized_name,
        ]);
    }
}
