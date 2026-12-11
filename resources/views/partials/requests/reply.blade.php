{{-- A provider's reply with their card and contact buttons. --}}
@php
    $provider = $reply->serviceProvider;
    $name = $provider->localized_company_name ?? $provider->user->name;
    $reviews = (int) $provider->active_reviews_count;
    $profile = route('service-providers.show', $provider);
    // Old rows hold full names, newer ones codes.
    $languages = collect($provider->languages ?: [])
        ->map(fn ($l) => ['ar' => 'arabic', 'en' => 'english', 'fr' => 'french'][mb_substr(mb_strtolower((string) $l), 0, 2)] ?? null)
        ->filter()->unique();
@endphp
<article class="cr-reply" id="reply-{{ $reply->id }}">
    <div class="cr-reply-head">
        <a href="{{ $profile }}" class="so-logo" tabindex="-1" aria-hidden="true"><img src="{{ $provider->display_image_url }}" alt="" loading="lazy" onerror="this.onerror=null;this.src='{{ $provider->default_image_url }}';"></a>
        <div>
            <a href="{{ $profile }}" class="cr-reply-name">{{ $name }}</a>
            <span class="so-fine">
                {{ $provider->category?->localized_name }} · {{ $provider->location?->localized_name }}
                @if($reviews > 0 && (float) $provider->calculated_rating > 0)
                    · <i class="fas fa-star text-warning" aria-hidden="true"></i> {{ number_format((float) $provider->calculated_rating, 1) }}
                    ({{ trans_choice('requests.reviews_count', $reviews, ['count' => $reviews]) }})
                @endif
            </span>
            <div class="cr-chips">
                <span class="cr-chip">{{ __('requests.badge_provider') }}</span>
                @foreach($languages as $language)
                    <span class="cr-chip cr-chip--lang">{{ __('service_provider.' . $language) }}</span>
                @endforeach
            </div>
        </div>
    </div>
    <p class="cr-reply-text" dir="auto">{!! nl2br(e($reply->body)) !!}</p>
    <div class="cr-actions">
        @if($provider->whatsappDigits())
            <button type="button" class="so-btn so-btn-wa" data-reveal="{{ $provider->id }}" data-reveal-mode="whatsapp" data-reveal-source="request">
                <i class="fab fa-whatsapp" aria-hidden="true"></i> {{ __('requests.whatsapp') }}
            </button>
        @endif
        @if(\App\Support\WhatsApp::digits($provider->phone))
            <button type="button" class="so-btn so-btn-primary" data-reveal="{{ $provider->id }}" data-reveal-mode="call" data-reveal-source="request">
                <i class="fas fa-phone" aria-hidden="true"></i> {{ __('requests.call') }}
            </button>
        @endif
        <a href="{{ $profile }}" class="so-btn so-btn-ghost">{{ __('requests.full_profile') }}</a>
    </div>
</article>
