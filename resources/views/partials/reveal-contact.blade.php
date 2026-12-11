{{--
    The only way a visitor's browser gets a provider's number: the
    reveal-contact response carries it, so the HTML never does.

    speedaReveal(providerId, { source, mode: 'whatsapp' | 'call', onData })
    or a button: <button data-reveal="12" data-reveal-mode="call" data-reveal-source="...">
--}}
@once
@push('scripts')
<script>
    window.speedaReveal = async function (providerId, options) {
        options = options || {};
        const call = options.mode === 'call';
        const notify = (m) => (typeof window.showToast === 'function' ? window.showToast(m, 'error') : alert(m));
        const refreshMessage = @js(__('service_provider.contact_refresh_page'));
        const meta = document.querySelector('meta[name="csrf-token"]');
        // A page left open past the session lifetime holds a dead token (419).
        const freshToken = async () => {
            const t = (await (await fetch('/csrf-token', { headers: { 'Accept': 'application/json' } })).json()).token;
            if (t && meta) meta.setAttribute('content', t);
            return t;
        };
        let csrfToken = meta?.getAttribute('content') || await freshToken().catch(() => null);
        // keepalive lets the request finish after the tab switches to WhatsApp.
        const post = (url, body) => fetch(url, {
            method: 'POST', keepalive: true, body: JSON.stringify(body),
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        });
        if (!call) {
            post(`/service-providers/${providerId}/analytics/click`, { action_type: 'click_whatsapp', source_page: options.source }).catch(() => {});
        }

        try {
            const reveal = () => post(`/service-providers/${providerId}/reveal-contact`, {});
            let res = await reveal();
            if (res.status === 419) {
                csrfToken = await freshToken();
                res = await reveal();
            }
            if (res.status === 429) {
                notify(@js(__('service_provider.contact_limit_reached')));
                return;
            }
            if (!res.ok) {
                notify(refreshMessage);
                return;
            }
            const data = await res.json().catch(() => ({}));
            options.onData?.(data);
            const url = call ? data.tel_url : data.whatsapp_url;
            // Same tab: window.open after an await is blocked on iOS Safari.
            if (url) location.href = url;
        } catch (e) {
            notify(refreshMessage);
        }
    };

    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-reveal]');
        if (!button) return;
        const { reveal, revealMode, revealSource } = button.dataset;
        window.gtag?.('event', (revealMode === 'call' ? 'call_click_from_' : 'whatsapp_click_from_') + revealSource);
        button.disabled = true;
        await window.speedaReveal(reveal, {
            mode: revealMode, source: revealSource,
            // A computer often has no phone app: show the number too.
            onData: (data) => {
                if (revealMode !== 'call' || !data.tel_url) return;
                const number = document.createElement('bdi');
                number.dir = 'ltr';
                number.textContent = data.tel_url.replace('tel:', '');
                button.replaceChildren(button.querySelector('i'), ' ', number);
            },
        });
        button.disabled = false;
    });
</script>
@endpush
@endonce
