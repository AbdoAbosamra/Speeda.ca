<?php

namespace App\Console\Commands;

use App\Domain\SEO\Services\SeoMetaService;
use App\Models\ServiceProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Repairs what the old release could leave behind between `migrate` and the
 * cutover (deploy/pull-deploy.sh runs migrations while the old code still
 * serves): providers created with no slug, total_reviews not counted for
 * reviews approved by old code, and cached SEO meta with the old numeric URL.
 * Safe to run any number of times. Migration 2026_12_07_000003 calls it too.
 */
class BackfillProviderLinks extends Command
{
    protected $signature = 'providers:backfill-links';

    protected $description = 'Fill missing provider slugs, recount total_reviews and clear cached provider SEO meta';

    public function handle(SeoMetaService $seo): int
    {
        $filled = 0;

        // Query builder on purpose: skips ServiceProviderObserver per row.
        DB::table('service_providers')
            ->leftJoin('users', 'users.id', '=', 'service_providers.user_id')
            ->whereNull('service_providers.slug')
            ->select('service_providers.id', 'service_providers.company_name', 'users.name as user_name')
            ->orderBy('service_providers.id')
            ->chunkById(200, function ($rows) use (&$filled) {
                foreach ($rows as $row) {
                    $filled += DB::table('service_providers')->where('id', $row->id)->whereNull('slug')->update([
                        'slug' => ServiceProvider::uniqueSlug($row->company_name ?: $row->user_name, $row->id)
                            ?? ServiceProvider::uniqueSlug("provider-{$row->id}", $row->id),
                    ]);
                }
            }, 'service_providers.id', 'id');

        // Same rule as ServiceProvider::recalculateRating() and migration 2026_12_07_000002.
        DB::table('service_providers')->update([
            'total_reviews' => DB::raw(
                '(select count(*) from service_provider_reviews r where r.service_provider_id = service_providers.id and r.is_active = 1)'
            ),
        ]);

        // Meta cached by the old release has canonical/og:url on /service-providers/{id}.
        $ids = DB::table('service_providers')->pluck('id');
        $ids->each(fn ($id) => $seo->invalidate('provider', $id));

        $missing = DB::table('service_providers')->whereNull('slug')->count();

        $this->info("Slugs filled: {$filled}. total_reviews recounted and SEO meta cleared for {$ids->count()} providers.");

        if ($missing > 0) {
            $this->error("{$missing} provider(s) still have no slug; their profile links will fail.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
