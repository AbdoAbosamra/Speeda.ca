{{--
    Google Analytics 4 — the only Google tag on the site.

    - Loaded with gtag.js directly. Do NOT also add a GA4 tag inside a Google Tag
      Manager container, or every page view is counted twice.
    - Off unless GA_MEASUREMENT_ID is set (production only).
    - Never on admin pages, for admin users, or on pages whose URL carries a
      secret (password reset, email verification, unsubscribe links, PDF export).
    - Consent Mode v2: analytics cookies stay off until the visitor accepts;
      advertising signals are always denied. Until then Google only receives
      cookieless, anonymous pings.
    - URLs are cleaned before they leave the browser: only an allow-list of
      query parameters is kept, emails/phone numbers typed in a search are
      redacted, and token paths are masked. No user id is ever sent.
--}}
@php
    $gaMeasurementId = config('services.google_analytics.measurement_id');
    $gaEnabled = $gaMeasurementId
        && ! request()->routeIs(
            'admin.*',
            'password.*',
            'verification.*',
            'google.*',
            'email.unsubscribe',
            'requests.owner',
            'requests.unsubscribe',
            'service-providers.analytics.export-pdf',
        )
        && ! (auth()->check() && auth()->user()->isAdmin());
@endphp
@if($gaEnabled)
<script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($gaMeasurementId) }}"></script>
<script>
(function () {
    var MEASUREMENT_ID = @json($gaMeasurementId);
    var CONSENT_KEY = 'speeda_analytics_consent';
    var KEEP_PARAMS = /^(utm_[a-z_]+|gclid|page|search|category|category_id|location|location_id|src|source)$/;
    var SECRET_PATHS = /^\/(reset-password|verify-email|email\/unsubscribe)(\/|$)/;
    var LOOKS_PERSONAL = /@|\d[\d\s().+-]{6,}\d/;

    window.dataLayer = window.dataLayer || [];
    function gtag() { window.dataLayer.push(arguments); }
    window.gtag = gtag;

    function readCookieChoice() {
        try {
            var prefix = CONSENT_KEY + '=';
            var entry = document.cookie.split(';').map(function (part) { return part.trim(); })
                .find(function (part) { return part.indexOf(prefix) === 0; });
            if (!entry) { return null; }
            var choice = decodeURIComponent(entry.substring(prefix.length));
            return choice === 'granted' || choice === 'denied' ? choice : null;
        } catch (e) {
            return null;
        }
    }

    function persistCookieChoice(choice) {
        try {
            var cookie = CONSENT_KEY + '=' + encodeURIComponent(choice)
                + '; Max-Age=31536000; Path=/; SameSite=Lax';
            var hostname = window.location.hostname.toLowerCase();
            if (hostname === 'speeda.ca' || hostname.endsWith('.speeda.ca')) {
                cookie += '; Domain=.speeda.ca';
            }
            if (window.location.protocol === 'https:') {
                cookie += '; Secure';
            }
            document.cookie = cookie;
        } catch (e) {}
    }

    function storedChoice() {
        var cookieChoice = readCookieChoice();
        if (cookieChoice !== null) { return cookieChoice; }

        try {
            var choice = window.localStorage.getItem(CONSENT_KEY);
            if (choice === 'granted' || choice === 'denied') {
                // Migrate existing choices to a first-party cookie so they work across Speeda subdomains.
                persistCookieChoice(choice);
                return choice;
            }
        } catch (e) {}

        return null;
    }

    function cleanUrl(raw) {
        var url;
        try { url = new URL(raw, window.location.origin); } catch (e) { return undefined; }
        if (url.origin !== window.location.origin) {
            return url.origin + '/';
        }
        var path = url.pathname;
        var secret = path.match(SECRET_PATHS);
        if (secret) {
            return url.origin + '/' + secret[1] + '/redacted';
        }
        var kept = [];
        url.searchParams.forEach(function (value, key) {
            if (KEEP_PARAMS.test(key)) {
                kept.push(encodeURIComponent(key) + '=' + encodeURIComponent(LOOKS_PERSONAL.test(value) ? 'redacted' : value));
            }
        });
        return url.origin + path + (kept.length ? '?' + kept.join('&') : '');
    }

    gtag('consent', 'default', {
        analytics_storage: storedChoice() === 'granted' ? 'granted' : 'denied',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied'
    });
    gtag('set', 'ads_data_redaction', true);

    // The cleaned URLs must be 'set' BEFORE gtag('js'): the Google tag sends
    // its automatic page_view as soon as it starts, and it ignores a
    // page_location passed only to 'config'. Exactly one page_view per page.
    gtag('set', {
        page_location: cleanUrl(window.location.href),
        page_referrer: document.referrer ? cleanUrl(document.referrer) : ''
    });
    gtag('js', new Date());
    gtag('config', MEASUREMENT_ID, {
        allow_google_signals: false,
        allow_ad_personalization_signals: false
    });

    function clearGaCookies() {
        var host = window.location.hostname;
        document.cookie.split(';').forEach(function (part) {
            var name = part.split('=')[0].trim();
            if (name === '_ga' || name.indexOf('_ga_') === 0) {
                ['', host, '.' + host, '.' + host.replace(/^www\./, '')].forEach(function (domain) {
                    document.cookie = name + '=; Max-Age=0; path=/' + (domain ? '; domain=' + domain : '');
                });
            }
        });
    }

    function saveChoice(choice) {
        persistCookieChoice(choice);
        try { window.localStorage.setItem(CONSENT_KEY, choice); } catch (e) {}
        gtag('consent', 'update', { analytics_storage: choice });
        if (choice === 'denied') {
            clearGaCookies();
        }
    }

    var TEXT = {
        message: @json(__('home.analytics_consent_message')),
        privacy: @json(__('home.privacy_policy')),
        privacyUrl: @json(route('privacy-policy')),
        accept: @json(__('home.accept')),
        decline: @json(__('home.cookie_decline')),
        title: @json(__('home.cookie_title'))
    };

    function showBanner() {
        if (document.getElementById('speeda-consent')) { return; }
        var box = document.createElement('div');
        box.id = 'speeda-consent';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-live', 'polite');
        box.setAttribute('aria-label', TEXT.title);
        box.style.cssText = 'position:fixed;inset-inline:16px;bottom:16px;z-index:2147483000;max-width:560px;margin-inline:auto;'
            + 'background:#fff;color:#1f2937;border:1px solid #e5e7eb;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.15);'
            + 'padding:16px;font:14px/1.5 system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif;';

        var text = document.createElement('p');
        text.style.cssText = 'margin:0 0 12px;';
        text.textContent = TEXT.message + ' ';
        var link = document.createElement('a');
        link.href = TEXT.privacyUrl;
        link.textContent = TEXT.privacy;
        link.style.cssText = 'color:#2563eb;text-decoration:underline;';
        text.appendChild(link);

        var row = document.createElement('div');
        row.style.cssText = 'display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;';
        function button(label, primary, choice) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = label;
            b.setAttribute('data-consent', choice);
            b.style.cssText = 'cursor:pointer;border-radius:8px;padding:8px 18px;font:inherit;font-weight:600;border:1px solid '
                + (primary ? '#2563eb;background:#2563eb;color:#fff;' : '#d1d5db;background:#fff;color:#374151;');
            b.addEventListener('click', function () { saveChoice(choice); box.remove(); });
            return b;
        }
        row.appendChild(button(TEXT.decline, false, 'denied'));
        row.appendChild(button(TEXT.accept, true, 'granted'));

        box.appendChild(text);
        box.appendChild(row);
        document.body.appendChild(box);
    }

    window.speedaCookieSettings = showBanner;

    if (storedChoice() === null) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', showBanner);
        } else {
            showBanner();
        }
    }
})();
</script>
@endif
