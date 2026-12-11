@extends('emails.community.layout')

@php
    $button = 'display:inline-block;padding:14px 26px;background:#2563EB;color:#ffffff;font-weight:700;border-radius:12px;text-decoration:none;';
    $quote = 'margin:0 0 20px;padding:14px 18px;background:#F8FAFC;border-radius:12px;color:#334155;';
    $public = route('requests.show', $item);
    $toCustomer = $type !== 'provider';
@endphp

@section('content')
    @if($toCustomer)
        <p style="margin:0 0 12px;">{{ __('requests.mail_hello', ['name' => $item->author_name]) }}</p>
    @endif
    <p style="margin:0 0 16px;">{{ __("requests.mail_{$type}_text") }}</p>

    @if($type === 'replies')
        @foreach($replies as $reply)
            <div style="{{ $quote }}">
                <strong style="color:#0F1F3D;">{{ $reply->serviceProvider->localized_company_name ?? $reply->serviceProvider->user->name }}</strong>
                <div dir="auto">{!! nl2br(e($reply->body)) !!}</div>
            </div>
        @endforeach
        <p style="margin:0 0 20px;"><a href="{{ $public }}#cr-replies" style="{{ $button }}">{{ __('requests.mail_open_request') }}</a></p>
    @elseif($type === 'rejected')
        <div style="{{ $quote }}" dir="auto">{!! nl2br(e($item->rejection_reason)) !!}</div>
        <p style="margin:0 0 20px;"><a href="{{ route('requests.create') }}" style="{{ $button }}">{{ __('requests.post_cta') }}</a></p>
    @else
        <div style="{{ $quote }}">
            <strong style="color:#0F1F3D;">{{ $item->heading() }}</strong>
            <div dir="auto">{{ $item->excerpt(300) }}</div>
        </div>
        <p style="margin:0 0 20px;"><a href="{{ $public }}" style="{{ $button }}">{{ $toCustomer ? __('requests.owner_view') : __('requests.mail_provider_cta') }}</a></p>
    @endif

    @if($ownerUrl)
        <p style="margin:0;font-size:14px;"><a href="{{ $ownerUrl }}" style="color:#2563EB;">{{ __('requests.manage_yours') }}</a> · {{ __('requests.mail_link_note') }}</p>
    @endif
@endsection

@section('footer', $toCustomer ? __('requests.mail_footer_customer') : __('requests.mail_footer_provider'))
