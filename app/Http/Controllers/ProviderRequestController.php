<?php

namespace App\Http\Controllers;

use App\Models\CommunityRequest;
use App\Models\CommunityRequestReplyTemplate;
use App\Models\ServiceProvider;
use App\Services\CommunityRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

        $data = $request->validate([
            'template_id' => ['required', 'integer', Rule::exists('community_request_reply_templates', 'id')->where('is_active', true)],
        ], [
            'template_id.*' => __('requests.reply_template_invalid'),
        ], ['template_id' => __('requests.reply_choose')]);

        $template = CommunityRequestReplyTemplate::active()->find($data['template_id']);
        if (! $template) {
            throw ValidationException::withMessages(['template_id' => __('requests.reply_template_invalid')]);
        }

        $this->requests->reply($communityRequest, $provider, $template);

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
