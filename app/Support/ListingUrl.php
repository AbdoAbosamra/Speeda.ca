<?php

namespace App\Support;

use App\Models\Category;
use App\Models\SlugRedirect;
use App\Services\LocationClusterService;

/**
 * Links of the provider list: /services, /services/{category} and
 * /services/{category}/{city}. Search, page, lang and any filter that has no
 * path form stay in the query string.
 */
final class ListingUrl
{
    /** The /services link for the old list parameters (category, location, search, page, lang...). */
    public static function fromQuery(array $query): string
    {
        $query = array_filter($query, fn ($value) => $value !== null && $value !== '' && $value !== []);

        $category = $query['category'] ?? null;
        if (is_string($category) || is_int($category)) {
            $category = (string) $category;
            $category = ctype_digit($category)
                ? (static::categorySlug($category) ?? $category)
                : (static::mergedKeyOf($category) ?? $category);
        }

        $city = null;
        if (is_string($category) && preg_match('/^[a-z0-9-]+$/', $category)) {
            unset($query['category']);
            $city = static::citySlug($query['location'] ?? null, ! empty($query['exact_location']));
            if ($city !== null) {
                unset($query['location']);
            }
        } else {
            $category = null;
        }

        return route('service-providers.index', array_filter(['category' => $category, 'city' => $city]) + $query);
    }

    /**
     * One link per language for a list link, plus x-default. The default
     * language is the plain link: ?lang=en would be a second copy of it.
     *
     * @return array<string, string>
     */
    public static function languageLinks(string $url): array
    {
        $links = [];
        foreach (array_keys(config('app.supported_locales', ['en' => [], 'ar' => [], 'fr' => []])) as $locale) {
            $links[$locale] = $locale === config('app.fallback_locale')
                ? $url
                : $url.(str_contains($url, '?') ? '&' : '?').'lang='.$locale;
        }

        return $links + ['x-default' => $url];
    }

    /**
     * The slug a category value lands on: a merged group key, an active
     * category's slug, or the new slug of a renamed one. Null when there is
     * no such page.
     */
    public static function categorySlug(string $value): ?string
    {
        if (MergedCategoryFilters::isMergedKey($value)) {
            return $value;
        }

        if ($merged = static::mergedKeyOf($value)) {
            return $merged;
        }

        $active = Category::where('is_active', true)
            ->when(ctype_digit($value), fn ($q) => $q->whereKey((int) $value), fn ($q) => $q->where('slug', $value))
            ->value('slug');
        if ($active !== null) {
            return $active;
        }

        $id = ctype_digit($value) ? null : SlugRedirect::target(SlugRedirect::CATEGORY, $value);

        return $id ? Category::where('is_active', true)->whereKey($id)->value('slug') : null;
    }

    /** Members of a merged group (and the retired construction-services) show as the group. */
    private static function mergedKeyOf(string $slug): ?string
    {
        foreach (MergedCategoryFilters::groups() as $key => $group) {
            if (in_array($slug, $group['slugs'], true)) {
                return $key;
            }
        }

        return null;
    }

    /** The city word for a location filter value (cluster key or location id), or null. */
    private static function citySlug(mixed $location, bool $exact): ?string
    {
        if (is_string($location) && ctype_digit($location) && ! $exact) {
            $location = app(LocationClusterService::class)->clusterKeyForLocation((int) $location);
        }

        return LocationClusterService::citySlug($location);
    }
}
