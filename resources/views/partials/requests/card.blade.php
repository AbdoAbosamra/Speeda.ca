{{-- One request in a list. Expects category, location and public_replies_count. --}}
@php($replies = (int) $item->public_replies_count)
<article class="cr-card">
    <div class="d-flex justify-content-between align-items-start gap-2">
        <h3><a href="{{ route('requests.show', $item) }}">{{ $item->heading() }}</a></h3>
        <span class="cr-state {{ $item->isOpen() ? '' : 'cr-state--off' }}">{{ $item->isOpen() ? __('requests.status_open') : __('requests.status_closed') }}</span>
    </div>
    <p dir="auto" lang="{{ $item->locale }}">{{ $item->excerpt(180) }}</p>
    <footer>
        <span><bdi>{{ $item->publicName() }}</bdi> · {{ $item->created_at->diffForHumans() }}</span>
        <b>{{ trans_choice('requests.replies_count', $replies, ['count' => $replies]) }}</b>
    </footer>
</article>
