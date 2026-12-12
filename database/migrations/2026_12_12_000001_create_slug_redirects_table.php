<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('slug_redirects')) {
            return;
        }

        Schema::create('slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('model_type', 20);
            $table->string('old_slug', 191);
            $table->unsignedBigInteger('model_id');
            $table->timestamps();
            $table->unique(['model_type', 'old_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slug_redirects');
    }
};
