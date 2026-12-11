@extends('layouts.app')
@include('partials.requests.styles')
@include('partials.reveal-contact')

@php
    $url = route('requests.show', $item);
    $open = $item->isOpen();
    $providerName = fn ($provider) => $provider->localized_company_name ?? $provider->user->name;
@endphp

@push('json-ld')
    <script type="application/ld+json">{!! \App\Support\SafeJsonLd::encode([
        '@@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('requests.breadcrumb_home'), 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('requests.page_title'), 'item' => route('requests.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $item->heading(), 'item' => $url],
        ],
    ]) !!}</script>
    @if($indexable)
        <script type="application/ld+json">{!! \App\Support\SafeJsonLd::encode([
            '@@context' => 'https://schema.org',
            '@type' => 'QAPage',
            'mainEntity' => [
                '@type' => 'Question',
                'name' => $item->excerpt(110),
                'text' => $item->publicBody(),
                'inLanguage' => $item->locale,
                'answerCount' => $replies->count(),
                'datePublished' => $item->created_at->toIso8601String(),
                'author' => ['@type' => 'Person', 'name' => $item->publicName()],
                'suggestedAnswer' => $replies->map(fn ($reply) => [
                    '@type' => 'Answer',
                    'text' => $reply->body,
                    'url' => $url . '#reply-' . $reply->id,
                    'datePublished' => $reply->created_at->toIso8601String(),
                    'author' => [
                        '@type' => 'Organization',
                        'name' => $providerName($reply->serviceProvider),
                        'url' => route('service-providers.show', $reply->serviceProvider),
                    ],
                ])->all(),
            ],
        ]) !!}</script>
    @endif
@endpush

@section('content')
<div class="container so-scope pb-5">
    <nav class="so-fine mb-3" aria-label="breadcrumb">
        <a href="{{ route('home') }}" class="text-decoration-none">{{ __('requests.breadcrumb_home') }}</a> /
        <a href="{{ route('requests.index') }}" class="text-decoration-none">{{ __('requests.page_title') }}</a> /
        <span>{{ $item->heading() }}</span>
    </nav>

    <div class="so-detail">
        <div class="d-grid gap-3" style="min-width:0">
            <article class="so-panel p-4 d-grid gap-3">
                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                    <span class="cr-state {{ $open ? '' : 'cr-state--off' }}">{{ $open ? __('requests.status_open') : __('requests.status_closed') }}</span>
                    <span class="so-fine"><bdi>{{ __('requests.posted_by', ['name' => $item->publicName()]) }}</bdi> · <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->diffForHumans() }}</time></span>
                </div>
                <h1>{{ $item->heading() }}</h1>
                <p class="cr-body" dir="auto" lang="{{ $item->locale }}">{!! nl2br(e($item->publicBody())) !!}</p>
                @unless($open)
                    <p class="so-notice so-notice--muted mb-0">{{ __('requests.closed_text') }}</p>
                @endunless
                @if($ownerUrl)
                    <div><a href="{{ $ownerUrl }}" rel="nofollow" class="so-btn so-btn-ghost">{{ __('requests.manage_yours') }}</a></div>
                @endif
            </article>

            @if($ownReply?->trashed())
                <p class="so-notice so-notice--muted mb-0">{{ __('requests.reply_removed') }}</p>
            @elseif($canReply)
                <section class="so-panel p-4">@include('partials.requests.reply-form', ['reply' => $ownReply])</section>
            @elseif($open && ! auth()->check())
                <p class="so-fine px-1"><a href="{{ route('requests.reply.login', $item) }}" rel="nofollow">{{ __('requests.reply_login') }}</a></p>
            @endif

            <section class="so-panel p-4" aria-labelledby="cr-replies">
                <h2 class="h5 fw-bold mb-1" id="cr-replies">{{ __('requests.replies_title') }} ({{ $replies->count() }})</h2>
                @if($replies->isEmpty())
                    <p class="so-fine">{{ $open ? __('requests.no_replies') : __('requests.no_replies_closed') }}</p>
                @else
                    <p class="so-fine mb-3">{{ __('requests.not_verified') }}</p>
                    @foreach($replies as $reply)
                        @include('partials.requests.reply')
                    @endforeach
                @endif
            </section>
        </div>

        <aside class="so-side">
            @if($suggested->isNotEmpty())
                <section class="so-panel d-grid gap-3">
                    <h2 class="h6 fw-bold mb-0">{{ __('requests.suggested_title') }}</h2>
                    @foreach($suggested as $provider)
                        <a href="{{ route('service-providers.show', $provider) }}" class="cr-person">
                            <span class="so-logo"><img src="{{ $provider->display_image_url }}" alt="" loading="lazy" onerror="this.onerror=null;this.src='{{ $provider->default_image_url }}';"></span>
                            <span style="min-width:0">
                                <b>{{ $providerName($provider) }}</b>
                                <span class="so-fine">{{ $provider->category?->localized_name }}</span>
                            </span>
                        </a>
                    @endforeach
                </section>
            @endif
            <a href="{{ $listingUrl }}" class="so-btn so-btn-ghost">{{ __('requests.browse_similar', ['heading' => $item->heading()]) }}</a>

            <section class="so-panel d-grid gap-2">
                <h2 class="h6 fw-bold mb-0">{{ __('requests.share_title') }}</h2>
                <div class="cr-actions">
                    <a class="so-btn so-btn-wa" target="_blank" rel="noopener nofollow" href="https://wa.me/?text={{ rawurlencode($item->heading() . ' ' . $url) }}"><i class="fab fa-whatsapp" aria-hidden="true"></i> {{ __('requests.share_whatsapp') }}</a>
                    <a class="so-btn so-btn-ghost" target="_blank" rel="noopener nofollow" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($url) }}"><i class="fab fa-facebook" aria-hidden="true"></i> {{ __('requests.share_facebook') }}</a>
                </div>
            </section>

            @include('partials.requests.cta', ['query' => ['location_id' => $item->location_id]])
        </aside>
    </div>
</div>
@endsection

@if(session('community_replied'))
    @push('scripts')<script>window.gtag?.('event', 'reply');</script>@endpush
@endif
