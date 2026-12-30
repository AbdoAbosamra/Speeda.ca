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
<div class="container so-scope cr-page pb-5">
    <nav class="so-fine cr-crumb" aria-label="breadcrumb">
        <a href="{{ route('home') }}">{{ __('requests.breadcrumb_home') }}</a> /
        <a href="{{ route('requests.index') }}">{{ __('requests.page_title') }}</a> /
        <span>{{ $item->heading() }}</span>
    </nav>

    <div class="so-detail">
        <div class="cr-main">
            <article class="so-panel cr-ask">
                <div class="cr-asker">
                    <span class="cr-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($item->publicName(), 0, 1)) }}</span>
                    <div>
                        <b><bdi>{{ $item->publicName() }}</bdi></b>
                        <time class="so-fine" datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->diffForHumans() }}</time>
                    </div>
                    <span class="cr-state {{ $open ? '' : 'cr-state--off' }}">{{ $open ? __('requests.status_open') : __('requests.status_closed') }}</span>
                </div>
                <h1>{{ $item->heading() }}</h1>
                <p class="cr-body" dir="auto" lang="{{ $item->locale }}">{!! nl2br(e($item->publicBody())) !!}</p>
                @unless($open)
                    <p class="so-notice so-notice--muted mb-0">{{ __('requests.closed_text') }}</p>
                @endunless
                @if($ownerUrl)
                    <div><a href="{{ $ownerUrl }}" rel="nofollow" class="so-btn so-btn-ghost">{{ __('requests.manage_yours') }}</a></div>
                @endif
                @include('partials.requests.actions', ['item' => $item, 'repliesCount' => $replies->count(), 'full' => true])
            </article>

            @if($ownReply?->trashed())
                <p class="so-notice so-notice--muted mb-0">{{ __('requests.reply_removed') }}</p>
            @elseif($canReply)
                <section class="so-panel">@include('partials.requests.reply-form', ['reply' => $ownReply])</section>
            @elseif($open && ! auth()->check())
                <a href="{{ route('requests.reply.login', $item) }}" rel="nofollow" class="cr-join"><i class="fas fa-reply" aria-hidden="true"></i> {{ __('requests.reply_login') }}</a>
            @endif

            <section class="so-panel" aria-labelledby="cr-replies">
                <div class="cr-replies-head">
                    <h2 id="cr-replies">{{ __('requests.replies_title') }} ({{ $replies->count() }})</h2>
                    @if($replies->isNotEmpty())<p class="so-fine">{{ __('requests.not_verified') }}</p>@endif
                </div>
                @if($replies->isEmpty())
                    <p class="cr-empty mb-0"><i class="far fa-comments" aria-hidden="true"></i> {{ $open ? __('requests.no_replies') : __('requests.no_replies_closed') }}</p>
                @else
                    @foreach($replies as $reply)
                        @include('partials.requests.reply')
                    @endforeach
                @endif
            </section>
        </div>

        <aside class="so-side cr-side">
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

            @include('partials.requests.cta', ['query' => ['location_id' => $item->location_id]])
        </aside>
    </div>
</div>
@endsection

@if(session('community_replied'))
    @push('scripts')<script>window.gtag?.('event', 'reply');</script>@endpush
@endif

@if($canReply && ! $ownReply?->trashed())
    @push('scripts')
    <script>
        // Comment icon: a provider lands straight on the reply picker; anyone
        // else just scrolls down to the replies.
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.cr-act--comment')) return;
            const form = document.getElementById('reply');
            const select = form?.querySelector('select[name="template_id"]');
            if (!select) return;
            e.preventDefault();
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            select.focus({ preventScroll: true });
        });
    </script>
    @endpush
@endif
