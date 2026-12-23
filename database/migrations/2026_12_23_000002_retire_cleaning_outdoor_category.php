<?php

use App\Models\SlugRedirect;
use App\Services\CategoryCacheService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Cleaning & Outdoor" listed almost the same providers as its child
 * "Cleaning Services", so the two competed on Google. Its children move up to
 * its section (each becomes its own filter option), the group is switched off,
 * and every /services/cleaning-outdoor link redirects to cleaning-services.
 */
return new class extends Migration
{
    public function up(): void
    {
        $group = DB::table('categories')->where('slug', 'cleaning-outdoor')->where('is_active', true)->first();
        $cleaning = DB::table('categories')->where('slug', 'cleaning-services')->where('is_active', true)->first();
        if (! $group || ! $cleaning || $cleaning->parent_id !== $group->id) {
            return;
        }

        DB::transaction(function () use ($group, $cleaning) {
            DB::table('categories')->where('parent_id', $group->id)
                ->update(['parent_id' => $group->parent_id, 'sort_order' => $group->sort_order]);
            DB::table('posts')->where('category_id', $group->id)->update(['category_id' => $cleaning->id]);
            DB::table('service_providers')->where('category_id', $group->id)->update(['category_id' => $cleaning->id]);
            DB::table('categories')->where('id', $group->id)->update(['is_active' => false]);
            SlugRedirect::remember(SlugRedirect::CATEGORY, $group->slug, $cleaning->slug, $cleaning->id);
        });

        app(CategoryCacheService::class)->invalidateCache();
    }

    public function down(): void
    {
        // Posts and providers stay in cleaning-services: which ones came from the group is not recorded.
        $group = DB::table('categories')->where('slug', 'cleaning-outdoor')->first();
        if (! $group) {
            return;
        }

        DB::table('categories')->where('id', $group->id)->update(['is_active' => true]);
        DB::table('categories')->whereIn('slug', ['cleaning-services', 'landscaping-gardening-outdoor'])
            ->update(['parent_id' => $group->id]);
        DB::table('slug_redirects')->where('model_type', SlugRedirect::CATEGORY)->where('old_slug', $group->slug)->delete();

        app(CategoryCacheService::class)->invalidateCache();
    }
};
