<?php

use App\Services\CategoryCacheService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Health & Wellness: "Dental & Oral Care" becomes "Dental, Eye Care &
 * Physiotherapy" and is listed first. The slug stays, because it is part of
 * public URLs, and so do the providers already in the category.
 */
return new class extends Migration
{
    private const OLD = ['en' => 'Dental & Oral Care', 'ar' => 'رعاية الأسنان والفم', 'fr' => 'Soins dentaires et buccaux'];

    private const NEW = ['en' => 'Dental, Eye Care & Physiotherapy', 'ar' => 'الأسنان والعيون والعلاج الطبيعي', 'fr' => 'Soins dentaires, soins de la vue et physiothérapie'];

    /**
     * Old => new wording inside descriptions: French writes the name in lower
     * case mid-sentence, and Arabic joins "for" (ل) to it.
     */
    private const TEXT = [
        'Dental & Oral Care' => 'Dental, Eye Care & Physiotherapy',
        'لرعاية الأسنان والفم' => 'لرعاية الأسنان والعيون والعلاج الطبيعي',
        'رعاية الأسنان والفم' => 'الأسنان والعيون والعلاج الطبيعي',
        'Soins dentaires et buccaux' => 'Soins dentaires, soins de la vue et physiothérapie',
        'soins dentaires et buccaux' => 'soins dentaires, soins de la vue et physiothérapie',
    ];

    public function up(): void
    {
        $this->rename(self::NEW, self::TEXT, ['dental-oral-care', 'massage-therapy', 'fitness-trainers']);
    }

    public function down(): void
    {
        $this->rename(self::OLD, array_flip(self::TEXT), ['massage-therapy', 'fitness-trainers', 'dental-oral-care']);
    }

    private function rename(array $to, array $text, array $order): void
    {
        DB::transaction(function () use ($to, $text, $order) {
            foreach ($order as $index => $slug) {
                DB::table('categories')->where('slug', $slug)->update(['sort_order' => $index + 1, 'updated_at' => now()]);
            }

            $category = DB::table('categories')->where('slug', 'dental-oral-care')->first();
            if (! $category) {
                return;
            }

            $values = [
                // An admin save copies the Arabic name into `name`; keep whichever language it holds.
                'name' => $category->name === $category->name_ar ? $to['ar'] : $to['en'],
                'name_en' => $to['en'],
                'name_ar' => $to['ar'],
                'name_fr' => $to['fr'],
            ];

            // Only the old name is swapped, so text an admin wrote is kept.
            foreach (['description', 'description_en', 'description_ar', 'description_fr', 'meta_title', 'meta_description'] as $column) {
                if ($category->$column !== null) {
                    $values[$column] = strtr($category->$column, $text);
                }
            }

            DB::table('categories')->where('id', $category->id)->update($values);
        });

        app(CategoryCacheService::class)->invalidateCache();
    }
};
