@extends('layouts.app')
@include('partials.requests.styles')

@section('content')
<div class="container so-scope pb-5" style="max-width: 520px;">
    <div class="so-panel p-4 d-grid gap-3 text-center">
        @if($done)
            <p class="h5 fw-bold mb-0" role="status">{{ __('requests.unsubscribe_done') }}</p>
        @else
            <h1 class="h4 fw-bold mb-0">{{ __('requests.unsubscribe_title') }}</h1>
            <p class="so-lead mb-0">{{ __('requests.unsubscribe_text') }}</p>
            <form method="POST" action="{{ request()->fullUrl() }}">
                @csrf
                <button type="submit" class="so-btn so-btn-primary">{{ __('requests.unsubscribe_button') }}</button>
            </form>
        @endif
    </div>
</div>
@endsection
