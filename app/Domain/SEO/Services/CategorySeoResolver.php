<?php

namespace App\Domain\SEO\Services;

use App\Models\Category;
use App\Models\CategorySeoSetting;
use App\Services\LocationClusterService;
use Illuminate\Support\Facades\App;

/**
 * Picks the SEO text a category page shows, field by field: the text written
 * for that page, else null, and the caller uses the automatic text. A city
 * page never shows the "all cities" text: repeating it on every city would
 * make the pages duplicates of each other.
 *
 * Languages never mix: an empty Arabic field never shows the English one.
 */
class CategorySeoResolver
{
    public function __construct(private LocationClusterService $clusters) {}

    /**
     * The cities an admin can write SEO text for: the public location filter.
     *
     * @return array<string, string> cluster key => label
     */
    public function cities(): array
    {
        return $this->clusters->getPublicFilterClusters();
    }

    /** A valid city cluster key from the request's ?location=, or null. */
    public function cityKey(mixed $value): ?string
    {
        return is_string($value) && array_key_exists($value, $this->cities()) ? $value : null;
    }

    /**
     * @return array{seo_title: ?string, meta_description: ?string, h1: ?string, seo_content: ?string}
     */
    public function resolve(Category $category, ?string $cityKey, ?string $locale = null): array
    {
        $locale = in_array($locale ??= App::getLocale(), CategorySeoSetting::LOCALES, true) ? $locale : 'en';

        $row = $category->seoSettings()->where('location_key', $cityKey ?? CategorySeoSetting::ALL_CITIES)->first();

        $resolved = [];
        foreach (CategorySeoSetting::FIELDS as $field) {
            $resolved[$field] = $row?->value($field, $locale);
        }

        return $resolved;
    }
}
