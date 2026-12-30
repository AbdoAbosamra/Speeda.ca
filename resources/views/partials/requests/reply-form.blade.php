{{-- A provider picks one of the admin's ready-made replies. $item, $reply (or null), $templates. --}}
@php
    $templates = $templates ?? collect();
    $selected = (int) old('template_id', $reply?->community_request_reply_template_id);
@endphp
<form method="POST" action="{{ route('requests.reply', $item) }}" class="cr-form" id="reply">
    @csrf
    <div class="cr-field">
        <label for="cr-reply-{{ $item->id }}">
            {{ $reply ? __('requests.reply_edit_title') : __('requests.reply_title') }}
        </label>
        @if($reply && ! $reply->trashed())
            <p class="so-fine mb-2">{{ __('requests.reply_current') }}: <bdi>{{ $reply->body }}</bdi></p>
        @endif
        @if($templates->isEmpty())
            <p class="so-notice so-notice--muted mb-0">{{ __('requests.reply_templates_empty') }}</p>
        @else
            <select id="cr-reply-{{ $item->id }}" name="template_id" required
                class="form-control @error('template_id') is-invalid @enderror" dir="auto">
                <option value="">{{ __('requests.reply_choose') }}</option>
                @foreach($templates as $template)
                    <option value="{{ $template->id }}" @selected($selected === $template->id)>{{ $template->localized_body }}</option>
                @endforeach
            </select>
            @error('template_id')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
            <p class="so-fine">{{ __('requests.reply_hint') }} {{ __('requests.reply_review_note') }}</p>
        @endif
    </div>
    @if($templates->isNotEmpty())
        <div><button type="submit" class="so-btn so-btn-primary">{{ $reply ? __('requests.reply_update') : __('requests.reply_submit') }}</button></div>
    @endif
</form>
