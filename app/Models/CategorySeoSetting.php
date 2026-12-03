<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SEO text for one category page, for all cities ('all') or one city cluster
 * (e.g. 'cluster_ottawa'), in English, Arabic and French.
 */
class CategorySeoSetting extends Model
{
    public const ALL_CITIES = 'all';

    /** The four fields the admin edits, each stored once per language. */
    public const FIELDS = ['seo_title', 'meta_description', 'h1', 'seo_content'];

    public const LOCALES = ['en', 'ar', 'fr'];

    protected $guarded = ['id'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The trimmed value of one field in one language, or null when it is
     * empty or written in the wrong language (Arabic text in an English or
     * French field, or an Arabic field with no Arabic in it). The page then
     * falls back instead of showing one language on another's page.
     */
    public function value(string $field, string $locale): ?string
    {
        return \App\Support\LocaleText::orNull($this->getAttribute("{$field}_{$locale}"), $locale);
    }

    /** True when at least one field has text in at least one language. */
    public function hasAnyText(): bool
    {
        foreach (self::FIELDS as $field) {
            foreach (self::LOCALES as $locale) {
                if ($this->value($field, $locale) !== null) {
                    return true;
                }
            }
        }

        return false;
    }

    /** The database columns, e.g. seo_title_en … seo_content_fr. */
    public static function columns(): array
    {
        $columns = [];
        foreach (self::FIELDS as $field) {
            foreach (self::LOCALES as $locale) {
                $columns[] = "{$field}_{$locale}";
            }
        }

        return $columns;
    }
}
