@extends('layouts.app')
@include('partials.requests.styles')

@section('content')
<div class="container so-scope pb-5" style="max-width: 560px;">
    <div class="so-panel p-5 d-grid gap-3 text-center">
        <i class="fas fa-circle-check text-success" style="font-size: 3rem;" aria-hidden="true"></i>
        <h1 class="h3 fw-bold mb-0">{{ __('requests.thanks_title') }}</h1>
        <p class="so-lead mb-2">{{ __('requests.thanks_text') }}</p>
        <a href="{{ route('requests.index') }}" class="so-btn so-btn-ghost">{{ __('requests.thanks_browse') }}</a>
    </div>
</div>
@endsection

@push('scripts')
<script>window.gtag?.('event', 'post_request');</script>
@endpush
