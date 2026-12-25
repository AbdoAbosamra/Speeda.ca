<?php

use App\Services\CategoryCacheService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Provider signup offers Dental Care, Eye Care and Physiotherapy as three
 * professions. They sit under "Dental, Eye Care & Physiotherapy", which stays
 * the public page (same link) and lists the providers of all three.
 */
return new class extends Migration
{
    private const PROFESSIONS = [
        ['slug' => 'dental-care', 'icon' => 'fas fa-tooth', 'en' => 'Dental Care', 'ar' => 'طب الأسنان', 'fr' => 'Soins dentaires'],
        ['slug' => 'eye-care', 'icon' => 'fas fa-eye', 'en' => 'Eye Care', 'ar' => 'العناية بالعيون', 'fr' => 'Soins de la vue'],
        ['slug' => 'physiotherapy', 'icon' => 'fas fa-walking', 'en' => 'Physiotherapy', 'ar' => 'العلاج الطبيعي', 'fr' => 'Physiothérapie'],
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $group = DB::table('categories')->where('slug', 'dental-oral-care')->first();
            if (! $group) {
                return;
            }

            foreach (self::PROFESSIONS as $index => $profession) {
                DB::table('categories')->insert([
                    'name' => $profession['en'],
                    'name_en' => $profession['en'],
                    'name_ar' => $profession['ar'],
                    'name_fr' => $profession['fr'],
                    'slug' => $profession['slug'],
                    'icon' => $profession['icon'],
                    'color' => $group->color,
                    'parent_id' => $group->id,
                    'is_section' => false,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // A category with children lists only its children's providers. Until
            // 2026-12-23 this one was "Dental & Oral Care", so its own are dentists.
            DB::table('service_providers')->where('category_id', $group->id)
                ->update(['category_id' => DB::table('categories')->where('slug', 'dental-care')->value('id')]);
        });

        app(CategoryCacheService::class)->invalidateCache();
    }

    public function down(): void
    {
        DB::transaction(function () {
            $groupId = DB::table('categories')->where('slug', 'dental-oral-care')->value('id');
            $ids = DB::table('categories')->where('parent_id', $groupId)
                ->whereIn('slug', array_column(self::PROFESSIONS, 'slug'))->pluck('id');

            DB::table('service_providers')->whereIn('category_id', $ids)->update(['category_id' => $groupId]);
            DB::table('categories')->whereIn('id', $ids)->delete();
        });

        app(CategoryCacheService::class)->invalidateCache();
    }
};
