<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An admin-written reply a provider can send to a community request.
 *
 * The provider never types text: they pick one of these. The chosen text is
 * copied into the reply, so a later edit here never changes what was sent.
 */
class CommunityRequestReplyTemplate extends Model
{
    use HasFactory;

    public const MAX_LENGTH = 1000;
    public const LOCALES = ['ar', 'en', 'fr'];

    protected $fillable = [
        'body_ar', 'body_en', 'body_fr', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** The reply in the reader's language, falling back to English then Arabic. */
    public function bodyFor(?string $locale): string
    {
        $locale = in_array($locale, self::LOCALES, true) ? $locale : 'en';

        foreach ([$locale, 'en', 'ar'] as $try) {
            $body = trim((string) $this->{"body_{$try}"});
            if ($body !== '') {
                return $body;
            }
        }

        return '';
    }

    public function getLocalizedBodyAttribute(): string
    {
        return $this->bodyFor(app()->getLocale());
    }
}
