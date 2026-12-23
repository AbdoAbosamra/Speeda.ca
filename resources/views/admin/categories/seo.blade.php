@extends('layouts.app')

@section('title', __('category_seo.page_title').' — '.($category->localized_name ?: $category->name))

@php
    use App\Models\CategorySeoSetting;

    $isAll = $city === CategorySeoSetting::ALL_CITIES;
    $cityLabel = $isAll ? __('category_seo.all_cities') : ($cities[$city] ?? $city);
    $languages = [
        'en' => ['label' => __('admin.english'), 'flag' => '🇬🇧', 'dir' => 'ltr'],
        'fr' => ['label' => __('admin.french'), 'flag' => '🇫🇷', 'dir' => 'ltr'],
        'ar' => ['label' => __('admin.arabic'), 'flag' => '🇸🇦', 'dir' => 'rtl'],
    ];
    // After a failed save, open the language tab that holds the first error.
    $firstTab = 'en';
    foreach (array_keys($errors->getMessages()) as $errorKey) {
        if (preg_match('/_(en|fr|ar)$/', $errorKey, $m)) { $firstTab = $m[1]; break; }
    }
    $initial = [];
    foreach (array_keys($languages) as $locale) {
        foreach (CategorySeoSetting::FIELDS as $field) {
            $initial[$locale][$field] = (string) old("{$field}_{$locale}", $current->getAttribute("{$field}_{$locale}"));
        }
    }
@endphp

@section('content')
<div class="admin-content-wrapper" style="margin-inline-start: 0 !important;">
    <div class="container py-4">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill mb-2">
                    <i class="fas fa-search me-1"></i> {{ __('category_seo.page_title') }}
                </span>
                <h1 class="h3 fw-bold mb-1">{{ $category->localized_name ?: $category->name }}</h1>
                <p class="text-muted mb-0">{{ __('category_seo.page_intro') }}</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-outline-primary rounded-pill px-4">
                    <i class="fas fa-edit me-2"></i>{{ __('admin.edit_category') }}
                </a>
                <a href="{{ route('admin.categories') }}" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="fas fa-arrow-left me-2"></i>{{ __('admin.back_to_list') }}
                </a>
            </div>
        </div>

        <!-- City picker -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-1"><i class="fas fa-map-marker-alt text-primary me-2"></i>{{ __('category_seo.choose_city') }}</h2>
                <p class="small text-muted mb-3">{{ __('category_seo.choose_city_help') }}</p>
                <div class="d-flex flex-wrap gap-2">
                    @foreach(array_merge([CategorySeoSetting::ALL_CITIES => __('category_seo.all_cities')], $cities) as $key => $label)
                        <a href="{{ route('admin.categories.seo.edit', ['category' => $category, 'city' => $key]) }}"
                           class="btn btn-sm rounded-pill px-3 {{ $city === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                            @if($key === CategorySeoSetting::ALL_CITIES)<i class="fas fa-globe-americas me-1"></i>@endif
                            {{ $label }}
                            @if(in_array($key, $customised, true))
                                <i class="fas fa-check-circle ms-1 {{ $city === $key ? 'text-white' : 'text-success' }}" title="{{ __('category_seo.has_text') }}"></i>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- SEO form -->
        <div class="card border-0 shadow-lg" style="border-radius: 16px;">
            <div class="card-header bg-white border-bottom-0 pt-4 px-4">
                <h2 class="h5 fw-bold mb-1">{{ __('category_seo.editing_for', ['city' => $cityLabel]) }}</h2>
                <p class="small text-muted mb-0">
                    {{ $isAll ? __('category_seo.all_cities_help') : __('category_seo.city_help', ['city' => $cityLabel]) }}
                </p>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('admin.categories.seo.update', $category) }}" method="POST"
                      x-data="{ tab: '{{ $firstTab }}', v: @js($initial), fb: @js($fallbacks),
                               bad(loc, t) { t = (t || '').trim(); if (!t) return false; const ar = /[؀-ۿ]/.test(t); return loc === 'ar' ? !ar : ar; } }">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="location_key" value="{{ $city }}">

                    @if($cityPage)
                        <!-- Google switch of this city page -->
                        <div class="border rounded-4 p-3 mb-4 bg-light">
                            <label class="form-label fw-semibold" for="mode">{{ __('category_seo.index_title') }}</label>
                            <select id="mode" name="mode" class="form-select @error('mode') is-invalid @enderror" aria-describedby="modeHelp">
                                @foreach(\App\Models\CategoryCityPage::MODES as $mode)
                                    <option value="{{ $mode }}" @selected(old('mode', $cityPage['mode']) === $mode)>{{ __("category_seo.index_{$mode}", ['min' => config('seo.city_page_min_providers')]) }}</option>
                                @endforeach
                            </select>
                            @error('mode')<div class="text-danger small fw-semibold mt-1">{{ $message }}</div>@enderror
                            <small class="d-block mt-2 {{ $cityPage['indexed'] ? 'text-success' : 'text-muted' }}" id="modeHelp">
                                <i class="fas {{ $cityPage['indexed'] ? 'fa-check-circle' : 'fa-minus-circle' }} me-1"></i>{{ __($cityPage['indexed'] ? 'category_seo.index_now_yes' : 'category_seo.index_now_no', ['count' => $cityPage['providers']]) }}
                            </small>
                        </div>
                    @endif

                    <!-- Language tabs -->
                    <div class="nav nav-pills nav-fill mb-4 bg-light p-2 rounded-pill">
                        @foreach($languages as $locale => $lang)
                            <button type="button" class="nav-link rounded-pill"
                                    :class="{ 'active bg-primary text-white': tab === '{{ $locale }}' }" @click="tab = '{{ $locale }}'">
                                {{ $lang['flag'] }} {{ $lang['label'] }}
                                <i class="fas fa-circle ms-1" style="font-size: .45rem; vertical-align: middle;"
                                   x-show="Object.values(v.{{ $locale }}).some(t => t.trim() !== '')" title="{{ __('category_seo.has_text') }}"></i>
                            </button>
                        @endforeach
                    </div>

                    @foreach($languages as $locale => $lang)
                        <div x-show="tab === '{{ $locale }}'" @if($locale !== $firstTab) style="display: none;" @endif>
                            <div class="row g-4">
                                <div class="col-lg-7">
                                    <!-- SEO Title -->
                                    <div class="mb-4">
                                        <label class="form-label fw-semibold d-flex justify-content-between" for="seo_title_{{ $locale }}">
                                            <span>{{ __('category_seo.seo_title') }}</span>
                                            <small :class="v.{{ $locale }}.seo_title.length > 60 ? 'text-danger fw-bold' : 'text-muted'">
                                                <span x-text="v.{{ $locale }}.seo_title.length"></span> / 60
                                            </small>
                                        </label>
                                        <input type="text" id="seo_title_{{ $locale }}" name="seo_title_{{ $locale }}" maxlength="255" dir="{{ $lang['dir'] }}"
                                               class="form-control @error("seo_title_{$locale}") is-invalid @enderror"
                                               x-model="v.{{ $locale }}.seo_title" placeholder="{{ $fallbacks[$locale]['seo_title'] }}">
                                        <small class="text-muted">{{ __('category_seo.seo_title_help') }}</small>
                                        <div class="text-danger small fw-semibold mt-1" x-show="bad('{{ $locale }}', v.{{ $locale }}.seo_title)" style="display: none;">
                                            <i class="fas fa-exclamation-triangle me-1"></i>{{ $locale === 'ar' ? __('category_seo.wrong_language_ar') : __('category_seo.wrong_language_latin') }}
                                        </div>
                                        @error("seo_title_{$locale}")<div class="text-danger small fw-semibold mt-1">{{ $message }}</div>@enderror
                                    </div>

                                    <!-- Meta Description -->
                                    <div class="mb-4">
                                        <label class="form-label fw-semibold d-flex justify-content-between" for="meta_description_{{ $locale }}">
                                            <span>{{ __('category_seo.meta_description') }}</span>
                                            <small :class="v.{{ $locale }}.meta_description.length > 160 ? 'text-danger fw-bold' : 'text-muted'">
                                                <span x-text="v.{{ $locale }}.meta_description.length"></span> / 160
                                            </small>
                                        </label>
                                        <textarea id="meta_description_{{ $locale }}" name="meta_description_{{ $locale }}" rows="3" maxlength="500" dir="{{ $lang['dir'] }}"
                                                  class="form-control @error("meta_description_{$locale}") is-invalid @enderror"
                                                  x-model="v.{{ $locale }}.meta_description" placeholder="{{ $fallbacks[$locale]['meta_description'] }}"></textarea>
                                        <small class="text-muted">{{ __('category_seo.meta_description_help') }}</small>
                                        <div class="text-danger small fw-semibold mt-1" x-show="bad('{{ $locale }}', v.{{ $locale }}.meta_description)" style="display: none;">
                                            <i class="fas fa-exclamation-triangle me-1"></i>{{ $locale === 'ar' ? __('category_seo.wrong_language_ar') : __('category_seo.wrong_language_latin') }}
                                        </div>
                                        @error("meta_description_{$locale}")<div class="text-danger small fw-semibold mt-1">{{ $message }}</div>@enderror
                                    </div>

                                    <!-- H1 Heading -->
                                    <div class="mb-4">
                                        <label class="form-label fw-semibold" for="h1_{{ $locale }}">{{ __('category_seo.h1') }}</label>
                                        <input type="text" id="h1_{{ $locale }}" name="h1_{{ $locale }}" maxlength="255" dir="{{ $lang['dir'] }}"
                                               class="form-control @error("h1_{$locale}") is-invalid @enderror"
                                               x-model="v.{{ $locale }}.h1" placeholder="{{ $fallbacks[$locale]['h1'] }}">
                                        <small class="text-muted">{{ __('category_seo.h1_help') }}</small>
                                        <div class="text-danger small fw-semibold mt-1" x-show="bad('{{ $locale }}', v.{{ $locale }}.h1)" style="display: none;">
                                            <i class="fas fa-exclamation-triangle me-1"></i>{{ $locale === 'ar' ? __('category_seo.wrong_language_ar') : __('category_seo.wrong_language_latin') }}
                                        </div>
                                        @error("h1_{$locale}")<div class="text-danger small fw-semibold mt-1">{{ $message }}</div>@enderror
                                    </div>

                                    <!-- SEO Content -->
                                    <div class="mb-2">
                                        <label class="form-label fw-semibold d-flex justify-content-between" for="seo_content_{{ $locale }}">
                                            <span>{{ __('category_seo.seo_content') }}</span>
                                            <small class="text-muted">
                                                <span x-text="v.{{ $locale }}.seo_content.trim() ? v.{{ $locale }}.seo_content.trim().split(/\s+/).length : 0"></span>
                                                {{ __('category_seo.words') }}
                                            </small>
                                        </label>
                                        <textarea id="seo_content_{{ $locale }}" name="seo_content_{{ $locale }}" rows="12" dir="{{ $lang['dir'] }}"
                                                  class="form-control @error("seo_content_{$locale}") is-invalid @enderror"
                                                  x-model="v.{{ $locale }}.seo_content" placeholder="{{ $fallbacks[$locale]['seo_content'] ?: __('category_seo.seo_content_placeholder') }}"></textarea>
                                        <small class="text-muted d-block mt-1">{{ __('category_seo.seo_content_help') }}</small>
                                        <div class="text-danger small fw-semibold mt-1" x-show="bad('{{ $locale }}', v.{{ $locale }}.seo_content)" style="display: none;">
                                            <i class="fas fa-exclamation-triangle me-1"></i>{{ $locale === 'ar' ? __('category_seo.wrong_language_ar') : __('category_seo.wrong_language_latin') }}
                                        </div>
                                        @error("seo_content_{$locale}")<div class="text-danger small fw-semibold mt-1">{{ $message }}</div>@enderror
                                    </div>
                                </div>

                                <div class="col-lg-5">
                                    <!-- Google preview -->
                                    <div class="border rounded-4 p-3 mb-3 bg-white" dir="{{ $lang['dir'] }}">
                                        <div class="small text-muted mb-2"><i class="fab fa-google me-1"></i>{{ __('category_seo.google_preview') }}</div>
                                        <div class="small text-success text-truncate" dir="ltr">speeda.ca › service-providers</div>
                                        <div class="fs-5 text-truncate" style="color: #1a0dab;"
                                             x-text="v.{{ $locale }}.seo_title.trim() || fb.{{ $locale }}.seo_title"></div>
                                        <div class="small text-secondary" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                                             x-text="v.{{ $locale }}.meta_description.trim() || fb.{{ $locale }}.meta_description"></div>
                                    </div>

                                    <div class="border rounded-4 p-3 mb-3 bg-light small">
                                        <div class="fw-semibold mb-2"><i class="fas fa-info-circle text-primary me-1"></i>{{ __('category_seo.empty_fields_title') }}</div>
                                        <p class="mb-0 text-muted">{{ $isAll ? __('category_seo.empty_fields_all') : __('category_seo.empty_fields_city') }}</p>
                                    </div>

                                    <a href="{{ $pageUrls[$locale] }}" target="_blank" rel="noopener" class="btn btn-outline-primary rounded-pill w-100">
                                        <i class="fas fa-external-link-alt me-2"></i>{{ __('category_seo.view_page', ['language' => $lang['label']]) }}
                                    </a>
                                    <small class="d-block text-muted text-center mt-2">{{ __('category_seo.view_page_help') }}</small>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <!-- Actions -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 pt-4 border-top">
                        <small class="text-muted"><i class="fas fa-undo me-1"></i>{{ __('category_seo.clear_help') }}</small>
                        <button type="submit" class="btn btn-success rounded-pill px-5">
                            <i class="fas fa-save me-2"></i>{{ __('category_seo.save', ['city' => $cityLabel]) }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
