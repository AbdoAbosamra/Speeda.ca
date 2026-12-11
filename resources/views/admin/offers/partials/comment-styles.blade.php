{{-- Moderation list: offer comments, community requests. --}}
@push('styles')
<style>
    .oc-list { background: #fff; border: 1px solid rgba(148, 163, 184, .2); border-radius: 18px; overflow: hidden; }
    .oc-list-head { display: flex; gap: .6rem; align-items: center; padding: .7rem 1.1rem; background: #f8fafc; border-bottom: 1px solid #eef2f6; font-size: .82rem; color: #64748b; }
    .oc-item { display: grid; grid-template-columns: auto auto minmax(0, 1fr) auto; gap: .9rem; align-items: start; padding: 1rem 1.1rem; border-bottom: 1px solid #eef2f6; }
    .oc-item:last-child { border-bottom: 0; }
    @media (max-width: 767.98px) { .oc-item { grid-template-columns: auto auto minmax(0, 1fr); } .oc-actions { grid-column: 1 / -1; justify-content: flex-start !important; } }
    .oc-avatar { width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; background: linear-gradient(135deg, #dbeafe, #c7d2fe); color: #3730a3; font-weight: 800; }
    .oc-meta { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; }
    .oc-meta b { color: #0f172a; }
    .oc-chip { font-size: .72rem; font-weight: 700; background: #eff6ff; color: #2563eb; border-radius: 999px; padding: .1rem .55rem; }
    .oc-chip--guest { background: #f1f5f9; color: #64748b; }
    .oc-body { margin: .35rem 0; color: #334155; white-space: pre-line; overflow-wrap: anywhere; background: #f8fafc; border-radius: 4px 14px 14px 14px; padding: .6rem .85rem; }
    .oc-approve { color: #059669 !important; border-color: #a7f3d0 !important; }
</style>
@endpush
