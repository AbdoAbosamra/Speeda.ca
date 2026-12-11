@extends('layouts.app')
@include('partials.requests.styles')

@section('content')
@php
    $open = $item->isOpen();
    $state = match (true) {
        $open => 'approved',
        $item->isPublic() => 'closed',
        default => $item->status,
    };
@endphp
<div class="container so-scope pb-5" style="max-width: 640px;">
    <div class="so-panel p-4 d-grid gap-3">
        <h1 class="h3 fw-bold mb-0">{{ __('requests.owner_title') }}</h1>
        <p class="fw-bold mb-0">{{ $item->heading() }}</p>
        <p class="cr-body" dir="auto" lang="{{ $item->locale }}">{!! nl2br(e($item->publicBody())) !!}</p>
        <p class="so-notice so-notice--muted mb-0">{{ __('requests.owner_' . $state, [
            'date' => $item->closes_at?->locale(app()->getLocale())->isoFormat('LL'),
            'reason' => $item->rejection_reason,
        ]) }}</p>
        @if($item->isPublic())
            <div class="cr-actions">
                <a href="{{ route('requests.show', $item) }}" class="so-btn so-btn-primary">{{ __('requests.owner_view') }} · {{ trans_choice('requests.replies_count', $item->public_replies_count, ['count' => $item->public_replies_count]) }}</a>
                @if($open)
                    <form method="POST" action="{{ $closeUrl }}" class="m-0" onsubmit="return confirm(@js(__('requests.owner_close_confirm')))">
                        @csrf
                        <button type="submit" class="so-btn so-btn-ghost">{{ __('requests.owner_close') }}</button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
