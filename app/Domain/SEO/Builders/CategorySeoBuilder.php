<?php

namespace App\Domain\SEO\Builders;

use App\Domain\SEO\DTOs\SeoData;
use App\Domain\SEO\Services\CategorySeoResolver;
use App\Domain\SEO\Services\CityPages;
use App\Models\Category;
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

        // A city page that is not a page of its own (see CityPages) points
        // search engines at the category page.
        $cityProviders = $cityKey !== null ? (app(CityPages::class)->own($category)[$cityKey] ?? null) : null;
        [$canonical, $hreflangs] = self::pageLinks($category->slug, $cityProviders !== null ? $cityKey : null);

        // Check if category has active providers to avoid thin content / soft 404 indexing
        $hasProviders = $cityProviders !== null
            ? $cityProviders > 0
            : \App\Models\ServiceProvider::publiclyVisible()->whereIn('category_id', $category->providerCategoryIds())->exists();
        $robots = $hasProviders ? 'index, follow' : 'noindex, follow';

        $name = $category->translated_name;
        $cityLabel = $cityKey ? ($cities[$cityKey] ?? null) : null;
        $title = $seo['seo_title'] ?: self::automaticTitle($name, $cityLabel).' | '.config('app.name');

        return new SeoData(
            title: $title,
            description: $seo['meta_description'] ?: self::automaticDescription($category, $cityLabel),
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

    /** The H1 used when the admin has not written one: "Insurance Brokers in Ottawa". */
    public static function automaticHeading(string $name, ?string $cityLabel = null): string
    {
        return $cityLabel ? __('seo.category_city_title', ['title' => $name, 'city' => $cityLabel]) : $name;
    }

    /** The meta description used when the admin has not written one. */
    public static function automaticDescription(Category $category, ?string $cityLabel = null): string
    {
        if ($cityLabel) {
            return __('seo.category_city_description', ['name' => $category->translated_name, 'city' => $cityLabel]);
        }

        $description = trim(strip_tags($category->translated_description));

        return $description !== ''
            ? \Illuminate\Support\Str::limit($description, 160)
            : __('seo.category_description', ['name' => $category->translated_name]);
    }

    /**
     * Canonical and hreflang links for a list page. Page 2 and later are
     * canonical to themselves, so search engines still reach the providers
     * listed there; so is each language version, whose own title and text can
     * then be indexed.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private static function pageLinks(string $category, ?string $cityKey): array
    {
        $page = (int) request()->query('page', 1);
        $hreflangs = ListingUrl::languageLinks(ListingUrl::fromQuery(array_filter([
            'category' => $category,
            'location' => $cityKey,
            'page' => $page > 1 ? $page : null,
        ])));
        $lang = request()->query('lang');

        return [is_string($lang) ? ($hreflangs[$lang] ?? $hreflangs['x-default']) : $hreflangs['x-default'], $hreflangs];
    }

    /** A merged filter (e.g. renovation-and-construction) is one page of its own. */
    private function buildMergedGroup(string $key): SeoData
    {
        $name = MergedCategoryFilters::name($key);

        $resolver = app(CategorySeoResolver::class);
        $cityKey = $resolver->cityKey(request()->query('location'));
        $cityLabel = $cityKey ? $resolver->cities()[$cityKey] : null;
        $cityProviders = $cityKey !== null ? (app(CityPages::class)->own($key)[$cityKey] ?? null) : null;
        [$canonical, $hreflangs] = self::pageLinks($key, $cityProviders !== null ? $cityKey : null);

        return new SeoData(
            title: self::automaticTitle($name, $cityLabel).' | '.config('app.name'),
            description: $cityLabel
                ? __('seo.category_city_description', ['name' => $name, 'city' => $cityLabel])
                : __('seo.category_description', ['name' => $name]),
            robots: $cityProviders === 0 ? 'noindex, follow' : 'index, follow',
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
