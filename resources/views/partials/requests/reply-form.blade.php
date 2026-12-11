{{-- A provider writes or edits their one reply. $item, $reply (or null). --}}
@php($state = ['pending' => 'cr-state--wait', 'rejected' => 'cr-state--bad'][$reply?->status] ?? '')
<form method="POST" action="{{ route('requests.reply', $item) }}" class="cr-form" id="reply">
    @csrf
    <div class="cr-field">
        <label for="cr-reply-{{ $item->id }}">
            {{ $reply ? __('requests.reply_edit_title') : __('requests.reply_title') }}
            @if($reply)<span class="cr-state {{ $state }} ms-1">{{ __('requests.reply_status_' . $reply->status) }}</span>@endif
        </label>
        @if($reply?->status === 'rejected' && $reply->rejection_reason)
            <p class="so-fine text-danger">{{ __('requests.reply_rejected_reason', ['reason' => $reply->rejection_reason]) }}</p>
        @endif
        <textarea id="cr-reply-{{ $item->id }}" name="body" rows="4" minlength="10" maxlength="{{ \App\Models\CommunityRequestReply::MAX_LENGTH }}" required dir="auto"
            class="form-control @error('body') is-invalid @enderror" placeholder="{{ __('requests.reply_placeholder') }}">{{ old('body', $reply?->body) }}</textarea>
        @error('body')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
        <p class="so-fine">{{ __('requests.reply_hint') }} {{ __('requests.reply_review_note') }}</p>
    </div>
    <div><button type="submit" class="so-btn so-btn-primary">{{ $reply ? __('requests.reply_update') : __('requests.reply_submit') }}</button></div>
</form>
