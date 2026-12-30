<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Broadcasts can now go to clients, who have no service_providers row.
 * A recipient row points at a provider or at a client user, never both.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('provider_broadcast_recipients', 'user_id')) {
            return;
        }

        Schema::table('provider_broadcast_recipients', function (Blueprint $table) {
            $table->unsignedBigInteger('service_provider_id')->nullable()->change();
            $table->foreignId('user_id')->nullable()->after('service_provider_id')
                ->constrained('users')->cascadeOnDelete();

            // Same guarantee as broadcast_provider_unique, for clients.
            $table->unique(['provider_broadcast_id', 'user_id'], 'broadcast_user_unique');
        });
    }

    public function down(): void
    {
        // Client rows cannot exist in the old shape.
        DB::table('provider_broadcast_recipients')->whereNull('service_provider_id')->delete();

        Schema::table('provider_broadcast_recipients', function (Blueprint $table) {
            $table->dropUnique('broadcast_user_unique');
            $table->dropConstrainedForeignId('user_id');
            $table->unsignedBigInteger('service_provider_id')->nullable(false)->change();
        });
    }
};
