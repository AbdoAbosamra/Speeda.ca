<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * Short profile links /pro/{slug} (spec 2.4). The backfill lives in
 * providers:backfill-links (also run by the deploy after the cutover, for
 * providers the old release creates in between). The unique index comes
 * after the backfill. Every step is guarded so a half-run migration can rerun.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('service_providers', 'slug')) {
            Schema::table('service_providers', function (Blueprint $table) {
                $table->string('slug', 100)->nullable()->after('company_name');
            });
        }

        Artisan::call('providers:backfill-links');

        if (! Schema::hasIndex('service_providers', ['slug'], 'unique')) {
            Schema::table('service_providers', function (Blueprint $table) {
                $table->unique('slug');
            });
        }
    }

    public function down(): void
    {
        Schema::table('service_providers', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
