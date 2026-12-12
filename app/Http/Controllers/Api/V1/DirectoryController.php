<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ServiceProvider;
use App\Services\LocationClusterService;
use App\Support\ListingUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * /api/v1: categories, regions and provider counts, counted the way the
 * public list counts them (publicly visible providers, their base city and
 * their active service areas). Ids and region keys never change; urls may,
 * so clients should take them from here. No contact details, ever.
 */
class DirectoryController extends Controller
{
    private const CACHE_SECONDS = 3600;

    public function __construct(private LocationClusterService $clusters) {}

    public function categories(): JsonResponse
    {
        return $this->cached('categories', function () {
            $stats = $this->stats();

            return $stats['categories']->map(fn (Category $category) => [
                'id' => $category->id,
                'slug' => $category->slug,
                'parent_id' => $category->parent_id,
                'is_section' => (bool) $category->is_section,
                'names' => ['en' => $category->name_en, 'ar' => $category->name_ar, 'fr' => $category->name_fr],
                'url' => ListingUrl::fromQuery(['category' => $category->slug]),
                'providers_count' => $stats['byCategory'][$category->id],
            ])->values()->all();
        });
    }

    public function regions(): JsonResponse
    {
        return $this->cached('regions', function () {
            $stats = $this->stats();

            return collect(LocationClusterService::CITY_SLUGS)->map(fn (string $slug, string $key) => [
                'key' => $key,
                'slug' => $slug,
                'name' => $stats['regionNames'][$key] ?? $slug,
                'url' => route('service-providers.index', ['location' => $key]),
                'providers_count' => $stats['byRegion'][$key],
            ])->values()->all();
        });
    }

    /** One row per category × region; the same count the /services/{category}/{city} page shows. */
    public function coverage(): JsonResponse
    {
        return $this->cached('coverage', function () {
            $stats = $this->stats();
            $rows = [];

            foreach ($stats['categories'] as $category) {
                foreach (LocationClusterService::CITY_SLUGS as $key => $slug) {
                    $rows[] = [
                        'category_id' => $category->id,
                        'region_key' => $key,
                        'providers_count' => $stats['coverage'][$category->id][$key],
                        'url' => ListingUrl::fromQuery(['category' => $category->slug, 'location' => $key]),
                    ];
                }
            }

            return $rows;
        });
    }

    private function cached(string $name, \Closure $build): JsonResponse
    {
        // Keyed by host: the urls inside are absolute.
        $data = Cache::remember("api_v1_{$name}_".md5(url('/')), self::CACHE_SECONDS, $build);

        return response()->json([
            'data' => $data,
            'meta' => ['version' => 1, 'cached_for_seconds' => self::CACHE_SECONDS],
        ]);
    }

    /**
     * Every count in one pass over the visible providers (a few hundred rows)
     * instead of a query per category × region.
     */
    private function stats(): array
    {
        $providers = ServiceProvider::publiclyVisible()
            ->with(['serviceAreas' => fn ($q) => $q->where('is_active', true)->select('id', 'service_provider_id', 'location_id')])
            ->get(['id', 'category_id', 'location_id'])
            ->map(fn (ServiceProvider $p) => [
                'category_id' => (int) $p->category_id,
                'locations' => array_map('intval', array_filter(array_merge([$p->location_id], $p->serviceAreas->pluck('location_id')->all()))),
            ]);

        $regionIds = [];
        foreach (array_keys(LocationClusterService::CITY_SLUGS) as $key) {
            $regionIds[$key] = $this->clusters->getClusterIdsByKey($key);
        }
        $inRegion = fn (array $provider, string $key) => $regionIds[$key] !== [] && array_intersect($provider['locations'], $regionIds[$key]) !== [];

        $categories = Category::where('is_active', true)->orderBy('id')
            ->get(['id', 'slug', 'parent_id', 'is_section', 'name', 'name_en', 'name_ar', 'name_fr']);

        $byCategory = [];
        $coverage = [];
        foreach ($categories as $category) {
            $ids = array_flip($category->providerCategoryIds());
            $members = $providers->filter(fn ($p) => isset($ids[$p['category_id']]));
            $byCategory[$category->id] = $members->count();
            foreach (array_keys($regionIds) as $key) {
                $coverage[$category->id][$key] = $members->filter(fn ($p) => $inRegion($p, $key))->count();
            }
        }

        $byRegion = [];
        foreach (array_keys($regionIds) as $key) {
            $byRegion[$key] = $providers->filter(fn ($p) => $inRegion($p, $key))->count();
        }

        $regionNames = $this->clusters->getPublicFilterClusters(); // API requests run in the default locale

        return compact('categories', 'byCategory', 'byRegion', 'coverage', 'regionNames');
    }
}
