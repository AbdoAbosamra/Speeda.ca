{{-- Share + replies row under a request. $item, optional $repliesCount and $full (the long labels on the request's own page). --}}
@php
    $url = route('requests.show', $item);
    $commentCount = $repliesCount ?? (int) ($item->public_replies_count ?? 0);
@endphp
<div class="cr-post-actions" data-share-track="{{ route('requests.share', $item) }}">
    <a class="cr-act cr-act--wa" data-share="whatsapp" target="_blank" rel="noopener nofollow" href="{{ $item->whatsappShareUrl() }}" aria-label="{{ __('requests.share_whatsapp') }}" title="{{ __('requests.share_whatsapp') }}">
        <i class="fab fa-whatsapp" aria-hidden="true"></i>
        <span>{{ empty($full) ? __('requests.share_action') : __('requests.share_whatsapp') }}</span>
    </a>
    <button type="button" class="cr-act cr-act--copy" data-share="copy" data-url="{{ $url }}" aria-label="{{ __('requests.share_copy') }}" title="{{ __('requests.share_copy') }}">
        <i class="fas fa-link" aria-hidden="true"></i>
    </button>
    <a class="cr-act cr-act--comment" href="{{ $url }}#cr-replies" aria-label="{{ __('requests.comment_action') }} ({{ $commentCount }})" title="{{ __('requests.comment_action') }}">
        <i class="far fa-comment" aria-hidden="true"></i>
        @if(! empty($full))<span>{{ __('requests.comment_action') }}</span>@endif
        <em>{{ $commentCount }}</em>
    </a>
</div>

@once
@push('scripts')
<div class="cr-toast" role="status" aria-live="polite" id="cr-toast"></div>
<script>
    (function () {
        const toast = document.getElementById('cr-toast');
        let timer;
        const say = (text) => {
            toast.textContent = text;
            toast.classList.add('is-on');
            clearTimeout(timer);
            timer = setTimeout(() => toast.classList.remove('is-on'), 2200);
        };
        // Fire-and-forget: counting must never get in the way of sharing.
        const count = (button) => fetch(button.closest('[data-share-track]').dataset.shareTrack, {
            method: 'POST', keepalive: true, body: JSON.stringify({ channel: button.dataset.share }),
            headers: {
                'Content-Type': 'application/json', 'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
        }).catch(() => {});

        document.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-share]');
            if (!button) return;
            if (button.dataset.share === 'copy') {
                try {
                    await navigator.clipboard.writeText(button.dataset.url);
                } catch (e) {
                    // No clipboard access (plain http, old browser): let them copy it by hand.
                    if (window.prompt(@js(__('requests.share_copy')), button.dataset.url) !== null) count(button);
                    return;
                }
                say(@js(__('requests.share_copied')));
            }
            count(button);
        });
    })();
</script>
@endpush
@endonce
