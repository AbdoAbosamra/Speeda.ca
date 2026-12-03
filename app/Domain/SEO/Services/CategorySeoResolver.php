<?php

namespace App\Domain\SEO\Services;

use App\Models\Category;
use App\Models\CategorySeoSetting;
use App\Services\LocationClusterService;
use Illuminate\Support\Facades\App;

/**
 * Picks the SEO text a category page shows, field by field:
 *
 *   1. the city's own text (when the page is filtered to a city cluster),
 *   2. else the category's "all cities" text,
 *   3. else null, and the caller uses the automatic text.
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
     * @return array{seo_title: ?string, meta_description: ?string, h1: ?string, seo_content: ?string, city_has_own_text: bool}
     */
    public function resolve(Category $category, ?string $cityKey, ?string $locale = null): array
    {
        $locale = in_array($locale ??= App::getLocale(), CategorySeoSetting::LOCALES, true) ? $locale : 'en';

        $rows = $category->seoSettings()
            ->whereIn('location_key', array_values(array_filter([CategorySeoSetting::ALL_CITIES, $cityKey])))
            ->get()
            ->keyBy('location_key');

        $cityRow = $cityKey ? $rows->get($cityKey) : null;
        $allRow = $rows->get(CategorySeoSetting::ALL_CITIES);

        $resolved = ['city_has_own_text' => (bool) $cityRow?->hasAnyText()];
        foreach (CategorySeoSetting::FIELDS as $field) {
            $resolved[$field] = $cityRow?->value($field, $locale) ?? $allRow?->value($field, $locale);
        }

        return $resolved;
    }
}
