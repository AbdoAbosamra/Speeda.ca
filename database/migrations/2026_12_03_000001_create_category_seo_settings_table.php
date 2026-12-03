<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SEO text for a category page, per language, for all cities or one city.
 *
 * One row per (category, location_key). location_key is 'all' for the text
 * every city page falls back to, or a public filter cluster key such as
 * 'cluster_ottawa'. A new table only: the running release never reads it, so
 * the migration is safe to run before cut-over.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_seo_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('location_key', 64)->default('all');

            foreach (['en', 'ar', 'fr'] as $locale) {
                $table->string("seo_title_{$locale}", 255)->nullable();
                $table->string("meta_description_{$locale}", 500)->nullable();
                $table->string("h1_{$locale}", 255)->nullable();
                $table->text("seo_content_{$locale}")->nullable();
            }

            $table->timestamps();

            $table->unique(['category_id', 'location_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_seo_settings');
    }
};
