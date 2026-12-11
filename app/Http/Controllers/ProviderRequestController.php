<?php

namespace App\Http\Controllers;

use App\Models\CommunityRequest;
use App\Models\CommunityRequestReply;
use App\Models\ServiceProvider;
use App\Services\CommunityRequestService;
use App\Support\ContactText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Community requests as a provider sees them: the ones that fit, and replying. */
class ProviderRequestController extends Controller
{
    public function __construct(private CommunityRequestService $requests)
    {
    }

    public function index(Request $request): View
    {
        $provider = $this->provider($request);
        \Artesaos\SEOTools\Facades\SEOTools::metatags()->setRobots('noindex, nofollow');

        return view('requests.for-provider', [
            'requests' => $this->requests->openFor($provider)
                ->with(['category', 'location', 'replies' => fn ($q) => $q->withTrashed()->where('service_provider_id', $provider->id)])
                ->withCount('publicReplies')
                ->latest('id')
                ->paginate(12),
        ]);
    }

    public function reply(Request $request, CommunityRequest $communityRequest): RedirectResponse
    {
        $provider = $this->provider($request);
        abort_unless($communityRequest->isPublic(), 404);

        $request->merge(['body' => trim((string) $request->input('body'))]);
        $data = $request->validate([
            'body' => ['required', 'string', 'min:10', 'max:' . CommunityRequestReply::MAX_LENGTH, function ($attribute, $value, $fail) {
                if (ContactText::containsContact($value)) {
                    $fail(__('requests.reply_contact_refused'));
                }
            }],
        ], [], ['body' => __('requests.reply_edit_title')]);

        $this->requests->reply($communityRequest, $provider, $data['body']);

        return redirect()->back()
            ->with('success', __('requests.reply_sent'))
            ->with('community_replied', true);
    }

    public function login(CommunityRequest $communityRequest): RedirectResponse
    {
        $page = route('requests.show', $communityRequest);
        if (auth()->check()) {
            return redirect()->to($page);
        }
        session()->put('url.intended', $page);

        return redirect()->to(route('login') . '?tab=login');
    }

    private function provider(Request $request): ServiceProvider
    {
        $provider = $request->user()->serviceProvider;
        abort_unless($provider?->is_active, 403, __('requests.reply_providers_only'));

        return $provider;
    }
}
