{{-- Community Requests styles, on top of the shared offers look (so-*). --}}
@include('partials.offers.styles')
@once
@push('styles')
<style>
    /* A grid column grows to its widest child unless told not to: no sideways scroll on phones. */
    .so-scope.d-grid { grid-template-columns: minmax(0, 1fr); }
    .cr-form { display: grid; gap: calc(18px * var(--pad, 1)); }
    .cr-field { display: grid; gap: calc(6px * var(--pad, 1)); }
    .cr-field > label { font-weight: 700; color: var(--so-ink); }
    .cr-field .form-control, .cr-field .form-select { border-radius: 12px; padding: calc(.75rem * var(--pad, 1)) calc(.9rem * var(--pad, 1)); border-color: #cbd5e1; }
    .cr-row { display: grid; grid-template-columns: 1fr 1fr; gap: calc(16px * var(--pad, 1)); }
    @media (max-width: 575.98px) { .cr-row { grid-template-columns: 1fr; } }
    /* dir="auto" reads an empty box as left-to-right: let the hint follow the page. */
    .cr-field textarea:placeholder-shown { direction: inherit; }
    .cr-code { font-size: 1.9rem; font-weight: 800; letter-spacing: .45em; text-align: center; padding: calc(.8rem * var(--pad, 1)) !important; }

    .cr-steps { list-style: none; margin: 0; padding: 0; display: grid; gap: calc(18px * var(--pad, 1)); counter-reset: cr; }
    .cr-steps li { display: grid; grid-template-columns: 34px 1fr; gap: calc(12px * var(--pad, 1)); counter-increment: cr; }
    .cr-steps li::before {
        content: counter(cr); width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center;
        background: var(--so-blue-soft); color: var(--so-blue); font-weight: 800;
    }
    .cr-steps b { display: block; color: var(--so-ink); }

    .cr-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: calc(16px * var(--pad, 1)); }
    .cr-card {
        position: relative; display: flex; flex-direction: column; gap: calc(10px * var(--pad, 1)); min-height: 208px; padding: calc(18px * var(--pad, 1));
        background: #fff; border: 1px solid var(--so-line); border-radius: 18px;
        transition: border-color .2s, box-shadow .2s;
    }
    .cr-card:hover { border-color: #93c5fd; box-shadow: 0 18px 34px -26px rgba(37, 99, 235, .6); }
    .cr-card h3 { font-size: 1rem; font-weight: 800; margin: 0; color: var(--so-ink); line-height: 1.4; }
    .cr-card h3 a { color: inherit !important; text-decoration: none; }
    .cr-card h3 a::after { content: ""; position: absolute; inset: 0; border-radius: 18px; }
    .cr-card p {
        margin: 0; color: var(--so-body); font-size: .92rem; line-height: 1.6; overflow-wrap: anywhere;
        display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
    }
    .cr-card footer { margin-top: auto; display: flex; justify-content: space-between; gap: calc(10px * var(--pad, 1)); flex-wrap: wrap; font-size: .8rem; color: var(--so-muted); }
    .cr-card footer b { color: var(--so-blue); font-weight: 700; }

    .cr-state { display: inline-block; font-size: .74rem; font-weight: 800; padding: .25rem calc(.65rem * var(--pad, 1)); border-radius: 999px; background: #ecfdf5; color: #047857; }
    .cr-state--off { background: #f1f5f9; color: #475569; }
    .cr-state--wait { background: #fef3c7; color: #92400e; }
    .cr-state--bad { background: #fee2e2; color: #991b1b; }

    /* ---------- One request: a conversation ---------- */
    .cr-page { padding-top: calc(20px * var(--pad, 1)); }
    .cr-crumb { margin-bottom: calc(14px * var(--pad, 1)); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .cr-crumb a { text-decoration: none; }
    .cr-main { display: grid; grid-template-columns: minmax(0, 1fr); gap: calc(18px * var(--pad, 1)); min-width: 0; }
    .cr-main > .so-panel { padding: calc(clamp(18px, 3vw, 28px) * var(--pad, 1)); }
    .cr-ask { display: grid; grid-template-columns: minmax(0, 1fr); gap: calc(16px * var(--pad, 1)); }
    .cr-asker { display: flex; align-items: center; gap: calc(12px * var(--pad, 1)); }
    .cr-asker > div { flex: 1; min-width: 0; }
    .cr-asker b { display: block; color: var(--so-ink); line-height: 1.3; overflow-wrap: anywhere; }
    .cr-asker .cr-state { flex: none; }
    .cr-avatar { flex: none; width: 46px; height: 46px; border-radius: 50%; display: grid; place-items: center; background: var(--so-blue); color: #fff; font-weight: 800; font-size: 1.1rem; }
    .so-detail .cr-ask h1 { font-size: clamp(1.35rem, 2.6vw, 1.85rem); line-height: 1.25; text-wrap: balance; }

    /* The words people wrote sit in a bubble, so Arabic on an English page
       (and the reverse) keeps its own side without looking misplaced. */
    .cr-body, .cr-reply-text { margin: 0; color: var(--so-body); overflow-wrap: anywhere; border-radius: 4px 16px 16px 16px; }
    [dir="rtl"] .cr-body, [dir="rtl"] .cr-reply-text { border-radius: 16px 4px 16px 16px; }
    .cr-ask .cr-body { padding: calc(16px * var(--pad, 1)) calc(18px * var(--pad, 1)); background: var(--so-blue-soft); color: var(--so-ink); }
    .cr-body { font-size: 1.08rem; line-height: 1.8; }
    .cr-reply-text { padding: calc(12px * var(--pad, 1)) calc(16px * var(--pad, 1)); background: var(--so-bg); line-height: 1.7; }

    .cr-join { display: flex; align-items: center; gap: calc(12px * var(--pad, 1)); padding: calc(14px * var(--pad, 1)) calc(18px * var(--pad, 1)); border: 1px dashed #93c5fd; border-radius: 14px; background: #fff; color: var(--so-blue-dk) !important; font-weight: 700; font-size: .94rem; text-decoration: none; }
    .cr-join:hover { background: var(--so-blue-soft); border-style: solid; }

    .cr-replies-head { display: flex; align-items: baseline; flex-wrap: wrap; gap: 4px calc(12px * var(--pad, 1)); justify-content: space-between; margin-bottom: calc(16px * var(--pad, 1)); }
    .cr-replies-head h2 { margin: 0; font-size: 1.15rem; font-weight: 800; color: var(--so-ink); }
    #cr-replies { scroll-margin-top: 110px; }
    .cr-reply { display: grid; grid-template-columns: minmax(0, 1fr); gap: calc(12px * var(--pad, 1)); padding: calc(20px * var(--pad, 1)) 0; border-top: 1px solid var(--so-line-2); scroll-margin-top: 110px; }
    .cr-reply:last-child { padding-bottom: 0; }
    .cr-reply-head { display: flex; gap: calc(12px * var(--pad, 1)); align-items: flex-start; }
    .cr-reply-head > div { min-width: 0; flex: 1; display: grid; gap: 4px; }
    .cr-reply-name { font-weight: 800; color: var(--so-ink); text-decoration: none; overflow-wrap: anywhere; }
    .cr-chips { display: flex; flex-wrap: wrap; gap: calc(6px * var(--pad, 1)); }
    .cr-chip { font-size: .74rem; font-weight: 700; background: var(--so-blue-soft); color: var(--so-blue-dk); border-radius: 999px; padding: .15rem calc(.6rem * var(--pad, 1)); }
    .cr-chip--lang { background: #f1f5f9; color: #334155; }
    .cr-actions { display: flex; flex-wrap: wrap; gap: calc(10px * var(--pad, 1)); }
    .cr-actions .so-btn { min-height: 44px; }
    .cr-actions .so-btn[disabled] { opacity: .6; cursor: progress; }
    .cr-empty { display: grid; justify-items: center; gap: calc(10px * var(--pad, 1)); padding: calc(22px * var(--pad, 1)) calc(12px * var(--pad, 1)); text-align: center; color: var(--so-muted); }
    .cr-empty i { font-size: 1.8rem; color: #93c5fd; }
    /* From 768px the answer lines up under the provider's name. */
    @media (min-width: 768px) {
        .cr-reply { padding-inline-start: 58px; }
        .cr-reply-head { margin-inline-start: -58px; }
    }
    @media (max-width: 575.98px) {
        .cr-actions .so-btn { flex: 1 1 auto; }
        .cr-side .cr-cta .so-btn, .cr-side > .so-btn, .cr-filter .so-btn { width: 100%; }
    }

    /* Share + replies row. Above the card's stretched link, or taps on it open the request. */
    .cr-post-actions { position: relative; z-index: 1; display: flex; align-items: center; gap: calc(8px * var(--pad, 1)); padding-top: calc(12px * var(--pad, 1)); border-top: 1px solid var(--so-line-2); }
    .cr-act {
        display: inline-flex; align-items: center; justify-content: center; gap: calc(7px * var(--pad, 1)); min-height: 44px; min-width: 44px; padding: 0 calc(14px * var(--pad, 1));
        border: 1px solid transparent; border-radius: 12px; background: transparent; color: #475569;
        font-size: .88rem; font-weight: 700; line-height: 1.2; text-decoration: none; cursor: pointer; white-space: nowrap;
        transition: background .2s, border-color .2s;
    }
    .cr-act:hover { background: var(--so-blue-soft); color: var(--so-blue-dk); }
    .cr-act:focus-visible, .cr-join:focus-visible { outline: 3px solid #93c5fd; outline-offset: 2px; }
    .cr-act i { font-size: 1.05rem; }
    .cr-act--wa { background: #ecfdf5; border-color: #a7f3d0; color: #047857 !important; }
    .cr-act--wa:hover { background: #d1fae5; }
    .cr-act--copy { padding: 0; border-color: var(--so-line); }
    .cr-act--comment { margin-inline-start: auto; }
    @media (max-width: 575.98px) {
        .cr-act { padding: 0 calc(11px * var(--pad, 1)); }
        .cr-act--copy { padding: 0; flex: none; }
        .cr-ask .cr-act--wa { flex: 1; white-space: normal; }
        .cr-ask .cr-act--comment span { display: none; }
    }
    .cr-act--comment em { font-style: normal; font-variant-numeric: tabular-nums; }
    .cr-toast {
        position: fixed; z-index: 1080; inset-inline: 0; bottom: 24px; margin: auto; width: fit-content; max-width: calc(100% - 32px);
        padding: calc(11px * var(--pad, 1)) calc(18px * var(--pad, 1)); border-radius: 12px; background: var(--so-ink, #0f172a); color: #fff; font-weight: 600; font-size: .92rem;
        opacity: 0; visibility: hidden; transform: translateY(8px); transition: opacity .2s, transform .2s, visibility .2s;
    }
    .cr-toast.is-on { opacity: 1; visibility: visible; transform: none; }
    @media (prefers-reduced-motion: reduce) { .cr-toast { transition: none; } }

    .cr-filter { display: flex; flex-wrap: wrap; gap: calc(10px * var(--pad, 1)); align-items: center; }
    .cr-filter .form-select { width: auto; min-width: 0; max-width: 100%; flex: 1 1 200px; border-radius: 12px; min-height: max(44px, calc(46px * var(--pad, 1))); }

    .cr-cta { display: flex; flex-wrap: wrap; gap: calc(14px * var(--pad, 1)) calc(24px * var(--pad, 1)); align-items: center; justify-content: space-between; padding: calc(18px * var(--pad, 1)) calc(24px * var(--pad, 1)); border-radius: 20px; background: var(--so-blue-soft); border: 1px solid var(--so-blue-line); }
    .cr-cta b { display: block; color: var(--so-ink); font-size: 1.08rem; }
    .cr-person { display: flex; gap: calc(12px * var(--pad, 1)); align-items: center; text-decoration: none; }
    .cr-person b { display: block; color: var(--so-ink); overflow-wrap: anywhere; }
</style>
@endpush
@endonce
