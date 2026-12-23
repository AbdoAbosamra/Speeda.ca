<?php

namespace App\Domain\SEO\Services;

use App\Models\Category;
use App\Models\CategoryCityPage;
use App\Models\CategorySeoSetting;
use App\Models\ServiceProvider;
use App\Services\LocationClusterService;
use App\Support\MergedCategoryFilters;
use Illuminate\Support\Collection;

/**
 * The one rule for which /services/{category}/{city} pages are pages of their
 * own. Canonical, hreflang, sitemap and the city links all ask here.
 *
 *   off  never: the page points at the category page
 *   on   always
 *   auto when it has enough providers, has its own SEO text, or qualified
 *        before. A page that qualified keeps its canonical when providers
 *        leave, so its indexing does not flip; with none left it is noindex.
 *
 * $page is a Category, or the key of a merged group.
 */
class CityPages
{
    /** @var array<string, array<int>> */
    private array $locationIds = [];

    public function __construct(
        private LocationClusterService $clusters,
        private CategorySeoResolver $resolver,
    ) {}

    public static function key(Category|string $page): string
    {
        return $page instanceof Category ? (string) $page->id : $page;
    }

    /**
     * Visible providers in each city of the public filter.
     *
     * @return array<string, int> cluster key => providers
     */
    public function counts(Category|string $page): array
    {
        return array_map(fn (Collection $providers) => $providers->count(), $this->providersByCity($page));
    }

    /**
     * When each page last changed: the category, the SEO text of that page, or
     * a provider listed on it. A page that lists no provider has no date.
     *
     * shortcut: a provider that is hidden or deleted does not move the date;
     * store a date per page if that ever matters.
     *
     * @return array<string, \Carbon\CarbonInterface> 'all' or cluster key => date
     */
    public function lastModified(Category|string $page): array
    {
        $texts = $page instanceof Category ? $page->seoSettings()->get()->keyBy('location_key') : collect();

        $dates = [];
        foreach ($this->providersByCity($page, true) as $key => $providers) {
            if ($providers->isNotEmpty()) {
                $dates[$key] = $providers->pluck('updated_at')
                    ->push($texts->get($key)?->updated_at, $page instanceof Category ? $page->updated_at : null)
                    ->filter()
                    ->max();
            }
        }

        return array_filter($dates);
    }

    /** @return array<string, Collection<int, ServiceProvider>> cluster key (and 'all') => visible providers */
    private function providersByCity(Category|string $page, bool $withAll = false): array
    {
        $categoryIds = $page instanceof Category
            ? $page->providerCategoryIds()
            : MergedCategoryFilters::providerCategoryIds($page);

        $providers = ServiceProvider::publiclyVisible()
            ->whereIn('category_id', $categoryIds)
            ->with(['serviceAreas' => fn ($q) => $q->where('is_active', true)->select('id', 'service_provider_id', 'location_id')])
            ->get(['id', 'location_id', 'updated_at']);

        $byCity = $withAll ? [CategorySeoSetting::ALL_CITIES => $providers] : [];
        foreach (array_keys($this->resolver->cities()) as $cityKey) {
            $ids = $this->locationIds[$cityKey] ??= $this->clusters->getClusterIdsByKey($cityKey);
            $byCity[$cityKey] = $providers->filter(
                fn (ServiceProvider $p) => array_intersect($p->serviceAreas->pluck('location_id')->push($p->location_id)->all(), $ids) !== []
            );
        }

        return $byCity;
    }

    /**
     * The city pages that are canonical to themselves. A count of 0 means the
     * page keeps its canonical but must not be indexed, linked or listed.
     *
     * @return array<string, int> cluster key => providers
     */
    public function own(Category|string $page): array
    {
        $rows = CategoryCityPage::where('category_key', self::key($page))->get()->keyBy('location_key');
        $withText = $page instanceof Category
            ? $page->seoSettings()->get()->filter(fn (CategorySeoSetting $row) => $row->hasAnyText())->pluck('location_key')->all()
            : [];

        return array_filter($this->counts($page), function (int $count, string $cityKey) use ($rows, $withText) {
            $row = $rows->get($cityKey);

            return match ($row?->mode) {
                CategoryCityPage::ON => true,
                CategoryCityPage::OFF => false,
                default => $count >= config('seo.city_page_min_providers')
                    || $row?->qualified_at !== null
                    || in_array($cityKey, $withText, true),
            };
        }, ARRAY_FILTER_USE_BOTH);
    }

    /** Record the pages that have enough providers today (run nightly with the sitemap). */
    public function rememberQualified(Category|string $page, array $own): void
    {
        foreach ($own as $cityKey => $count) {
            if ($count >= config('seo.city_page_min_providers')) {
                $row = CategoryCityPage::firstOrNew(['category_key' => self::key($page), 'location_key' => $cityKey]);
                $row->qualified_at ??= now();
                $row->save();
            }
        }
    }
}
