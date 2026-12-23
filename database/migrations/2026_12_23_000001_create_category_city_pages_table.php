<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which /services/{category}/{city} pages may be indexed on their own.
 * A new table only, so the running release is not affected by it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('category_city_pages')) {
            return;
        }

        Schema::create('category_city_pages', function (Blueprint $table) {
            $table->id();
            // A category id, or the key of a merged group (renovation-and-construction).
            $table->string('category_key', 64);
            $table->string('location_key', 64);
            $table->string('mode', 8)->default('auto');
            $table->timestamp('qualified_at')->nullable();
            $table->timestamps();

            $table->unique(['category_key', 'location_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_city_pages');
    }
};
