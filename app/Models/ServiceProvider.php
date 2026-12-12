<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\MediaCollections\File;
use Spatie\Image\Enums\Fit;

/**
 * NOTE ON DELETES
 * ---------------
 * The service_providers table carries a `deleted_at` column, but this model
 * deliberately does NOT use SoftDeletes, so delete() is permanent.
 *
 * That is intentional: `whatsapp_number` has a UNIQUE constraint, and retaining
 * soft-deleted rows would block a provider from ever re-registering with the
 * same number. AdminProviderController::destroy() therefore also cleans the
 * media/files off disk, and the UI states that the action cannot be undone.
 *
 * Do not add the SoftDeletes trait without first making whatsapp_number unique
 * only across non-trashed rows. The `deleted_at` column is currently unused
 * (0 rows populated) and is a candidate for removal.
 */
class ServiceProvider extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    /**
     * Most images a provider's gallery may hold. Enforced on every path that
     * adds to it: the AJAX gallery widget, the profile form and the admin edit.
     */
    public const MAX_GALLERY_IMAGES = 4;

    /** The bio every new provider starts with; it does not count as written. */
    public const PLACEHOLDER_BIO = 'Service provider profile. Please complete your details.';

    /**
     * The three things that make a profile 100% complete: a profile photo,
     * years of experience and a description. The same three gate offer
     * submission, so the progress bar and the offer flow can never disagree.
     *
     * @return array{photo: bool, experience: bool, bio: bool}
     */
    public function profileCompletionChecklist(): array
    {
        $bio = trim((string) $this->bio);

        return [
            'photo' => filled($this->profile_image) && Storage::disk('public')->exists($this->profile_image),
            // 0 is a real answer (a newcomer), only an empty field is missing.
            'experience' => $this->experience_years !== null && $this->experience_years !== '',
            'bio' => $bio !== '' && $bio !== self::PLACEHOLDER_BIO,
        ];
    }

    /**
     * The checklist as SQL conditions (true when the item is done), for admin
     * counts and filters over many providers. The photo condition cannot see
     * the disk, so a row whose file has gone missing still counts as having one
     * here while its stored percent (computed by the model) does not.
     *
     * @return array{photo: string, experience: string, bio: string}
     */
    public static function completionItemSql(string $table = 'service_providers'): array
    {
        $placeholder = str_replace("'", "''", self::PLACEHOLDER_BIO);

        return [
            'photo' => "({$table}.profile_image IS NOT NULL AND {$table}.profile_image <> '')",
            'experience' => "({$table}.experience_years IS NOT NULL)",
            'bio' => "({$table}.bio IS NOT NULL AND TRIM({$table}.bio) <> '' AND TRIM({$table}.bio) <> '{$placeholder}')",
        ];
    }

    /** 0, 33, 67 or 100 — each checklist item is worth a third. */
    public function profileCompletionPercent(): int
    {
        $checks = $this->profileCompletionChecklist();

        return (int) round(100 * count(array_filter($checks)) / count($checks));
    }

    /** Labels of the checklist items still missing, also checked on offer POST. */
    public function missingOfferProfileFields(): array
    {
        $labels = [
            'photo' => __('offer_submission.profile_photo'),
            'experience' => __('offer_submission.experience'),
            'bio' => __('offer_submission.description'),
        ];

        return array_values(array_intersect_key($labels, array_filter($this->profileCompletionChecklist(), fn ($done) => ! $done)));
    }

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'category_id',
        'location_id',
        'company_name',
        'bio',
        'address',
        'experience_years',
        'hourly_rate',
        'emergency_available',
        'available_weekends',
        'available_evenings',
        'response_time_hours',
        'languages',
        'specializations',
        'services_offered',
        'availability_schedule',
        'profile_image',
        'profile_completion_percent',
        'profile_completion_popup_shown_at',
        'business_license',
        'business_type',
        'is_active',
        'is_certified',
        'certification',
        'phone',
        'whatsapp_number',
        'views',
        'rating',
        'calculated_rating',
        'endorsement_count',
        'first_review_received_email_sent_at',
        'fifth_review_received_email_sent_at',
    ];

    /**
     * The /pro/{slug} link is set once, at creation, and never follows later
     * name changes, so shared links keep working.
     */
    protected static function booted(): void
    {
        static::creating(function (self $provider) {
            if (blank($provider->slug)) {
                $provider->slug = static::uniqueSlug($provider->company_name ?: $provider->user?->name);
            }
        });

        // Names with no Latin letters give no slug; the id is only known now.
        static::created(function (self $provider) {
            if ($provider->slug === null) {
                $provider->slug = static::uniqueSlug("provider-{$provider->id}");
                $provider->saveQuietly();
            }
        });

        // An admin may change the link; the old one keeps redirecting.
        static::updated(function (self $provider) {
            if ($provider->wasChanged('slug')) {
                SlugRedirect::remember(SlugRedirect::PROVIDER, $provider->getOriginal('slug'), $provider->slug, $provider->id);
            }
        });
    }

    /**
     * A URL slug from the Latin part of the name (Arabic letters are dropped,
     * not transliterated), suffixed -2, -3... until unique; null when nothing
     * is left.
     */
    public static function uniqueSlug(?string $name, ?int $ignoreId = null): ?string
    {
        $base = Str::limit(Str::slug(preg_replace('/\p{Arabic}+/u', ' ', (string) $name)), 80, '');
        $base = rtrim($base, '-');
        if ($base === '') {
            return null;
        }

        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /**
     * The attributes that should be cast.
     *
     * Note: photo_uploaded_by_admin_at, photo_consent_admin_id and
     * photo_consent_proof_path are deliberately absent from $fillable above.
     * They record who uploaded the current photo and when, so they are only
     * ever set through forceFill() in the dedicated methods below
     * (recordAdminPhotoUpload, clearAdminPhotoConsent) — never through a
     * generic update() call.
     */
    protected $casts = [
        'emergency_available' => 'boolean',
        'available_weekends' => 'boolean',
        'available_evenings' => 'boolean',
        'is_active' => 'boolean',
        'is_certified' => 'boolean',
        'experience_years' => 'integer',
        'hourly_rate' => 'decimal:2',
        'response_time_hours' => 'integer',
        'views' => 'integer',
        'profile_completion_percent' => 'integer',
        'profile_completion_popup_shown_at' => 'datetime',
        'first_review_received_email_sent_at' => 'datetime',
        'fifth_review_received_email_sent_at' => 'datetime',
        'photo_uploaded_by_admin_at' => 'datetime',
        'languages' => 'array',
        'specializations' => 'array',
        'services_offered' => 'array',
        'availability_schedule' => 'array',
        'portfolio_images' => 'array',
        'portfolio_videos' => 'array',
        'calculated_rating' => 'decimal:2',
    ];

    protected $appends = [
        'localized_company_name',
        'localized_bio',
        'localized_address',
        'translated_name',
    ];

    public function getLocalizedCompanyNameAttribute(): string
    {
        return $this->getLocalizedColumn('company_name') ?? '';
    }

    public function getLocalizedBioAttribute(): string
    {
        $bio = $this->getLocalizedColumn('bio') ?? '';

        // The English text saved at signup is a placeholder, not a description.
        // Some providers typed their own text after it instead of replacing
        // it, so it is removed wherever it is, leaving only their words.
        return trim(str_replace(self::PLACEHOLDER_BIO, '', $bio));
    }

    public function getLocalizedAddressAttribute(): string
    {
        return $this->getLocalizedColumn('address') ?? '';
    }

    public function getTranslatedNameAttribute(): string
    {
        return $this->localized_company_name;
    }

    public function getLocalizedColumn(string $column): ?string
    {
        $locale = app()->getLocale();
        
        // 1. Try the requested locale's specific column
        $localeColumn = $column . '_' . $locale;
        if (isset($this->attributes[$localeColumn]) && !empty(trim((string)$this->attributes[$localeColumn]))) {
            return $this->attributes[$localeColumn];
        }

        // 2. Try the base column
        $baseValue = $this->$column ?? null;
        if (!empty(trim((string) $baseValue))) {
            return $baseValue;
        }

        // 3. Try other languages as fallbacks
        $fallbackChain = ['en', 'ar', 'fr'];
        foreach ($fallbackChain as $lang) {
            if ($lang === $locale) continue;
            
            $fallbackColumn = $column . '_' . $lang;
            if (isset($this->attributes[$fallbackColumn]) && !empty(trim((string)$this->attributes[$fallbackColumn]))) {
                return $this->attributes[$fallbackColumn];
            }
        }

        return null;
    }

    /**
     * Gallery media collection for provider images.
     * - Dynamic image count
     * - Only JPEG/PNG/WebP
     * - Stored in the `public` disk
     */
    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('gallery')
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/jpg', 'image/png', 'image/webp'])
            ->acceptsFile(function (File $file) {
                // Backend defense in depth: max 10MB
                return $file->size <= 10 * 1024 * 1024;
            });
    }

    /**
     * Synchronous conversions, available immediately after upload:
     * - Resize + optimize
     * - Convert to WebP
     * - Generate a thumbnail for the responsive gallery grid
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this
            ->addMediaConversion('gallery_thumb')
            ->performOnCollections('gallery')
            ->nonQueued()
            ->width(600)
            ->height(600)
            ->fit(Fit::Crop, 600, 600)
            ->quality(80)
            ->format('webp');

        $this
            ->addMediaConversion('gallery_large')
            ->performOnCollections('gallery')
            ->nonQueued()
            ->width(1200)
            ->height(1200)
            ->fit(Fit::Crop, 1200, 1200)
            ->quality(85)
            ->format('webp');
    }

    /**
     * Provide a virtual "business_name" attribute that maps to company_name.
     */
    protected function businessName(): Attribute
    {
        return Attribute::make(
            get: fn($value, array $attributes) => $value ?? $attributes['company_name'] ?? null,
            set: fn($value) => ['company_name' => $value]
        );
    }

    /**
     * Get the user that owns the service provider profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The admin who uploaded the currently-set admin photo, if any.
     */
    public function photoConsentAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'photo_consent_admin_id');
    }

    /**
     * Whether the current profile photo was placed by an admin rather than by
     * the provider themselves. False once the provider uploads their own
     * photo, since that clears these columns entirely.
     */
    public function photoWasUploadedByAdmin(): bool
    {
        return $this->photo_uploaded_by_admin_at !== null;
    }

    /**
     * Whether there is a consent-proof image on file for the current
     * admin-uploaded photo (e.g. a screenshot of the provider agreeing over
     * WhatsApp). Purely evidence to show the provider and the admin — nothing
     * reads this to decide whether the photo itself is allowed to be shown.
     */
    public function hasPhotoConsentProof(): bool
    {
        return $this->photo_consent_proof_path !== null;
    }

    /**
     * Record that an admin uploaded the current photo, with an optional proof
     * image. Takes effect immediately — nothing about the photo update waits
     * on the provider; the proof is there for them to see, not to act on.
     */
    public function recordAdminPhotoUpload(int $adminId, ?string $proofPath = null): void
    {
        $this->forceFill([
            'photo_uploaded_by_admin_at' => now(),
            'photo_consent_admin_id' => $adminId,
            'photo_consent_proof_path' => $proofPath,
        ])->save();
    }

    /**
     * Clear the admin-photo trail when the CURRENT photo stops being the
     * admin's: the provider replaces it with one of their own. Whatever proof
     * existed applied to a photo that no longer exists, so it is deleted too.
     */
    public function clearAdminPhotoConsent(): void
    {
        if (!$this->photoWasUploadedByAdmin()) {
            return;
        }

        if ($this->photo_consent_proof_path && Storage::disk('public')->exists($this->photo_consent_proof_path)) {
            Storage::disk('public')->delete($this->photo_consent_proof_path);
        }

        $this->forceFill([
            'photo_uploaded_by_admin_at' => null,
            'photo_consent_admin_id' => null,
            'photo_consent_proof_path' => null,
        ])->save();
    }

    /**
     * Targeted admin notifications for this provider.
     */
    public function targetedAdminNotifications()
    {
        return $this->belongsToMany(AdminNotification::class, 'admin_notification_service_provider')
            ->withTimestamps();
    }

    /**
     * Get the service areas for the service provider.
     */
    public function serviceAreas(): HasMany
    {
        return $this->hasMany(ServiceArea::class);
    }

    /**
     * Get all locations where this provider offers services.
     */
    public function locations()
    {
        return $this->belongsToMany(Location::class, 'service_areas')
            ->withPivot(['radius_km', 'is_active'])
            ->withTimestamps();
    }

    /**
     * Get the primary location of the service provider.
     */
    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Get the IDs of the additional locations the provider has marked as available.
     *
     * @return array<int>
     */
    public function serviceAreaLocationIds(): array
    {
        $relation = $this->relationLoaded('serviceAreas')
            ? $this->serviceAreas
            : $this->serviceAreas()->get();

        return $relation
            ->where('is_active', true)
            ->pluck('location_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Scope: providers available in any of the given locations.
     *
     * A provider is "available" in a location when it is either their primary
     * registered location OR an active entry in their service_areas.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  array<int>  $locationIds
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAvailableInLocations($query, array $locationIds)
    {
        $locationIds = array_values(array_unique(array_map('intval', $locationIds)));

        if (empty($locationIds)) {
            return $query;
        }

        return $query->where(function ($q) use ($locationIds) {
            $q->whereIn('location_id', $locationIds)
                ->orWhereHas('serviceAreas', function ($sa) use ($locationIds) {
                    $sa->whereIn('location_id', $locationIds)
                        ->where('is_active', true);
                });
        });
    }

    /**
     * Get the category that the service provider belongs to.
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Legacy cleanup: profile() method removed
    // ServiceProviderProfile model no longer exists

    /**
     * Get all reviews for this service provider.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Get active reviews for this service provider.
     */
    public function activeReviews()
    {
        return $this->reviews()->where('is_active', true);
    }

    /**
     * Get all endorsements for this service provider.
     */
    public function endorsements(): HasMany
    {
        return $this->hasMany(Endorsement::class);
    }

    /**
     * Check if a user has endorsed this provider.
     */
    public function isEndorsedBy(?int $userId): bool
    {
        if (!$userId) {
            return false;
        }
        return $this->endorsements()->where('user_id', $userId)->exists();
    }

    /**
     * Check if the current user is the owner of this profile.
     */
    public function isOwner()
    {
        return auth()->check() && auth()->user()->id === $this->user_id;
    }

    /**
     * Whether this provider is the site's developer account (gets a special badge).
     */
    public function isSiteDeveloper(): bool
    {
        $ownerEmail = config('owner.email');

        return !empty($ownerEmail) && optional($this->user)->email === $ownerEmail;
    }

    /**
     * Get the formatted hourly rate.
     */
    // public function getFormattedHourlyRateAttribute(): string
    // {
    //     return $this->hourly_rate !== null
    //         ? '$'.number_format((float) $this->hourly_rate, 2).'/hr'
    //         : 'Not specified';
    // }

    /**
     * Get the URL for the profile image.
     */
    public function getProfileImageUrlAttribute(): string
    {
        if ($this->profile_image && Storage::disk('public')->exists($this->profile_image)) {
            return $this->normalizePublicUrl(Storage::url($this->profile_image));
        }

        return $this->default_image_url;
    }

    /**
     * Get a safe URL for the first gallery image when present.
     */
    public function getGalleryImageUrlAttribute(): ?string
    {
        $media = $this->getMedia('gallery')->first();

        if (!$media) {
            return null;
        }

        return $this->getMediaPublicUrl(
            $media,
            $media->hasGeneratedConversion('gallery_thumb') ? 'gallery_thumb' : null
        );
    }

    /**
     * Get the best image to display for cards/profile thumbnails.
     */
    public function getDisplayImageUrlAttribute(): string
    {
        return $this->profile_image_url;
    }

    /**
     * Get a safe local fallback image path.
     */
    public function getDefaultImageUrlAttribute(): string
    {
        return '/images/default-provider.jpg';
    }

    /**
     * Normalize app-generated URLs to same-origin relative paths for local disks.
     */
    private function normalizePublicUrl(string $url): string
    {
        if (!Str::startsWith($url, ['http://', 'https://'])) {
            return $url;
        }

        $parts = parse_url($url);
        if (!$parts || empty($parts['path'])) {
            return $url;
        }

        $normalized = $parts['path'];

        if (!empty($parts['query'])) {
            $normalized .= '?' . $parts['query'];
        }

        return $normalized;
    }

    /**
     * Resolve a media-library file to a safe same-origin public URL when it exists.
     */
    public function getMediaPublicUrl(?Media $media, ?string $conversionName = null): ?string
    {
        if (!$media) {
            return null;
        }

        if ($conversionName && ! $media->hasGeneratedConversion($conversionName)) {
            $conversionName = null;
        }
        $disk = $conversionName ? ($media->conversions_disk ?: $media->disk) : $media->disk;
        $relativePath = $media->getPathRelativeToRoot($conversionName ?? '');
        if (!Storage::disk($disk)->exists($relativePath)) {
            return $conversionName
                ? $this->getMediaPublicUrl($media)
                : $this->default_image_url;
        }

        return $this->normalizePublicUrl($media->getUrl($conversionName ?? ''));
    }

    /**
     * Get the formatted experience.
     */
    public function getFormattedExperienceAttribute(): string
    {
        if (!$this->experience_years) {
            return 'Not specified';
        }

        return $this->experience_years . ' year' . ($this->experience_years > 1 ? 's' : '') . ' experience';
    }

    /**
     * Get the formatted views count with K and M suffixes for large numbers.
     *
     * @return string Formatted views count (e.g., '1.5K' for 1500, '2.3M' for 2,300,000)
     */
    public function getFormattedViewsAttribute(): string
    {
        if ($this->views < 1000) {
            return (string) $this->views;
        } elseif ($this->views < 1000000) {
            return round($this->views / 1000, 1) . 'K';
        } else {
            return round($this->views / 1000000, 1) . 'M';
        }
    }

    /**
     * Increment the view count.
     */
    public function incrementViews(): void
    {
        $this->increment('views');
    }

    /**
     * Get the calculated rating from active reviews.
     * This ensures rating is always accurate even if stored value is stale.
     *
     * @return Attribute
     */
    protected function calculatedRating(): Attribute
    {
        return Attribute::make(
            get: function ($stored) {
                // Reviews already in memory are the freshest source and cost nothing.
                if ($this->relationLoaded('activeReviews')) {
                    $activeReviews = $this->activeReviews;

                    return $activeReviews->isEmpty() ? null : round($activeReviews->avg('rating'), 1);
                }

                // The column is kept in sync by ReviewObserver::recalculateRating().
                // Reading it avoids one reviews query per card on every listing
                // page (this accessor shadows the column of the same name).
                if (array_key_exists('calculated_rating', $this->attributes)) {
                    return (float) $stored > 0 ? round((float) $stored, 1) : null;
                }

                // Column not selected on this query: fall back to one lookup.
                $average = $this->activeReviews()->avg('rating');

                return $average ? round((float) $average, 1) : null;
            }
        );
    }

    /**
     * Recalculate and update the cached calculated_rating column.
     * Called automatically when reviews are created, updated, or deleted.
     *
     * PERFORMANCE: This replaces the live subquery with a cached value.
     *
     * @return void
     */
    public function recalculateRating(): void
    {
        $stats = Review::where('service_provider_id', $this->id)
            ->where('is_active', true)
            ->selectRaw('
                COUNT(*) as total_reviews,
                AVG(rating) as average_rating
            ')
            ->first();

        $calculatedRating = $stats->total_reviews > 0
            ? round($stats->average_rating, 2)
            : 0;

        // Update both rating columns for consistency
        $this->update([
            'rating' => $stats->total_reviews > 0 ? round($stats->average_rating, 1) : 0,
            'calculated_rating' => $calculatedRating,
        ]);
    }

    /**
     * Get the formatted rating display (e.g., "4.6" or "0.0" if no reviews).
     *
     * @return Attribute
     */
    protected function displayRating(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->calculated_rating ?? $this->rating ?? 0
        );
    }

    /**
     * Get the total count of approved reviews.
     *
     * @return Attribute
     */
    protected function totalReviewsCount(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->relationLoaded('activeReviews')) {
                    return $this->activeReviews->count();
                }
                return $this->activeReviews()->count();
            }
        );
    }

    /**
     * Get the service locations as a comma-separated string.
     */
    public function getServiceLocationsAttribute(): string
    {
        return $this->locations->pluck('city')->join(', ');
    }

    /**
     * Only providers that should appear on the public site.
     *
     * A profile is publicly visible when BOTH are true:
     *  - the owning user account is active (and not trashed), and
     *  - the profile itself has not been deactivated by an admin.
     *
     * Admins toggle the second flag from the provider management screen, which
     * lets a listing be pulled without disabling the owner's login.
     */
    public function scopePubliclyVisible($query)
    {
        return $query
            ->where('service_providers.is_active', true)
            ->whereHas('user', fn ($userQuery) => $userQuery->where('is_active', true));
    }

    /**
     * Get all bookings for this service provider.
     */
    /**
     * Get all email journey logs for this service provider.
     */
    public function providerEmailLogs(): HasMany
    {
        return $this->hasMany(ProviderEmailLog::class);
    }

    /* =====================================================================
     |  WHATSAPP
     |  Every WhatsApp button for this provider goes through these, so the
     |  profile, the listing and the offers all dial the same number.
     * ===================================================================== */

    /**
     * The number to chat on: the WhatsApp number, else the phone.
     */
    public function whatsappRawNumber(): ?string
    {
        return filled($this->whatsapp_number) ? $this->whatsapp_number : ($this->phone ?: null);
    }

    public function whatsappDigits(): ?string
    {
        return \App\Support\WhatsApp::digits($this->whatsappRawNumber());
    }

    public function whatsappDisplay(): ?string
    {
        return \App\Support\WhatsApp::display($this->whatsappRawNumber());
    }

    /**
     * The visitor's opening message: who they are writing to and where they
     * found them, with the profile link so the provider can see it too.
     */
    public function whatsappContactMessage(): string
    {
        return __('service_provider.whatsapp_message', [
            'business' => $this->localized_company_name ?: ($this->company_name ?: ($this->user?->name ?: config('app.name'))),
            'url' => route('service-providers.show', $this),
        ]);
    }

    public function whatsappContactUrl(): ?string
    {
        return \App\Support\WhatsApp::url($this->whatsappRawNumber(), $this->whatsappContactMessage());
    }

    /**
     * Admin-managed offers attributed to this provider.
     */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    /**
     * Offers a visitor may see right now, in the admin's display order.
     */
    public function liveOffers(): HasMany
    {
        return $this->hasMany(Offer::class)
            ->where('offers.is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhereDate('starts_at', '<=', now()->toDateString()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', now()->toDateString()))
            ->orderBy('sort_order')
            ->orderByDesc('id');
    }
}
