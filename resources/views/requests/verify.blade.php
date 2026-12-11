@extends('layouts.app')
@include('partials.requests.styles')

@include('partials.requests.submit-once')

@section('content')
<div class="container so-scope pb-5" style="max-width: 520px;">
    <div class="so-panel p-4 d-grid gap-3">
        <h1 class="h3 fw-bold mb-0">{{ __('requests.verify_title') }}</h1>
        <p class="so-lead mb-0">{{ __('requests.verify_text', ['email' => $email]) }}</p>

        <form method="POST" action="{{ route('requests.confirm') }}" class="cr-form" data-cr-form>
            @csrf
            <div class="cr-field">
                <label for="cr-code">{{ __('requests.verify_field') }}</label>
                <input id="cr-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required autofocus dir="ltr"
                    class="form-control cr-code @error('code') is-invalid @enderror">
                @error('code')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
            </div>
            <button type="submit" class="so-btn so-btn-primary">{{ __('requests.verify_submit') }}</button>
        </form>

        <p class="so-fine">{{ __('requests.verify_spam') }}</p>
        <div class="d-flex flex-wrap gap-2 justify-content-between">
            <form method="POST" action="{{ route('requests.resend') }}" class="m-0" data-cr-form>
                @csrf
                <button type="submit" class="so-btn so-btn-ghost">{{ __('requests.verify_resend') }}</button>
            </form>
            <a href="{{ route('requests.create') }}" class="so-btn so-btn-ghost">{{ __('requests.verify_change') }}</a>
        </div>
    </div>
</div>
@endsection
