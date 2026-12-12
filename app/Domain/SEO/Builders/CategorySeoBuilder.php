<?php

namespace App\Domain\SEO\Builders;

use App\Domain\SEO\DTOs\SeoData;
use App\Domain\SEO\Services\CategorySeoResolver;
use App\Models\Category;
use App\Services\LocationClusterService;
use App\Support\ListingUrl;
use App\Support\MergedCategoryFilters;

class CategorySeoBuilder extends BaseSeoBuilder
{
    public function build(?object $category = null): SeoData
    {
        /** @var Category|null $category */
        if (!$category) {
            return $this->buildFallback();
        }

        $resolver = app(CategorySeoResolver::class);
        $cities = $resolver->cities();
        $cityKey = $resolver->cityKey(request()->query('location'));
        $seo = $resolver->resolve($category, $cityKey);

        // A city page is its own indexable page only when the admin wrote
        // text for that city. Otherwise it repeats the category page, so it
        // points search engines at the category page instead.
        $isCityPage = $cityKey !== null && $seo['city_has_own_text'];

        // Page 2 and later are canonical to themselves, so search engines
        // still reach the providers listed there.
        $page = (int) request()->query('page', 1);
        [$canonical, $hreflangs] = self::languageLinks(ListingUrl::fromQuery(array_filter([
            'category' => $category->slug,
            'location' => $isCityPage ? $cityKey : null,
            'page' => $page > 1 ? $page : null,
        ])));

        // Check if category has active providers to avoid thin content / soft 404 indexing
        $providers = \App\Models\ServiceProvider::publiclyVisible()
            ->whereIn('category_id', $category->providerCategoryIds());
        $locationIds = $isCityPage ? app(LocationClusterService::class)->getClusterIdsByKey($cityKey) : [];
        if ($isCityPage) {
            // availableInLocations([]) does not filter at all.
            $locationIds === [] ? $providers->whereRaw('1 = 0') : $providers->availableInLocations($locationIds);
        }
        $robots = $providers->exists() ? 'index, follow' : 'noindex, follow';

        $name = $category->translated_name;
        $title = $seo['seo_title']
            ?: self::automaticTitle($name, $cityKey ? ($cities[$cityKey] ?? null) : null).' | '.config('app.name');

        return new SeoData(
            title: $title,
            description: $seo['meta_description'] ?: self::automaticDescription($category),
            keywords: $name . ', ' . __('seo.category_keywords'),
            robots: $robots,
            canonical: $canonical,
            hreflangs: $hreflangs
        );
    }

    /**
     * The title used when the admin has not written one. "Cleaning Services"
     * stays as is; "Plumbing" becomes "Plumbing Services". With a city:
     * "Cleaning Services in Ottawa".
     */
    public static function automaticTitle(string $name, ?string $cityLabel = null): string
    {
        $title = mb_stripos($name, __('seo.services_word')) !== false
            ? $name
            : __('seo.category_title', ['name' => $name]);

        return $cityLabel ? __('seo.category_city_title', ['title' => $title, 'city' => $cityLabel]) : $title;
    }

    /** The meta description used when the admin has not written one. */
    public static function automaticDescription(Category $category): string
    {
        $description = trim(strip_tags($category->translated_description));

        return $description !== ''
            ? \Illuminate\Support\Str::limit($description, 160)
            : __('seo.category_description', ['name' => $category->translated_name]);
    }

    /**
     * Canonical and hreflang links for a list page. Each language version
     * (?lang=ar, ?lang=fr) is canonical to itself, so its own title and text
     * can be indexed instead of being folded into the default-language page.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private static function languageLinks(string $base): array
    {
        $withLang = fn (string $locale) => $base.(str_contains($base, '?') ? '&' : '?').'lang='.$locale;
        $locales = array_keys(config('app.supported_locales', ['en' => [], 'ar' => [], 'fr' => []]));
        $lang = request()->query('lang');

        $hreflangs = [];
        foreach ($locales as $locale) {
            $hreflangs[$locale] = $withLang($locale);
        }
        $hreflangs['x-default'] = $base;

        return [is_string($lang) && in_array($lang, $locales, true) ? $withLang($lang) : $base, $hreflangs];
    }

    /** A merged filter (e.g. renovation-and-construction) is one page of its own. */
    private function buildMergedGroup(string $key): SeoData
    {
        $group = MergedCategoryFilters::groups()[$key];
        $name = $group['name_'.app()->getLocale()] ?? $group['name'];
        $page = (int) request()->query('page', 1);
        [$canonical, $hreflangs] = self::languageLinks(ListingUrl::fromQuery(array_filter([
            'category' => $key,
            'page' => $page > 1 ? $page : null,
        ])));

        return new SeoData(
            title: self::automaticTitle($name).' | '.config('app.name'),
            description: __('seo.category_description', ['name' => $name]),
            canonical: $canonical,
            hreflangs: $hreflangs
        );
    }

    protected function buildFallback(): SeoData
    {
        $merged = request()->query('category');
        if (! request()->routeIs('categories') && is_string($merged) && MergedCategoryFilters::isMergedKey($merged)) {
            return $this->buildMergedGroup($merged);
        }

        // Two different pages share this fallback: the category grid and the
        // full provider list. Each gets its own title and route-built URLs.
        $route = request()->routeIs('categories') ? 'categories' : 'service-providers.index';
        $isCategories = $route === 'categories';

        $hreflangs = [];
        foreach (array_keys(config('app.supported_locales', ['en' => [], 'ar' => [], 'fr' => []])) as $locale) {
            $hreflangs[$locale] = route($route, ['lang' => $locale]);
        }

        return new SeoData(
            title: __($isCategories ? 'seo.categories_all' : 'seo.providers_all') . ' | ' . config('app.name'),
            description: __($isCategories ? 'seo.categories_description' : 'seo.providers_description'),
            canonical: route($route),
            hreflangs: $hreflangs
        );
    }
}
