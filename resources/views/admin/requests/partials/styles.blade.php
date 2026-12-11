@include('admin.offers.partials.styles')
@include('admin.offers.partials.comment-styles')
@push('styles')
<style>
    .cq-reject { display: inline-block; position: relative; }
    .cq-reject > summary { list-style: none; cursor: pointer; }
    .cq-reject > summary::-webkit-details-marker { display: none; }
    .cq-reject[open] > form { position: absolute; z-index: 30; right: 0; top: calc(100% + 6px); width: min(320px, 78vw); display: block !important; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1rem; box-shadow: 0 24px 48px -20px rgba(15, 23, 42, .45); }
    @media (max-width: 767.98px) { .cq-reject[open] > form { right: auto; left: 0; } }
    /* The reject box must be able to hang out of its row. */
    .oc-list.cq-list { overflow: visible; }
    .cq-mail { display: flex; gap: .75rem; align-items: center; justify-content: space-between; flex-wrap: wrap; padding: .8rem 0; border-top: 1px solid #eef2f6; }
    .cq-mail:first-of-type { border-top: 0; }
</style>
@endpush
