@extends('layouts.app')

@section('title', 'Reply templates')

@section('content')
<div class="admin-cms-page ao-page" dir="ltr">
    <div class="container-fluid px-4 px-xl-5 py-4 py-lg-5">
        <x-admin.header
            eyebrow="Community requests"
            title="Reply templates"
            subtitle="The ready-made replies providers pick from. Providers cannot type their own text, and a reply is published the moment it is sent — nothing waits for review."
        >
            <x-slot:actions>
                <a href="{{ route('admin.requests.index') }}" class="admin-btn admin-btn-secondary"><i class="fas fa-hand"></i><span>Customer requests</span></a>
            </x-slot:actions>
        </x-admin.header>

        <div class="rt-status {{ $activeCount > 0 ? 'is-ready' : 'is-warning' }}">
            <i class="fas {{ $activeCount > 0 ? 'fa-circle-check' : 'fa-triangle-exclamation' }}"></i>
            @if($activeCount > 0)
                <span>{{ $activeCount }} active template(s) available to providers. Each customer reads the reply in their request's language (French falls back to English).</span>
            @else
                <span>No active templates: providers cannot reply to any request until you add or activate one.</span>
            @endif
        </div>

        <x-admin.table-card>
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th style="width:1%;">#</th>
                        <th>Reply</th>
                        <th style="width:70px;">Order</th>
                        <th style="width:110px;">Status</th>
                        <th class="text-end" style="width:230px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($templates as $template)
                        <tr>
                            <td class="text-muted small">{{ $template->sort_order }}</td>
                            <td>
                                <div class="rt-bodies">
                                    <div dir="auto"><span class="rt-lang">AR</span> {{ $template->body_ar }}</div>
                                    <div dir="auto"><span class="rt-lang">EN</span> {{ $template->body_en }}</div>
                                    @if($template->body_fr)
                                        <div dir="auto"><span class="rt-lang">FR</span> {{ $template->body_fr }}</div>
                                    @else
                                        <div class="text-muted small"><span class="rt-lang">FR</span> — (English used)</div>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $template->sort_order }}</td>
                            <td>
                                <x-ui.badge
                                    :variant="$template->is_active ? 'success' : 'warning'"
                                    class="admin-badge {{ $template->is_active ? 'admin-badge-published' : 'admin-badge-draft' }}"
                                >
                                    {{ $template->is_active ? 'Active' : 'Hidden' }}
                                </x-ui.badge>
                            </td>
                            <td>
                                <div class="admin-row-actions">
                                    <button type="button" class="admin-icon-action"
                                        onclick='openTemplateModal(@json($template))'>
                                        <i class="fas fa-pen"></i>
                                        <span>Edit</span>
                                    </button>
                                    <form action="{{ route('admin.requests.templates.toggle', $template) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="admin-icon-action">
                                            <i class="fas {{ $template->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                            <span>{{ $template->is_active ? 'Hide' : 'Show' }}</span>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.requests.templates.destroy', $template) }}" method="POST"
                                        onsubmit="return confirm('Delete this template? Replies already sent keep their text.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-icon-action admin-icon-danger">
                                            <i class="fas fa-trash"></i>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ui.empty-state
                                    icon="fas fa-reply"
                                    title="No reply templates yet"
                                    description="Add ready-made replies so providers can answer community requests."
                                    class="admin-empty-state"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-admin.table-card>
    </div>
</div>

{{-- Create / Edit modal --}}
<div class="rt-modal-backdrop" id="templateModal" role="dialog" aria-modal="true" aria-labelledby="templateModalTitle">
    <div class="rt-modal">
        <div class="rt-modal-header">
            <h5 id="templateModalTitle">Add Reply Template</h5>
            <button type="button" class="rt-modal-close" onclick="closeTemplateModal()" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" id="templateForm" action="{{ route('admin.requests.templates.store') }}">
            @csrf
            <input type="hidden" name="_method" id="templateMethod" value="POST">
            <input type="hidden" name="template_id" id="templateId" value="{{ old('template_id') }}">

            @if($errors->any())
                <div class="rt-errors">
                    <strong><i class="fas fa-triangle-exclamation"></i> Please fix the following:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="rt-field">
                <label for="body_ar">Arabic text <span class="req">*</span></label>
                <textarea name="body_ar" id="body_ar" rows="3" maxlength="{{ \App\Models\CommunityRequestReplyTemplate::MAX_LENGTH }}" required dir="rtl">{{ old('body_ar') }}</textarea>
                <small class="rt-hint">Sent to customers whose request is in Arabic.</small>
            </div>

            <div class="rt-field">
                <label for="body_en">English text <span class="req">*</span></label>
                <textarea name="body_en" id="body_en" rows="3" maxlength="{{ \App\Models\CommunityRequestReplyTemplate::MAX_LENGTH }}" required>{{ old('body_en') }}</textarea>
                <small class="rt-hint">Sent to English requests, and used for French when no French text is written.</small>
            </div>

            <div class="rt-field">
                <label for="body_fr">French text <span class="opt">(optional)</span></label>
                <textarea name="body_fr" id="body_fr" rows="3" maxlength="{{ \App\Models\CommunityRequestReplyTemplate::MAX_LENGTH }}">{{ old('body_fr') }}</textarea>
            </div>

            <div class="rt-field-row">
                <div class="rt-field">
                    <label for="sort_order">Sort Order</label>
                    <input type="number" name="sort_order" id="sort_order" min="1" max="65535"
                           value="{{ old('sort_order', $nextSortOrder) }}" data-default="{{ $nextSortOrder }}">
                </div>
                <div class="rt-field rt-check">
                    <label class="rt-switch">
                        <input type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', true))>
                        <span>Active (providers can pick it)</span>
                    </label>
                </div>
            </div>

            <div class="rt-modal-actions">
                <button type="button" class="admin-btn admin-btn-secondary" onclick="closeTemplateModal()">Cancel</button>
                <button type="submit" class="admin-btn admin-btn-primary text-white">Save Template</button>
            </div>
        </form>
    </div>
</div>

<style>
    .rt-status {
        display: flex; align-items: center; gap: 0.6rem;
        padding: 0.85rem 1.15rem; margin-bottom: 1.5rem;
        border-radius: var(--sp-radius-lg); font-size: 0.9rem;
        border: 1px solid var(--sp-color-border);
    }
    .rt-status.is-ready { background: rgba(16, 185, 129, 0.08); border-color: rgba(16, 185, 129, 0.35); color: var(--sp-color-success); }
    .rt-status.is-warning { background: rgba(245, 158, 11, 0.08); border-color: rgba(245, 158, 11, 0.35); color: var(--sp-color-warning); }

    .rt-bodies { display: grid; gap: 0.35rem; font-size: 0.85rem; line-height: 1.5; max-width: 640px; }
    .rt-lang {
        display: inline-block; min-width: 24px; margin-inline-end: 0.35rem;
        font-size: 0.68rem; font-weight: 700; letter-spacing: 0.04em; text-align: center;
        color: var(--sp-color-text-subtle, #64748b);
        background: var(--sp-color-surface-muted, #f1f5f9);
        border-radius: 6px; padding: 0.05rem 0.3rem;
    }

    .rt-modal-backdrop {
        display: none; position: fixed; inset: 0; z-index: 1080;
        background: rgba(15, 31, 61, 0.55);
        align-items: center; justify-content: center; padding: 1.5rem;
    }
    .rt-modal-backdrop.open { display: flex; }
    .rt-modal {
        background: var(--sp-color-surface); border-radius: var(--sp-radius-xl);
        width: 100%; max-width: 620px; max-height: 90vh; overflow-y: auto;
        padding: 1.5rem; box-shadow: var(--sp-shadow-lg, 0 20px 60px rgba(15,31,61,0.3));
    }
    .rt-modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem; }
    .rt-modal-header h5 { margin: 0; font-weight: 700; color: var(--sp-color-text); }
    .rt-modal-close { background: none; border: none; cursor: pointer; color: var(--sp-color-text-subtle); font-size: 1.1rem; }

    .rt-errors {
        margin-bottom: 1rem; padding: 0.85rem 1rem; border-radius: var(--sp-radius-lg);
        background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.35);
        color: var(--sp-color-danger, #b91c1c); font-size: 0.875rem;
    }
    .rt-errors ul { margin: 0.4rem 0 0; padding-inline-start: 1.1rem; }

    .rt-field { margin-bottom: 1rem; }
    .rt-field label { display: block; margin-bottom: 0.35rem; font-size: 0.85rem; font-weight: 600; color: var(--sp-color-text-muted); }
    .rt-field .req { color: var(--sp-color-danger, #ef4444); }
    .rt-field .opt { color: var(--sp-color-text-subtle); font-weight: 400; }
    .rt-field input[type="number"],
    .rt-field textarea {
        width: 100%; padding: 0.6rem 0.85rem;
        border: 1px solid var(--sp-color-border-strong);
        border-radius: var(--sp-radius-lg);
        background: var(--sp-color-surface); color: var(--sp-color-text);
        font-size: 0.9375rem;
    }
    .rt-field textarea { resize: vertical; }
    .rt-hint { display: block; margin-top: 0.3rem; font-size: 0.78rem; color: var(--sp-color-text-subtle, #94a3b8); }
    .rt-field-row { display: flex; gap: 1rem; flex-wrap: wrap; }
    .rt-field-row .rt-field { flex: 1; min-width: 160px; }
    .rt-check { display: flex; align-items: flex-end; }
    .rt-switch { display: flex; align-items: center; gap: 0.5rem; cursor: pointer; }
    .rt-switch input { width: auto; }
    .rt-modal-actions { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.25rem; }
</style>

<script>
    function openTemplateModal(data = null) {
        const modal = document.getElementById('templateModal');
        const form = document.getElementById('templateForm');
        const title = document.getElementById('templateModalTitle');
        const method = document.getElementById('templateMethod');

        if (data) {
            title.textContent = 'Edit Reply Template';
            method.value = 'PATCH';
            form.action = '{{ url('admin/requests/templates') }}/' + data.id;
            document.getElementById('templateId').value = data.id;
            document.getElementById('body_ar').value = data.body_ar ?? '';
            document.getElementById('body_en').value = data.body_en ?? '';
            document.getElementById('body_fr').value = data.body_fr ?? '';
            document.getElementById('sort_order').value = data.sort_order ?? 1;
            document.getElementById('is_active').checked = !!data.is_active;
        } else {
            title.textContent = 'Add Reply Template';
            method.value = 'POST';
            form.action = '{{ route('admin.requests.templates.store') }}';
            form.reset();
            document.getElementById('templateId').value = '';
            const orderInput = document.getElementById('sort_order');
            orderInput.value = orderInput.dataset.default || 1;
            document.getElementById('is_active').checked = true;
        }

        modal.classList.add('open');
    }

    function closeTemplateModal() {
        document.getElementById('templateModal').classList.remove('open');
    }

    document.getElementById('templateModal').addEventListener('click', function (e) {
        if (e.target === this) closeTemplateModal();
    });

    @if($errors->any())
        document.addEventListener('DOMContentLoaded', function () {
            openTemplateModal();
            @if(old('_method') === 'PATCH' && old('template_id'))
                document.getElementById('templateMethod').value = 'PATCH';
                document.getElementById('templateForm').action = '{{ url('admin/requests/templates') }}/' + {{ (int) old('template_id') }};
                document.getElementById('templateModalTitle').textContent = 'Edit Reply Template';
            @endif
        });
    @endif
</script>
@endsection
