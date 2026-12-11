{{-- One provider reply. $reply, optional $showRequest --}}
@php($provider = $reply->serviceProvider)
<div class="oc-main">
    <div class="oc-meta">
        <b>{{ $provider?->company_name ?: $provider?->user?->name }}</b>
        @if($provider)<a class="oc-chip" href="{{ route('service-providers.show', $provider) }}" target="_blank" rel="noopener">Profile</a>@endif
        <span class="ao-pill ao-pill--{{ $reply->status === 'approved' ? 'live' : $reply->status }}">{{ ucfirst($reply->status) }}</span>
        <span class="text-muted small">{{ $reply->updated_at->format('M j, Y H:i') }}</span>
    </div>
    <p class="oc-body" dir="auto">{{ $reply->body }}</p>
    <div class="oc-offer small">
        @if(! empty($showRequest))
            On <a href="{{ route('admin.requests.show', $reply->communityRequest) }}">{{ $reply->communityRequest->heading() }}</a>
            <span class="text-muted" dir="auto">· {{ $reply->communityRequest->excerpt(90) }}</span>
        @endif
        @if($reply->rejection_reason)<span class="text-danger" dir="auto">· Reason: {{ $reply->rejection_reason }}</span>@endif
        @if($reply->reviewer)<span class="text-muted">· by {{ $reply->reviewer->name }} {{ $reply->reviewed_at?->diffForHumans() }}</span>@endif
    </div>
</div>
