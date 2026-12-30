@extends('layouts.app')

@section('title', 'Community requests')

@section('content')
@php($tabs = ['pending' => ['Waiting for review', 'fa-hourglass-half'], 'approved' => ['Open (public)', 'fa-check'], 'closed' => ['Closed', 'fa-lock'], 'rejected' => ['Rejected', 'fa-ban']])
<div class="admin-cms-page ao-page" dir="ltr">
    <div class="container-fluid px-4 px-xl-5 py-4 py-lg-5">
        <x-admin.header
            eyebrow="Community requests"
            title="Customer requests"
            subtitle="What customers are looking for. Nothing is public and nobody is emailed until you decide."
        >
            <x-slot:actions>
                <a href="{{ route('admin.requests.templates.index') }}" class="admin-btn admin-btn-secondary"><i class="fas fa-reply"></i><span>Reply templates</span></a>
            </x-slot:actions>
        </x-admin.header>

        <div class="ao-toolbar">
            <nav class="ao-tabs" aria-label="Filter by status">
                @foreach($tabs as $key => [$label, $icon])
                    <a href="{{ route('admin.requests.index', array_filter(['status' => $key, 'q' => $search ?: null])) }}" class="{{ $status === $key ? 'is-active' : '' }}">
                        <i class="fas {{ $icon }}"></i> {{ $label }} <em>{{ $counts[$key] ?? 0 }}</em>
                    </a>
                @endforeach
            </nav>
            <form method="GET" class="ao-search" role="search">
                <input type="hidden" name="status" value="{{ $status }}">
                <i class="fas fa-magnifying-glass"></i>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search name, email or text" aria-label="Search requests">
            </form>
        </div>

        <x-admin.bulk-form
            :action="route('admin.requests.bulk')"
            label="requests"
            :actions="[
                'approve' => ['label' => 'Approve', 'icon' => 'fa-check', 'variant' => 'success'],
                'delete'  => ['label' => __('admin.delete'), 'icon' => 'fa-trash', 'variant' => 'danger', 'confirm' => __('admin.bulk_confirm_delete')],
            ]"
        >
            <div class="oc-list cq-list">
                <div class="oc-list-head">
                    <x-admin.bulk-checkbox master />
                    <span>Select all on this page</span>
                </div>
                @forelse($requests as $item)
                    <article class="oc-item">
                        <x-admin.bulk-checkbox :value="$item->id" />
                        <span class="oc-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($item->author_name ?: '?', 0, 1)) }}</span>
                        <div class="oc-main">
                            <div class="oc-meta">
                                <b>{{ $item->heading() }}</b>
                                <span class="oc-chip {{ $item->user_id ? '' : 'oc-chip--guest' }}">{{ $item->author_name ?: 'Anonymised' }}{{ $item->email ? ' · ' . $item->email : '' }}</span>
                                <span class="text-muted small">{{ $item->created_at->format('M j, Y H:i') }} · {{ strtoupper($item->locale) }}</span>
                            </div>
                            <p class="oc-body" dir="auto">{{ $item->body }}</p>
                            <div class="oc-offer small">
                                <a href="{{ route('admin.requests.show', $item) }}"><strong>Open: replies and emails</strong></a>
                                <span class="text-muted">· {{ $item->replies_count }} {{ Str::plural('reply', $item->replies_count) }}</span>
                                @php($shareCount = $item->whatsapp_shares_count + $item->copy_shares_count)
                                <span class="text-muted">· {{ $shareCount }} {{ Str::plural('share', $shareCount) }}</span>
                                @if($item->reviewer)<span class="text-muted">· by {{ $item->reviewer->name }} {{ $item->reviewed_at?->diffForHumans() }}</span>@endif
                            </div>
                        </div>
                        @include('admin.requests.partials.decide', ['model' => $item, 'decide' => route('admin.requests.decide', $item), 'destroy' => route('admin.requests.destroy', $item), 'deleteText' => 'Delete this request and its public page?'])
                    </article>
                @empty
                    <x-ui.empty-state
                        icon="far fa-hand"
                        :title="$status === 'pending' ? 'Nothing waiting for review' : 'No requests here'"
                        description="New customer requests appear in “Waiting for review”."
                        class="admin-empty-state"
                    />
                @endforelse
            </div>
        </x-admin.bulk-form>

        @if($requests->hasPages())
            <div class="mt-3">{{ $requests->links() }}</div>
        @endif
    </div>
</div>
@include('admin.requests.partials.styles')
@endsection
