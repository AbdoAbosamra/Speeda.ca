@extends('layouts.app')

@section('title', 'Community request #' . $item->id)

@section('content')
@php
    $canTell = ! $optedOut && $item->email;
    $emailUrl = route('admin.requests.email', $item);
@endphp
<div class="admin-cms-page ao-page" dir="ltr">
    <div class="container-fluid px-4 px-xl-5 py-4 py-lg-5">
        <x-admin.header eyebrow="Community requests" :title="$item->heading()" :subtitle="'Request #' . $item->id . ' · ' . $item->created_at->format('M j, Y H:i') . ' · ' . ucfirst($item->status)">
            <x-slot:actions>
                @if($item->isPublic())
                    <a href="{{ route('requests.show', $item) }}" target="_blank" rel="noopener" class="admin-btn admin-btn-secondary"><i class="fas fa-arrow-up-right-from-square"></i><span>Public page</span></a>
                @endif
                <a href="{{ route('admin.requests.index') }}" class="admin-btn admin-btn-secondary"><i class="fas fa-hand"></i><span>All requests</span></a>
            </x-slot:actions>
        </x-admin.header>

        <div class="oc-list cq-list mb-4">
            <article class="oc-item">
                <span class="oc-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($item->author_name ?: '?', 0, 1)) }}</span>
                <span></span>
                <div class="oc-main">
                    <div class="oc-meta">
                        <b>{{ $item->author_name ?: 'Anonymised' }}</b>
                        @if($item->email)<span class="oc-chip {{ $item->user_id ? '' : 'oc-chip--guest' }}">{{ $item->user_id ? 'Account' : 'Guest' }} · {{ $item->email }}</span>@endif
                        <span class="text-muted small">Shown publicly as “{{ $item->publicName() }}” · {{ strtoupper($item->locale) }}</span>
                    </div>
                    <p class="oc-body" dir="auto">{{ $item->body }}</p>
                    @if($item->isPublic())<div class="small text-muted"><i class="fas fa-share-nodes" aria-hidden="true"></i> Shared {{ $shares->sum() }} {{ Str::plural('time', $shares->sum()) }}: {{ $shares['whatsapp'] ?? 0 }} on WhatsApp, {{ $shares['copy'] ?? 0 }} by copying the link.</div>@endif
                    @if($item->rejection_reason)<div class="small text-danger" dir="auto">Reason: {{ $item->rejection_reason }}</div>@endif
                    @if($item->closes_at && $item->isOpen())<div class="small text-muted">Takes replies until {{ $item->closes_at->format('M j, Y') }}.</div>@endif
                </div>
                @include('admin.requests.partials.decide', ['model' => $item, 'decide' => route('admin.requests.decide', $item), 'destroy' => route('admin.requests.destroy', $item), 'deleteText' => 'Delete this request and its public page?'])
            </article>
        </div>

        <section class="ao-card p-4 mb-4">
            <h2 class="h5 fw-bold mb-1">Emails</h2>
            <p class="ao-hint">Emails go out only when you press a button here.</p>
            @if($optedOut)<p class="ao-error">This customer unsubscribed, so they cannot be emailed.</p>@endif

            @if(in_array($item->status, ['approved', 'rejected'], true))
                <div class="cq-mail">
                    <span>Tell the customer their request was <strong>{{ $item->status }}</strong></span>
                    @if($item->customer_notified_at)
                        <span class="ao-hint"><i class="fas fa-check"></i> Sent {{ $item->customer_notified_at->diffForHumans() }}</span>
                    @else
                        <form method="POST" action="{{ $emailUrl }}">@csrf<input type="hidden" name="email" value="decision">
                            <button type="submit" class="admin-btn admin-btn-primary" @disabled(! $canTell)><i class="fas fa-envelope"></i><span>Email the customer</span></button>
                        </form>
                    @endif
                </div>
            @endif

            @if($item->isPublic())
                <div class="cq-mail">
                    <span>Send the customer their new approved replies <strong>({{ $newReplies }})</strong></span>
                    <form method="POST" action="{{ $emailUrl }}">@csrf<input type="hidden" name="email" value="replies">
                        <button type="submit" class="admin-btn admin-btn-primary" @disabled(! $canTell || ! $newReplies)><i class="fas fa-envelope"></i><span>Email the replies</span></button>
                    </form>
                </div>
            @endif

            @foreach($audiences as $key => $audience)
                <div class="cq-mail">
                    <span>Invite providers to reply: {{ $audience['label'] }} <strong>({{ $audience['count'] }})</strong></span>
                    <form method="POST" action="{{ $emailUrl }}" onsubmit="return confirm(@js("Email {$audience['count']} providers about this request?"));">@csrf
                        <input type="hidden" name="email" value="providers"><input type="hidden" name="audience" value="{{ $key }}">
                        <button type="submit" class="admin-btn admin-btn-secondary" @disabled(! $audience['count'])><i class="fas fa-bullhorn"></i><span>Email them</span></button>
                    </form>
                </div>
            @endforeach

            @if($invited->isNotEmpty())
                <p class="ao-hint mb-0 mt-2">Providers invited so far: @foreach($invited as $state => $count){{ $count }} {{ $state }}{{ $loop->last ? '' : ', ' }}@endforeach. Each provider is emailed once at most.</p>
            @endif
        </section>

        <h2 class="h5 fw-bold">Replies ({{ $replies->count() }})</h2>
        <p class="ao-hint">Providers pick these from the admin's <a href="{{ route('admin.requests.templates.index') }}">reply templates</a>. They are published immediately — no approval needed.</p>
        <div class="oc-list cq-list">
            @forelse($replies as $reply)
                <article class="oc-item">
                    <span class="oc-avatar" aria-hidden="true"><i class="fas fa-reply"></i></span>
                    <span></span>
                    @include('admin.requests.partials.reply')
                    <div class="admin-row-actions oc-actions">
                        <form method="POST" action="{{ route('admin.requests.replies.destroy', $reply) }}" onsubmit="return confirm(@js('Delete this reply for good? The provider cannot reply to this request again.'));">
                            @csrf @method('DELETE')
                            <button type="submit" class="admin-icon-action admin-icon-danger" title="Delete" aria-label="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </article>
            @empty
                <x-ui.empty-state icon="far fa-comments" title="No replies yet" description="Providers' replies appear here." class="admin-empty-state" />
            @endforelse
        </div>
    </div>
</div>
@include('admin.requests.partials.styles')
@endsection
