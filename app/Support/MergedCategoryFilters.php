<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Support\Collection;

/**
 * Merged category filters.
 *
 * Lets the public provider filter expose a single option that spans several
 * underlying categories. The mapping is slug-based (with a deliberately broad
 * slug list) so it keeps working regardless of the exact category tree that is
 * seeded in a given environment.
 */
class MergedCategoryFilters
{
    /**
     * Each merged group renders as ONE filter option (keyed by its filter slug)
     * and resolves to the union of its member categories' providers.
     *
     * @return array<string, array{name:string,name_en:string,name_ar:string,name_fr:string,slugs:array<int,string>}>
     */
    public static function groups(): array
    {
        return [
            'renovation-and-construction' => [
                'name' => 'Renovation and Construction',
                'name_en' => 'Renovation and Construction',
                'name_ar' => 'التجديد والبناء',
                'name_fr' => 'Rénovation et construction',
                // Home Repair & Maintenance + Renovation + Construction — slug
                // variants across the different category seeders are all listed
                // so whichever exists in this environment gets merged.
                'slugs' => [
                    'home-repair-maintenance',
                    'repairs-and-maintenance',
                    'renovation-construction',
                    'home-renovation',
                    'general-construction',
                    'construction-services',
                ],
            ],
        ];
    }

    /**
     * Every member slug across all merged groups (used to hide the individual
     * categories from the filter once they are merged).
     *
     * @return array<int, string>
     */
    public static function memberSlugs(): array
    {
        return collect(static::groups())
            ->flatMap(fn (array $group) => $group['slugs'])
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Whether the submitted filter value is one of the merged group keys.
     */
    public static function isMergedKey(?string $value): bool
    {
        return $value !== null && array_key_exists($value, static::groups());
    }

    /** The group's name in the page's language. */
    public static function name(string $key): string
    {
        $group = static::groups()[$key];

        return $group['name_'.app()->getLocale()] ?? $group['name'];
    }

    /**
     * Provider category IDs for a merged group key: the union of every member
     * category's provider category IDs. Returns [] when no member exists.
     *
     * @return array<int, int>
     */
    public static function providerCategoryIds(string $key): array
    {
        $group = static::groups()[$key] ?? null;

        if (! $group) {
            return [];
        }

        return static::memberCategories($group['slugs'])
            ->flatMap(fn (Category $category) => $category->providerCategoryIds())
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Rebuild the filter option list: drop the individual member categories and
     * append one synthetic option per merged group that actually has members.
     */
    public static function apply(Collection $filterGroups): Collection
    {
        $memberSlugs = static::memberSlugs();

        $options = $filterGroups
            ->reject(fn ($category) => in_array($category->slug, $memberSlugs, true))
            ->values();

        foreach (static::groups() as $key => $group) {
            if (static::memberCategories($group['slugs'])->isEmpty()) {
                continue; // nothing to merge in this environment
            }

            $options->push(static::option($key, $group));
        }

        return $options->sortBy(fn ($category) => $category->translated_name)
            ->sortBy(fn ($category) => $category->isOthers())
            ->values();
    }

    /**
     * What visitors see a category listed as: its merged option, or itself.
     */
    public static function optionFor(Category $category): Category
    {
        foreach (static::groups() as $key => $group) {
            if (in_array($category->slug, $group['slugs'], true)) {
                return static::option($key, $group);
            }
        }

        return $category;
    }

    /**
     * Every category merged under this filter key or with this member's slug.
     * Empty when the category stands alone.
     */
    public static function membersOf(string $slug): Collection
    {
        foreach (static::groups() as $key => $group) {
            if ($slug === $key || in_array($slug, $group['slugs'], true)) {
                return static::memberCategories($group['slugs']);
            }
        }

        return collect();
    }

    /** The synthetic category that stands for a merged group in a list. */
    protected static function option(string $key, array $group): Category
    {
        $option = new Category();
        $option->id = null;
        $option->slug = $key;
        $option->name = $group['name'];
        $option->name_en = $group['name_en'];
        $option->name_ar = $group['name_ar'];
        $option->name_fr = $group['name_fr'];
        $option->is_section = false;

        return $option;
    }

    /**
     * Active categories matching any of the given slugs.
     *
     * @param  array<int, string>  $slugs
     */
    protected static function memberCategories(array $slugs): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->whereIn('slug', $slugs)
            ->orderBy('id')
            ->get();
    }
}
