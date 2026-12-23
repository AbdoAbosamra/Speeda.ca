<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets one blog post belong to several cities.
     *
     * shortcut: posts.location_id is kept but no longer read or written, so a
     * code rollback still works; drop it once this release has settled.
     */
    public function up(): void
    {
        Schema::create('location_post', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->primary(['post_id', 'location_id']);
        });

        DB::table('location_post')->insertUsing(
            ['post_id', 'location_id'],
            DB::table('posts')->select('id', 'location_id')->whereNotNull('location_id')
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('location_post');
    }
};
