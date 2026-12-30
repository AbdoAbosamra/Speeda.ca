@extends('layouts.app')
@include('partials.requests.styles')

@section('content')
<div class="container so-scope cr-page pb-5 d-grid gap-4">
    <header class="so-hero">
        <h1>{{ __('requests.page_title') }}</h1>
        <p>{{ __('requests.page_subtitle') }}</p>
        <div class="so-hero-actions">
            <a href="{{ route('requests.create') }}" class="so-btn so-btn-ghost">
                <i class="fas fa-pen-to-square" aria-hidden="true"></i> {{ __('requests.post_cta') }}
            </a>
        </div>
    </header>

    @if($categories->isNotEmpty())
        <form method="GET" action="{{ route('requests.index') }}" class="cr-filter">
            <select name="category" class="form-select" aria-label="{{ __('requests.field_category') }}">
                <option value="">{{ __('requests.all_services') }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category'] ?? null) === $category->id)>{{ \App\Support\MergedCategoryFilters::optionFor($category)->localized_name }}</option>
                @endforeach
            </select>
            <select name="location" class="form-select" aria-label="{{ __('requests.field_city') }}">
                <option value="">{{ __('requests.all_cities') }}</option>
                @foreach($cities as $city)
                    <option value="{{ $city->id }}" @selected(($filters['location'] ?? null) === $city->id)>{{ $city->localized_name }}</option>
                @endforeach
            </select>
            <button type="submit" class="so-btn so-btn-primary">{{ __('requests.filter') }}</button>
        </form>
    @endif

    @if($requests->isEmpty())
        <div class="so-panel p-5 text-center">
            <p class="h5 fw-bold mb-1">{{ __('requests.empty_title') }}</p>
            <p class="so-fine mb-3">{{ __('requests.empty_text') }}</p>
            <a href="{{ route('requests.create', array_filter(['category_id' => $filters['category'] ?? null, 'location_id' => $filters['location'] ?? null])) }}" class="so-btn so-btn-primary">{{ __('requests.post_cta') }}</a>
        </div>
    @else
        <div class="cr-list">
            @foreach($requests as $item)
                @include('partials.requests.card')
            @endforeach
        </div>
        {{ $requests->links('components.global-pagination') }}
    @endif
</div>
@endsection
