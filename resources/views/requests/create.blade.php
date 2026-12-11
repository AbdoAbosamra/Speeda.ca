@extends('layouts.app')
@include('partials.requests.styles')

@section('content')
<div class="container so-scope pb-5">
    <div class="so-detail">
        <div class="so-panel p-4">
            <h1 class="mb-2">{{ __('requests.create_title') }}</h1>
            <p class="so-lead mb-4">{{ __('requests.create_subtitle') }}</p>

            <form method="POST" action="{{ route('requests.store') }}" class="cr-form" data-cr-form>
                @csrf
                {{-- Honeypot: hidden from people, filled in by bots. --}}
                <div class="so-hp" aria-hidden="true">
                    <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                <div class="cr-field">
                    <label for="cr-body">{{ __('requests.field_body') }}</label>
                    <textarea id="cr-body" name="body" rows="5" minlength="20" maxlength="2000" required dir="auto" aria-describedby="cr-body-hint"
                        class="form-control @error('body') is-invalid @enderror" placeholder="{{ __('requests.field_body_placeholder') }}">{{ old('body', $draft['body'] ?? '') }}</textarea>
                    @error('body')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    <p class="so-fine" id="cr-body-hint">{{ __('requests.field_body_hint') }}</p>
                </div>

                <div class="cr-row">
                    <div class="cr-field">
                        <label for="cr-category">{{ __('requests.field_category') }}</label>
                        <select id="cr-category" name="category_id" required class="form-select @error('category_id') is-invalid @enderror">
                            <option value="">{{ __('requests.choose') }}</option>
                            @foreach($categoryGroups as $group => $categories)
                                <optgroup label="{{ $group }}">
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected((int) old('category_id', $draft['category_id'] ?? 0) === $category->id)>{{ $category->localized_name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('category_id')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    </div>
                    <div class="cr-field">
                        <label for="cr-city">{{ __('requests.field_city') }}</label>
                        <select id="cr-city" name="location_id" required class="form-select @error('location_id') is-invalid @enderror">
                            <option value="">{{ __('requests.choose') }}</option>
                            @foreach($cityGroups as $cities)
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}" @selected((int) old('location_id', $draft['location_id'] ?? 0) === $city->id)>{{ $city->localized_name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                        @error('location_id')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    </div>
                </div>

                @auth
                    <p class="so-fine">{{ __('requests.posting_as', ['name' => auth()->user()->name]) }}</p>
                @else
                    <div class="cr-row">
                        <div class="cr-field">
                            <label for="cr-name">{{ __('requests.field_name') }}</label>
                            <input id="cr-name" type="text" name="author_name" minlength="2" maxlength="60" required autocomplete="name" aria-describedby="cr-name-hint"
                                class="form-control @error('author_name') is-invalid @enderror" value="{{ old('author_name', $draft['author_name'] ?? '') }}">
                            @error('author_name')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                            <p class="so-fine" id="cr-name-hint">{{ __('requests.field_name_hint') }}</p>
                        </div>
                        <div class="cr-field">
                            <label for="cr-email">{{ __('requests.field_email') }}</label>
                            <input id="cr-email" type="email" name="email" maxlength="255" required autocomplete="email" dir="ltr" aria-describedby="cr-email-hint"
                                class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $draft['email'] ?? '') }}">
                            @error('email')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                            <p class="so-fine" id="cr-email-hint">{{ __('requests.field_email_hint') }}</p>
                        </div>
                    </div>
                @endauth

                <div class="d-grid gap-2">
                    <button type="submit" class="so-btn so-btn-primary">{{ __('requests.submit') }}</button>
                    <p class="so-fine">{{ __('requests.review_note') }}
                        {{ __('requests.privacy_note') }} <a href="{{ route('privacy-policy') }}" target="_blank" rel="noopener">{{ __('requests.privacy_link') }}</a>.</p>
                </div>
            </form>
        </div>

        <aside class="so-panel p-4">
            <ol class="cr-steps">
                @foreach([1, 2, 3] as $step)
                    <li><div><b>{{ __("requests.how_{$step}_title") }}</b><span class="so-fine">{{ __("requests.how_{$step}_text") }}</span></div></li>
                @endforeach
            </ol>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // One tap, one request: a slow connection must not post twice.
    document.querySelector('[data-cr-form]')?.addEventListener('submit', function () {
        this.querySelector('[type=submit]').disabled = true;
    });
    window.addEventListener('pageshow', function () {
        const button = document.querySelector('[data-cr-form] [type=submit]');
        if (button) button.disabled = false;
    });
</script>
@endpush
