<?php

namespace App\Http\Controllers\Admin;

use App\Domain\SEO\Builders\CategorySeoBuilder;
use App\Domain\SEO\Services\CategorySeoResolver;
use App\Domain\SEO\Services\CityPages;
use App\Helpers\ErrorHelper;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CategoryCityPage;
use App\Models\CategorySeoSetting;
use App\Support\MergedCategoryFilters;
use App\Traits\FlashesUndoableSuccess;
use App\Traits\LogsAdminActions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "SEO Settings" for a category page: SEO title, meta description, H1 and
 * SEO content, in three languages, for all cities or one city.
 *
 * For a city it also holds the switch that lets Google index the page on its
 * own (see CityPages).
 *
 * It is a page of its own and writes only to category_seo_settings and
 * category_city_pages, so saving here can never change a category's name,
 * parent, slug or the providers listed under it.
 */
class AdminCategorySeoController extends Controller
{
    use LogsAdminActions;
    use FlashesUndoableSuccess;

    public function __construct(private CategorySeoResolver $resolver, private CityPages $cityPages) {}

    public function edit(Request $request, Category $category)
    {
        $cities = $this->resolver->cities();
        $city = $this->cityFrom($request->query('city'), $cities);

        $settings = $category->seoSettings()->get()->keyBy('location_key');
        $current = $settings->get($city) ?? new CategorySeoSetting(['location_key' => $city]);

        // What the public page shows when a field here is left empty, per language.
        $fallbacks = [];
        foreach (CategorySeoSetting::LOCALES as $locale) {
            $fallbacks[$locale] = $this->automaticText($category, $city === CategorySeoSetting::ALL_CITIES ? null : $city, $locale);
        }

        // The Google switch of a city page, and what it means right now. A
        // member of a merged group has no page of its own to switch.
        $cityPage = null;
        if ($city !== CategorySeoSetting::ALL_CITIES && ! in_array($category->slug, MergedCategoryFilters::memberSlugs(), true)) {
            $cityPage = [
                'mode' => $this->cityMode($category, $city),
                'providers' => $this->cityPages->counts($category)[$city],
                'indexed' => ($this->cityPages->own($category)[$city] ?? 0) > 0,
            ];
        }

        $customised = $settings->filter(fn (CategorySeoSetting $row) => $row->hasAnyText())->keys()->all();

        $pageUrls = [];
        foreach (CategorySeoSetting::LOCALES as $locale) {
            $pageUrls[$locale] = \App\Support\ListingUrl::fromQuery(array_filter([
                'category' => $category->slug,
                'location' => $city === CategorySeoSetting::ALL_CITIES ? null : $city,
                'lang' => $locale,
            ]));
        }

        return response()
            ->view('admin.categories.seo', compact('category', 'cities', 'city', 'current', 'fallbacks', 'customised', 'pageUrls', 'cityPage'))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    public function update(Request $request, Category $category)
    {
        $cities = $this->resolver->cities();

        $rules = [
            'location_key' => ['required', 'string', Rule::in(array_merge([CategorySeoSetting::ALL_CITIES], array_keys($cities)))],
            'mode' => ['nullable', Rule::in(CategoryCityPage::MODES)],
        ];
        $maxLengths = ['seo_title' => 255, 'meta_description' => 500, 'h1' => 255, 'seo_content' => 20000];
        foreach (CategorySeoSetting::LOCALES as $locale) {
            // Each language tab takes text in that language only, so an
            // Arabic page never shows English and the other way round.
            $sameLanguage = function (string $attribute, mixed $value, \Closure $fail) use ($locale) {
                if (is_string($value) && trim($value) !== '' && ! \App\Support\LocaleText::fits($value, $locale)) {
                    $fail(__($locale === 'ar' ? 'category_seo.must_be_arabic' : 'category_seo.must_not_be_arabic'));
                }
            };
            foreach ($maxLengths as $field => $max) {
                $rules["{$field}_{$locale}"] = ['nullable', 'string', "max:{$max}", $sameLanguage];
            }
        }
        $validated = $request->validate($rules);
        $city = $validated['location_key'];

        try {
            if ($city !== CategorySeoSetting::ALL_CITIES && isset($validated['mode'])) {
                $this->saveCityMode($category, $city, $validated['mode'], $cities);
            }

            $values = [];
            foreach (CategorySeoSetting::columns() as $column) {
                $value = trim((string) ($validated[$column] ?? ''));
                $values[$column] = $value === '' ? null : $value;
            }

            $row = $category->seoSettings()->where('location_key', $city)->first();
            $hasText = count(array_filter($values, fn ($v) => $v !== null)) > 0;

            if (! $hasText) {
                // Every field emptied: the city goes back to the all-cities
                // text (or the category to the automatic text).
                if ($row) {
                    $this->logDelete($row, $this->logName($category, $city, $cities));
                    $row->delete();
                }
                ErrorHelper::flashNotification(__($row ? 'category_seo.cleared' : 'category_seo.saved'), 'success');
            } elseif ($row) {
                $old = $row->getOriginal();
                $row->update($values);
                if ($row->wasChanged()) {
                    $log = $this->logUpdate($row, $old, $this->logName($category, $city, $cities));
                    $this->flashSuccessWithUndo(__('category_seo.saved'), $log);
                } else {
                    ErrorHelper::flashNotification(__('category_seo.saved'), 'success');
                }
            } else {
                $row = $category->seoSettings()->create(['location_key' => $city] + $values);
                $this->logCreate($row, $this->logName($category, $city, $cities));
                ErrorHelper::flashNotification(__('category_seo.saved'), 'success');
            }
        } catch (\Exception $e) {
            $error = ErrorHelper::handle($e);
            ErrorHelper::flashNotification($error['message'], $error['type']);

            return back()->withInput();
        }

        return redirect()->route('admin.categories.seo.edit', ['category' => $category, 'city' => $city]);
    }

    private function cityMode(Category $category, string $city): string
    {
        return CategoryCityPage::where('category_key', CityPages::key($category))->where('location_key', $city)->value('mode')
            ?? CategoryCityPage::AUTO;
    }

    private function saveCityMode(Category $category, string $city, string $mode, array $cities): void
    {
        if ($mode === $this->cityMode($category, $city)) {
            return;
        }

        $page = CategoryCityPage::firstOrNew(['category_key' => CityPages::key($category), 'location_key' => $city]);
        $old = $page->getOriginal();
        $page->fill(['mode' => $mode])->save();
        $name = $this->logName($category, $city, $cities);
        $page->wasRecentlyCreated ? $this->logCreate($page, $name) : $this->logUpdate($page, $old, $name);
    }

    private function cityFrom(mixed $value, array $cities): string
    {
        return is_string($value) && array_key_exists($value, $cities) ? $value : CategorySeoSetting::ALL_CITIES;
    }

    private function logName(Category $category, string $city, array $cities): string
    {
        $where = $city === CategorySeoSetting::ALL_CITIES ? __('category_seo.all_cities') : ($cities[$city] ?? $city);

        return 'SEO: '.($category->name_en ?: $category->name).' — '.$where;
    }

    /** The text the public page generates by itself, in one language (city name included). */
    private function automaticText(Category $category, ?string $cityKey, string $locale): array
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $cityLabel = $cityKey ? ($this->resolver->cities()[$cityKey] ?? null) : null;
            $name = $category->localized_name;
            $title = CategorySeoBuilder::automaticTitle($name, $cityLabel);

            return [
                'seo_title' => $title.' | '.config('app.name'),
                'meta_description' => CategorySeoBuilder::automaticDescription($category, $cityLabel),
                'h1' => CategorySeoBuilder::automaticHeading($name, $cityLabel),
                'seo_content' => null,
            ];
        } finally {
            app()->setLocale($previous);
        }
    }
}
