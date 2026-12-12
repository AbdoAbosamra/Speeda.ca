<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Services\CategoryCacheService;
use App\Support\MergedCategoryFilters;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Gives categories readable link words: "roofer-95" becomes "roofer" and
 * "others-3" under Automotive becomes "other-automotive-services". Each old
 * slug keeps redirecting (Category::updated → SlugRedirect). Shows the plan
 * only, unless --apply. Run it after the release that reads SlugRedirect is live.
 */
class TidyCategorySlugs extends Command
{
    protected $signature = 'categories:tidy-slugs {--apply : Rename (default: only show the plan)}';

    protected $description = 'Rename category slugs with number suffixes or "others-N" to readable ones';

    public function handle(CategoryCacheService $cache): int
    {
        // Referenced by slug in code: CategoryCacheService (others-1), MergedCategoryFilters.
        $keep = array_merge(['others-1'], MergedCategoryFilters::memberSlugs());
        $taken = Category::withTrashed()->pluck('slug')->all();
        $plan = [];

        foreach (Category::with('parent')->where('is_section', false)->orderBy('id')->get() as $category) {
            $new = $this->readableSlug($category);
            if ($new === null || $new === $category->slug || in_array($category->slug, $keep, true) || in_array($new, $taken, true)) {
                continue;
            }

            $taken[] = $new;
            $plan[] = [$category->id, $category->slug, $new];
        }

        $this->table(['id', 'old slug', 'new slug'], $plan);

        if (! $this->option('apply')) {
            $this->info(count($plan).' to rename. Nothing changed; run again with --apply.');

            return self::SUCCESS;
        }

        foreach ($plan as [$id, , $new]) {
            Category::whereKey($id)->first()->update(['slug' => $new]);
        }
        $cache->invalidateCache();
        $this->info(count($plan).' renamed; old slugs redirect.');

        return self::SUCCESS;
    }

    private function readableSlug(Category $category): ?string
    {
        if (preg_match('/^others?(-\d+)?$/', $category->slug) && $category->parent) {
            return 'other-'.Str::slug($category->parent->name_en ?: $category->parent->slug);
        }

        // Only a pure number suffix on the slug of its own English name ("roofer-95").
        $base = Str::slug((string) $category->name_en);
        if ($base !== '' && preg_match('/^'.preg_quote($base, '/').'-\d+$/', $category->slug)) {
            return $base;
        }

        return null;
    }
}
