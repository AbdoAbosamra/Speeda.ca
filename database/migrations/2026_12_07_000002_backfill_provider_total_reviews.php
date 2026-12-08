<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * total_reviews was never saved (missing from $fillable), so it sat at 0.
 * Backfill it with one query, using the same "active review" rule as
 * ServiceProvider::recalculateRating(). Query builder on purpose: it skips
 * ServiceProviderObserver (profile-completion + SEO cache work per provider).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('service_providers')->update([
            'total_reviews' => DB::raw(
                '(select count(*) from service_provider_reviews r where r.service_provider_id = service_providers.id and r.is_active = 1)'
            ),
        ]);
    }

    public function down(): void
    {
        // Data-only; nothing to undo.
    }
};
