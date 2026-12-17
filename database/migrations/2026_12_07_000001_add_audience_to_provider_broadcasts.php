<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('provider_broadcasts', 'audience')) {
            return;
        }

        Schema::table('provider_broadcasts', function (Blueprint $table) {
            // all | incomplete (profile_completion_percent < 100)
            $table->string('audience', 20)->default('all')->after('cta_url');
        });
    }

    public function down(): void
    {
        Schema::table('provider_broadcasts', function (Blueprint $table) {
            $table->dropColumn('audience');
        });
    }
};
