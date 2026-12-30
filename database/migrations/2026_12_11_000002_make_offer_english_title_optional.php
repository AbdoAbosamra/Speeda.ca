<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** An offer may be written in any one language, so English is no longer mandatory. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', fn (Blueprint $table) => $table->string('title_en', 120)->nullable()->change());
    }

    public function down(): void
    {
        DB::table('offers')->whereNull('title_en')->update(['title_en' => DB::raw("COALESCE(title_ar, title_fr, '')")]);
        Schema::table('offers', fn (Blueprint $table) => $table->string('title_en', 120)->nullable(false)->change());
    }
};
