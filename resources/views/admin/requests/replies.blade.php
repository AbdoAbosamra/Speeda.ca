@extends('layouts.app')

@section('title', 'Request replies')

@section('content')
@php($tabs = ['pending' => ['Waiting for review', 'fa-hourglass-half'], 'approved' => ['Approved (public)', 'fa-check'], 'rejected' => ['Rejected', 'fa-ban']])
<div class="admin-cms-page ao-page" dir="ltr">
    <div class="container-fluid px-4 px-xl-5 py-4 py-lg-5">
        <x-admin.header
            eyebrow="Community requests"
            title="Provider replies"
            subtitle="Providers' answers to customer requests. Nothing is public until you approve it here."
        >
            <x-slot:actions>
                <a href="{{ route('admin.requests.index') }}" class="admin-btn admin-btn-secondary"><i class="fas fa-hand"></i><span>Customer requests</span></a>
            </x-slot:actions>
        </x-admin.header>

        <div class="ao-toolbar">
            <nav class="ao-tabs" aria-label="Filter by status">
                @foreach($tabs as $key => [$label, $icon])
                    <a href="{{ route('admin.requests.replies', ['status' => $key]) }}" class="{{ $status === $key ? 'is-active' : '' }}">
                        <i class="fas {{ $icon }}"></i> {{ $label }} <em>{{ $counts[$key] ?? 0 }}</em>
                    </a>
                @endforeach
            </nav>
        </div>

        <x-admin.bulk-form
            :action="route('admin.requests.replies.bulk')"
            label="replies"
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
                @forelse($replies as $reply)
                    <article class="oc-item">
                        <x-admin.bulk-checkbox :value="$reply->id" />
                        <span class="oc-avatar" aria-hidden="true"><i class="fas fa-reply"></i></span>
                        @include('admin.requests.partials.reply', ['showRequest' => true])
                        @include('admin.requests.partials.decide', ['model' => $reply, 'decide' => route('admin.requests.replies.decide', $reply), 'destroy' => route('admin.requests.replies.destroy', $reply), 'deleteText' => 'Delete this reply for good? The provider cannot reply to this request again.'])
                    </article>
                @empty
                    <x-ui.empty-state
                        icon="far fa-comments"
                        :title="$status === 'pending' ? 'Nothing waiting for review' : 'No replies here'"
                        description="New provider replies appear in “Waiting for review”."
                        class="admin-empty-state"
                    />
                @endforelse
            </div>
        </x-admin.bulk-form>

        @if($replies->hasPages())
            <div class="mt-3">{{ $replies->links() }}</div>
        @endif
    </div>
</div>
@include('admin.requests.partials.styles')
@endsection
