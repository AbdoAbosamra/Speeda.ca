<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ErrorHelper;
use App\Http\Controllers\Controller;
use App\Models\CommunityRequestReplyTemplate;
use App\Traits\LogsAdminActions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Ready-made replies providers pick from when answering a community request.
 * Providers cannot type their own text and nothing is reviewed: what the
 * admin writes here is what customers read.
 */
class AdminCommunityRequestTemplateController extends Controller
{
    use LogsAdminActions;

    public function __construct()
    {
        $this->middleware(['auth', 'admin']);
    }

    public function index(): View
    {
        $templates = CommunityRequestReplyTemplate::ordered()->get();

        return view('admin.requests.templates', [
            'templates' => $templates,
            'activeCount' => $templates->where('is_active', true)->count(),
            'nextSortOrder' => (int) $templates->max('sort_order') + 1,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        try {
            $template = CommunityRequestReplyTemplate::create($validated);
            $this->logCreate($template, 'Reply template #' . $template->id);
            ErrorHelper::flashNotification('Reply template created.', 'success');
        } catch (\Throwable $e) {
            $error = ErrorHelper::handle($e);
            ErrorHelper::flashNotification($error['message'], $error['type']);

            return redirect()->back()->withInput();
        }

        return redirect()->route('admin.requests.templates.index');
    }

    public function update(Request $request, CommunityRequestReplyTemplate $template): RedirectResponse
    {
        $validated = $this->validated($request);

        try {
            $oldValues = $template->getOriginal();
            $template->update($validated);
            $this->logUpdate($template, $oldValues, 'Reply template #' . $template->id);
            ErrorHelper::flashNotification('Reply template updated. Replies already sent keep their old text.', 'success');
        } catch (\Throwable $e) {
            $error = ErrorHelper::handle($e);
            ErrorHelper::flashNotification($error['message'], $error['type']);

            return redirect()->back()->withInput();
        }

        return redirect()->route('admin.requests.templates.index');
    }

    public function toggle(CommunityRequestReplyTemplate $template): RedirectResponse
    {
        try {
            $template->update(['is_active' => ! $template->is_active]);
            $this->logAction($template->is_active ? 'activate' : 'deactivate', $template, null, 'Reply template #' . $template->id);
            ErrorHelper::flashNotification(
                $template->is_active ? 'Reply template is now available to providers.' : 'Reply template hidden from providers.',
                'success',
            );
        } catch (\Throwable $e) {
            $error = ErrorHelper::handle($e);
            ErrorHelper::flashNotification($error['message'], $error['type']);
        }

        return redirect()->route('admin.requests.templates.index');
    }

    public function destroy(CommunityRequestReplyTemplate $template): RedirectResponse
    {
        try {
            // Replies already sent keep their copied text.
            $this->logDelete($template, 'Reply template #' . $template->id);
            $template->delete();
            ErrorHelper::flashNotification('Reply template deleted. Replies already sent are unchanged.', 'success');
        } catch (\Throwable $e) {
            $error = ErrorHelper::handle($e);
            ErrorHelper::flashNotification($error['message'], $error['type']);
        }

        return redirect()->route('admin.requests.templates.index');
    }

    /** @return array{body_ar: string, body_en: string, body_fr: ?string, is_active: bool, sort_order: int} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'body_ar' => ['required', 'string', 'min:10', 'max:' . CommunityRequestReplyTemplate::MAX_LENGTH],
            'body_en' => ['required', 'string', 'min:10', 'max:' . CommunityRequestReplyTemplate::MAX_LENGTH],
            'body_fr' => ['nullable', 'string', 'min:10', 'max:' . CommunityRequestReplyTemplate::MAX_LENGTH],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ], [], [
            'body_ar' => 'Arabic text',
            'body_en' => 'English text',
            'body_fr' => 'French text',
        ]);

        return [
            'body_ar' => trim($data['body_ar']),
            'body_en' => trim($data['body_en']),
            'body_fr' => isset($data['body_fr']) && trim($data['body_fr']) !== '' ? trim($data['body_fr']) : null,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => max(1, (int) ($data['sort_order'] ?? 1)),
        ];
    }
}
