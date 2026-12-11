@extends('layouts.app')
@include('partials.requests.styles')

@section('content')
<div class="container so-scope pb-5 d-grid gap-4">
    <header>
        <h1 class="h3 fw-bold mb-1">{{ __('requests.for_you_title') }}</h1>
        <p class="so-fine">{{ __('requests.for_you_subtitle') }}</p>
    </header>

    @if($requests->isEmpty())
        <div class="so-panel p-5 text-center">
            <p class="mb-3">{{ __('requests.for_you_empty') }}</p>
            <a href="{{ route('requests.index') }}" class="so-btn so-btn-ghost">{{ __('requests.view_all') }}</a>
        </div>
    @else
        <div class="cr-list">
            @foreach($requests as $item)
                @php($reply = $item->replies->first())
                <div class="d-grid gap-1">
                    @include('partials.requests.card')
                    @if($reply && ! $reply->trashed())
                        <span class="so-fine px-2">{{ __('requests.reply_edit_title') }}: {{ __('requests.reply_status_' . $reply->status) }}</span>
                    @endif
                </div>
            @endforeach
        </div>
        {{ $requests->links('components.global-pagination') }}
    @endif
</div>
@endsection
