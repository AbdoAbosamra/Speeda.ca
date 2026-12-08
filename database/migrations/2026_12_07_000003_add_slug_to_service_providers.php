<?php

use App\Models\ServiceProvider;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Short profile links /pro/{slug} (spec 2.4). Backfill in PHP so the slug
 * rule matches ServiceProvider::uniqueSlug(); query builder writes skip
 * ServiceProviderObserver. The unique index comes after the backfill.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_providers', function (Blueprint $table) {
            $table->string('slug', 100)->nullable()->after('company_name');
        });

        DB::table('service_providers')
            ->leftJoin('users', 'users.id', '=', 'service_providers.user_id')
            ->select('service_providers.id', 'service_providers.company_name', 'users.name as user_name')
            ->orderBy('service_providers.id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('service_providers')->where('id', $row->id)->update([
                        'slug' => ServiceProvider::uniqueSlug($row->company_name ?: $row->user_name, $row->id) ?? ServiceProvider::uniqueSlug("provider-{$row->id}", $row->id),
                    ]);
                }
            }, 'service_providers.id', 'id');

        Schema::table('service_providers', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('service_providers', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
