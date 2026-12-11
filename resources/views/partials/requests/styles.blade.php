{{-- Community Requests styles, on top of the shared offers look (so-*). --}}
@include('partials.offers.styles')
@once
@push('styles')
<style>
    .cr-form { display: grid; gap: 18px; }
    .cr-field { display: grid; gap: 6px; }
    .cr-field > label { font-weight: 700; color: var(--so-ink); }
    .cr-field .form-control, .cr-field .form-select { border-radius: 12px; padding: .75rem .9rem; border-color: #cbd5e1; }
    .cr-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    @media (max-width: 575.98px) { .cr-row { grid-template-columns: 1fr; } }
    /* dir="auto" reads an empty box as left-to-right: let the hint follow the page. */
    .cr-field textarea:placeholder-shown { direction: inherit; }
    .cr-code { font-size: 1.9rem; font-weight: 800; letter-spacing: .45em; text-align: center; padding: .8rem !important; }

    .cr-steps { list-style: none; margin: 0; padding: 0; display: grid; gap: 18px; counter-reset: cr; }
    .cr-steps li { display: grid; grid-template-columns: 34px 1fr; gap: 12px; counter-increment: cr; }
    .cr-steps li::before {
        content: counter(cr); width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center;
        background: var(--so-blue-soft); color: var(--so-blue); font-weight: 800;
    }
    .cr-steps b { display: block; color: var(--so-ink); }

    .cr-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 16px; }
    .cr-card {
        position: relative; display: flex; flex-direction: column; gap: 10px; min-height: 208px; padding: 18px;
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
    .cr-card footer { margin-top: auto; display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: .8rem; color: var(--so-muted); }
    .cr-card footer b { color: var(--so-blue); font-weight: 700; }

    .cr-state { display: inline-block; font-size: .74rem; font-weight: 800; padding: .25rem .65rem; border-radius: 999px; background: #ecfdf5; color: #047857; }
    .cr-state--off { background: #f1f5f9; color: #475569; }
    .cr-state--wait { background: #fef3c7; color: #92400e; }
    .cr-state--bad { background: #fee2e2; color: #991b1b; }

    .cr-body { margin: 0; font-size: 1.08rem; line-height: 1.8; color: var(--so-body); overflow-wrap: anywhere; }

    .cr-reply { display: grid; gap: 12px; padding: 18px 0; border-top: 1px solid var(--so-line-2); scroll-margin-top: 90px; }
    .cr-reply-head { display: flex; gap: 12px; align-items: flex-start; }
    .cr-reply-head > div { min-width: 0; flex: 1; display: grid; gap: 4px; }
    .cr-reply-name { font-weight: 800; color: var(--so-ink); text-decoration: none; overflow-wrap: anywhere; }
    .cr-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .cr-chip { font-size: .74rem; font-weight: 700; background: var(--so-blue-soft); color: var(--so-blue-dk); border-radius: 999px; padding: .15rem .6rem; }
    .cr-chip--lang { background: #f1f5f9; color: #334155; }
    .cr-reply-text { margin: 0; color: var(--so-body); line-height: 1.7; overflow-wrap: anywhere; }
    .cr-actions { display: flex; flex-wrap: wrap; gap: 10px; }
    .cr-actions .so-btn { min-height: 44px; }
    .cr-actions .so-btn[disabled] { opacity: .6; cursor: progress; }

    .cr-filter { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    .cr-filter .form-select { width: auto; flex: 1 1 200px; border-radius: 12px; min-height: 46px; }

    .cr-cta { display: flex; flex-wrap: wrap; gap: 14px 24px; align-items: center; justify-content: space-between; padding: 18px 24px; border-radius: 20px; background: var(--so-blue-soft); border: 1px solid var(--so-blue-line); }
    .cr-cta b { display: block; color: var(--so-ink); font-size: 1.08rem; }
    .cr-person { display: flex; gap: 12px; align-items: center; text-decoration: none; }
    .cr-person b { display: block; color: var(--so-ink); overflow-wrap: anywhere; }
</style>
@endpush
@endonce
