<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ErrorHelper;
use App\Http\Controllers\Controller;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestNotification;
use App\Models\CommunityRequestReply;
use App\Services\CommunityRequestReview;
use App\Traits\HandlesBulkActions;
use App\Traits\LogsAdminActions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Customers' community requests: the review queue, the request page and the
 * buttons that email people about them. Provider replies are picked from the
 * admin's ready-made templates and published at once, so they have no queue.
 */
class AdminCommunityRequestController extends Controller
{
    use HandlesBulkActions;
    use LogsAdminActions;

    public function __construct(private CommunityRequestReview $review)
    {
        $this->middleware(['auth', 'admin']);
    }

    public function index(Request $request): View
    {
        $status = $this->status($request, CommunityRequest::STATUSES);
        $search = trim((string) $request->query('q', ''));

        return view('admin.requests.index', [
            'status' => $status,
            'search' => $search,
            'counts' => $this->counts(CommunityRequest::query()),
            'requests' => CommunityRequest::with(['category', 'location', 'reviewer:id,name'])
                ->withActivityCounts()
                ->where('status', $status)
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('body', 'like', "%{$search}%")
                    ->orWhere('author_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")))
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function show(CommunityRequest $communityRequest): View
    {
        $communityRequest->load(['category', 'location', 'user', 'reviewer:id,name']);
        $shares = $communityRequest->shares()->selectRaw('channel, COUNT(*) as c')->groupBy('channel')->pluck('c', 'channel');

        return view('admin.requests.show', [
            'item' => $communityRequest,
            'replies' => $communityRequest->replies()
                ->with(['serviceProvider.user', 'replyTemplate:id,sort_order', 'reviewer:id,name'])
                ->latest('id')
                ->get(),
            'shares' => $shares,
            'newReplies' => $this->review->newReplies($communityRequest)->count(),
            'optedOut' => $this->review->customerOptedOut($communityRequest),
            'audiences' => $communityRequest->isOpen()
                ? collect(CommunityRequestReview::AUDIENCES)->map(fn ($label, $key) => [
                    'label' => $label,
                    'count' => $this->review->audienceQuery($communityRequest, $key)->count(),
                ])
                : collect(),
            'invited' => CommunityRequestNotification::where('community_request_id', $communityRequest->id)
                ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function decide(Request $request, CommunityRequest $communityRequest): RedirectResponse
    {
        return $this->handleDecision($request, $communityRequest);
    }

    public function destroy(CommunityRequest $communityRequest): RedirectResponse
    {
        $this->remove($communityRequest);
        ErrorHelper::flashNotification('Request deleted. Its public page is gone.', 'success');

        return redirect()->route('admin.requests.index');
    }

    public function destroyReply(CommunityRequestReply $reply): RedirectResponse
    {
        $this->remove($reply);
        ErrorHelper::flashNotification('Reply deleted.', 'success');

        return redirect()->back();
    }

    /** The email buttons. Nothing is emailed anywhere else. */
    public function email(Request $request, CommunityRequest $communityRequest): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'in:decision,replies,providers'],
            'audience' => ['required_if:email,providers', 'in:' . implode(',', array_keys(CommunityRequestReview::AUDIENCES))],
        ]);

        if ($data['email'] === 'providers') {
            $queued = $this->review->inviteProviders($communityRequest, $data['audience']);
            $this->logAction('email', $communityRequest, ['audience' => $data['audience'], 'providers' => $queued], $this->label($communityRequest));
            ErrorHelper::flashNotification($queued ? "Emailing {$queued} providers now." : 'Nobody new to email.', $queued ? 'success' : 'warning');

            return redirect()->back();
        }

        $result = $data['email'] === 'decision'
            ? $this->review->notifyDecision($communityRequest)
            : $this->review->notifyReplies($communityRequest);

        if ($result === CommunityRequestReview::SENT) {
            $this->logAction('email', $communityRequest, ['email' => $data['email']], $this->label($communityRequest));
        }
        [$message, $type] = [
            CommunityRequestReview::SENT => ['Email sent to the customer.', 'success'],
            CommunityRequestReview::NOTHING => ['Nothing new to send.', 'warning'],
            CommunityRequestReview::OPTED_OUT => ['Not sent: this customer unsubscribed.', 'warning'],
            CommunityRequestReview::FAILED => ['The email could not be sent. Please try again.', 'error'],
        ][$result];
        ErrorHelper::flashNotification($message, $type);

        return redirect()->back();
    }

    /* ==================== Bulk ==================== */

    public function bulk(Request $request)
    {
        return $this->runBulkAction($request, 'requests');
    }

    /** No bulk reject: each rejection needs its own reason. */
    protected function bulkActions(string $resource): array
    {
        return ['approve' => 'approved', 'delete' => __('admin.bulk_verb_deleted')];
    }

    protected function bulkQuery(string $resource): Builder
    {
        return CommunityRequest::query();
    }

    /** @return true|string */
    protected function applyBulkAction(string $resource, string $action, $model)
    {
        if ($action === 'delete') {
            $this->remove($model);

            return true;
        }

        return $this->applyDecision($model, CommunityRequestReview::APPROVE, null) ?: 'already decided, or its text changed: read it again';
    }

    /* ==================== Shared ==================== */

    private function handleDecision(Request $request, CommunityRequest $model): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:' . CommunityRequestReview::APPROVE . ',' . CommunityRequestReview::REJECT],
            'reason' => ['required_if:decision,' . CommunityRequestReview::REJECT, 'nullable', 'string', 'max:500'],
        ], ['reason.required_if' => 'Please write the reason. It is shown to the person.']);

        $done = $this->applyDecision($model, $data['decision'], $data['reason'] ?? null);
        ErrorHelper::flashNotification(
            $done ? ($data['decision'] === CommunityRequestReview::APPROVE ? 'Approved and now public.' : 'Rejected. It is not public.') : 'Not saved: this was already decided, or its text changed. Please read it again.',
            $done ? 'success' : 'warning',
        );

        return redirect()->back();
    }

    private function applyDecision(CommunityRequest $model, string $decision, ?string $reason): bool
    {
        $done = $this->review->decideRequest($model, $decision, auth()->user(), $reason);

        if ($done) {
            $this->logAction($decision === CommunityRequestReview::APPROVE ? 'approve' : 'reject', $model, array_filter(['reason' => $reason]), $this->label($model));
        }

        return $done;
    }

    private function remove(Model $model): void
    {
        // The log is kept for good: no names, emails or free text in it.
        $this->logAction('delete', $model, ['deleted' => array_filter($model->only(
            'id', 'status', 'category_id', 'location_id', 'community_request_id', 'service_provider_id',
        ))], $this->label($model));
        $model->delete();
    }

    private function label(Model $model): string
    {
        return ($model instanceof CommunityRequest ? 'Community request #' : 'Request reply #') . $model->id;
    }

    private function status(Request $request, array $allowed): string
    {
        $status = $request->query('status');

        return is_string($status) && in_array($status, $allowed, true) ? $status : CommunityRequest::STATUS_PENDING;
    }

    private function counts(Builder $query)
    {
        return $query->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
    }
}
