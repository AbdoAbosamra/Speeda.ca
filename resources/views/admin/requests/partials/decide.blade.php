{{-- Approve, reject (with a reason) and delete. $model, $decide and $destroy (URLs), $deleteText --}}
<div class="admin-row-actions oc-actions">
    @if(! in_array($model->status, ['approved', 'closed'], true))
        <form method="POST" action="{{ $decide }}">
            @csrf @method('PATCH')
            <input type="hidden" name="decision" value="approved">
            <input type="hidden" name="seen_at" value="{{ now()->timestamp }}">
            <button type="submit" class="admin-icon-action oc-approve"><i class="fas fa-check"></i><span>Approve</span></button>
        </form>
    @endif
    @if(! in_array($model->status, ['rejected', 'closed'], true))
        <details class="cq-reject">
            <summary class="admin-icon-action"><i class="fas fa-ban"></i><span>Reject</span></summary>
            <form method="POST" action="{{ $decide }}">
                @csrf @method('PATCH')
                <input type="hidden" name="decision" value="rejected">
                <input type="hidden" name="seen_at" value="{{ now()->timestamp }}">
                <label class="ao-label" for="reason-{{ $model->getTable() }}-{{ $model->id }}">Reason (the person will read it)</label>
                <textarea id="reason-{{ $model->getTable() }}-{{ $model->id }}" name="reason" rows="3" maxlength="500" required dir="auto" class="form-control"></textarea>
                <button type="submit" class="admin-btn admin-btn-secondary mt-2">Reject</button>
            </form>
        </details>
    @endif
    <form method="POST" action="{{ $destroy }}" onsubmit="return confirm(@js($deleteText));">
        @csrf @method('DELETE')
        <button type="submit" class="admin-icon-action admin-icon-danger" title="Delete" aria-label="Delete"><i class="fas fa-trash"></i></button>
    </form>
</div>
