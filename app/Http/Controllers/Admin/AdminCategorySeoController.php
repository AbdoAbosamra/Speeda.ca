<?php

namespace App\Http\Controllers\Admin;

use App\Domain\SEO\Services\CategorySeoResolver;
use App\Helpers\ErrorHelper;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CategorySeoSetting;
use App\Traits\FlashesUndoableSuccess;
use App\Traits\LogsAdminActions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "SEO Settings" for a category page: SEO title, meta description, H1 and
 * SEO content, in three languages, for all cities or one city.
 *
 * It is a page of its own and writes only to category_seo_settings, so
 * saving SEO text can never change a category's name, parent, slug or the
 * providers listed under it.
 */
class AdminCategorySeoController extends Controller
{
    use LogsAdminActions;
    use FlashesUndoableSuccess;

    public function __construct(private CategorySeoResolver $resolver) {}

    public function edit(Request $request, Category $category)
    {
        $cities = $this->resolver->cities();
        $city = $this->cityFrom($request->query('city'), $cities);

        $settings = $category->seoSettings()->get()->keyBy('location_key');
        $current = $settings->get($city) ?? new CategorySeoSetting(['location_key' => $city]);
        $allCities = $settings->get(CategorySeoSetting::ALL_CITIES);

        // What the public page shows when a field here is left empty, per
        // language: the all-cities text for a city, else the automatic text.
        $fallbacks = [];
        foreach (CategorySeoSetting::LOCALES as $locale) {
            $auto = $this->automaticText($category, $city === CategorySeoSetting::ALL_CITIES ? null : $city, $locale);
            foreach (CategorySeoSetting::FIELDS as $field) {
                $inherited = $city !== CategorySeoSetting::ALL_CITIES ? $allCities?->value($field, $locale) : null;
                $fallbacks[$locale][$field] = $inherited ?? $auto[$field];
            }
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
            ->view('admin.categories.seo', compact('category', 'cities', 'city', 'current', 'fallbacks', 'customised', 'pageUrls'))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    public function update(Request $request, Category $category)
    {
        $cities = $this->resolver->cities();

        $rules = [
            'location_key' => ['required', 'string', Rule::in(array_merge([CategorySeoSetting::ALL_CITIES], array_keys($cities)))],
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
                ErrorHelper::flashNotification(__('category_seo.cleared'), 'success');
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
            $title = \App\Domain\SEO\Builders\CategorySeoBuilder::automaticTitle($name, $cityLabel);

            return [
                'seo_title' => $title.' | '.config('app.name'),
                'meta_description' => \App\Domain\SEO\Builders\CategorySeoBuilder::automaticDescription($category),
                'h1' => $name,
                'seo_content' => null,
            ];
        } finally {
            app()->setLocale($previous);
        }
    }
}
