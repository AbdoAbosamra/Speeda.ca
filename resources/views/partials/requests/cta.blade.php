{{-- "Post your request" band. $query pre-fills the service and city. --}}
<div class="cr-cta">
    <div>
        <b>{{ $title ?? __('requests.post_yours') }}</b>
        <span class="so-fine">{{ __('requests.post_cta_hint') }}</span>
    </div>
    <a href="{{ route('requests.create', $query ?? []) }}" class="so-btn so-btn-primary">
        <i class="fas fa-pen-to-square" aria-hidden="true"></i> {{ __('requests.post_cta') }}
    </a>
</div>
