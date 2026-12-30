<?php

namespace App\Http\Controllers;

use App\Domain\SEO\Services\SeoMetaService;
use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestReplyTemplate;
use App\Models\CommunityRequestShare;
use App\Models\Location;
use App\Models\User;
use App\Services\CategoryCacheService;
use App\Services\CommunityRequestService;
use App\Services\EmailCodeService;
use App\Services\LocationCacheService;
use App\Services\OfferTrackingService;
use App\Support\MergedCategoryFilters;
use App\Support\SignupLocations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public side of Community Requests: the list, one request, posting (with the
 * email code) and the customer's own signed page.
 */
class CommunityRequestController extends Controller
{
    /** Session key: the request waiting for its email code. */
    private const DRAFT = 'community_draft';

    public function __construct(
        private CommunityRequestService $requests,
        private EmailCodeService $codes,
        private SeoMetaService $seo,
    ) {
    }

    private const PER_PAGE = 18;

    /* ==================== Reading ==================== */

    public function index(Request $request): View
    {
        $filters = array_filter([
            'category' => $request->integer('category') ?: null,
            'location' => $request->integer('location') ?: null,
        ]);
        $filtered = fn (Builder $query) => $query
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['location'] ?? null, fn ($q, $id) => $q->where('location_id', $id));

        $requests = $filtered(CommunityRequest::visible())
            ->with(['category', 'location'])
            ->withCount('publicReplies')
            ->orderByRaw("CASE WHEN status = 'approved' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // A thin page (few real answers) is for people, not for Google.
        $thin = $requests->isEmpty() || ($filters && $filtered(CommunityRequest::indexable())->count() < 5);
        $page = $requests->currentPage();

        $this->seo->applyPage(
            __('requests.meta_title'),
            __('requests.meta_description'),
            route('requests.index', $filters + ($page > 1 ? ['page' => $page] : [])),
            null,
            $thin ? 'noindex, follow' : 'index, follow',
        );

        // Only choices that lead somewhere.
        $used = CommunityRequest::visible()->get(['category_id', 'location_id']);

        return view('requests.index', [
            'requests' => $requests,
            'filters' => $filters,
            'categories' => Category::whereIn('id', $used->pluck('category_id')->unique())->get()->sortBy->localized_name,
            'cities' => Location::whereIn('id', $used->pluck('location_id')->unique())->get()->sortBy->localized_name,
        ]);
    }

    public function show(Request $request, string $key): View|RedirectResponse
    {
        $item = CommunityRequest::withTrashed()->with(['category', 'location'])->findOrFail((int) $key);

        abort_if($item->trashed(), 410);
        abort_unless($item->isPublic(), 404);
        // Closed long ago and nobody answered: gone for good.
        abort_unless(CommunityRequest::visible()->whereKey($item->id)->exists(), 410);

        if ($key !== $item->getRouteKey()) {
            $query = $request->server('QUERY_STRING');

            return redirect()->to(route('requests.show', $item) . ($query ? "?{$query}" : ''), 301);
        }

        $replies = $item->publicReplies()
            ->with(['serviceProvider' => fn ($q) => $q->with(['user', 'category', 'location'])->withCount('activeReviews')])
            ->oldest('id')
            ->get();
        $indexable = CommunityRequest::indexable()->whereKey($item->id)->exists();

        $this->seo->applyPage(
            $item->excerpt(60) . ' · ' . $item->heading(),
            $item->excerpt(150) . ' ' . trans_choice('requests.replies_count', $replies->count(), ['count' => $replies->count()]),
            route('requests.show', $item),
            null,
            $indexable ? 'index, follow' : 'noindex, follow',
            // One language only: a translated menu is not a translated page.
            false,
        );

        $provider = $request->user()?->serviceProvider;
        $canReply = (bool) ($provider?->is_active && $item->isOpen() && $item->user_id !== $provider->user_id);

        return view('requests.show', [
            'item' => $item,
            'replies' => $replies,
            'indexable' => $indexable,
            'htmlLang' => $item->locale,
            'suggested' => $this->requests->suggestedProviders($item, $replies->pluck('service_provider_id')->all()),
            'listingUrl' => $this->requests->listingUrl($item),
            'ownerUrl' => $item->user_id && $item->user_id === $request->user()?->id ? $this->requests->ownerUrl($item) : null,
            'canReply' => $canReply,
            'ownReply' => $provider ? $item->replies()->withTrashed()->where('service_provider_id', $provider->id)->first() : null,
            'templates' => $canReply ? CommunityRequestReplyTemplate::active()->ordered()->get() : collect(),
        ]);
    }

    /**
     * The browser reports a press of a share button. Admins and bots are not
     * counted; the same visitor pressing again within 10 minutes is one share.
     */
    public function share(Request $request, CommunityRequest $communityRequest, OfferTrackingService $visitor): JsonResponse
    {
        $channel = $request->validate(['channel' => ['required', Rule::in(CommunityRequestShare::CHANNELS)]])['channel'];
        abort_unless($communityRequest->isPublic(), 404);

        $hash = $visitor->sessionHash();
        $recorded = $visitor->shouldTrack()
            && Cache::add("request_share:{$channel}:{$communityRequest->id}:{$hash}", 1, now()->addMinutes(10));
        if ($recorded) {
            $communityRequest->shares()->create(['channel' => $channel, 'session_hash' => $hash]);
        }

        return response()->json(['recorded' => $recorded]);
    }

    /** The customer's own page: signed link from an email, no login. */
    public function owner(CommunityRequest $communityRequest): View
    {
        $this->seo->applyPage(__('requests.owner_title'), null, route('requests.index'), null, 'noindex, nofollow', false);

        return view('requests.owner', [
            'item' => $communityRequest->load(['category', 'location'])->loadCount('publicReplies'),
            'closeUrl' => URL::temporarySignedRoute('requests.close', now()->addDays(30), $communityRequest),
        ]);
    }

    public function close(CommunityRequest $communityRequest): RedirectResponse
    {
        $this->requests->close($communityRequest);

        return redirect()->to($this->requests->ownerUrl($communityRequest))->with('success', __('requests.owner_close_done'));
    }

    /**
     * Guests' opt-out from request emails (accounts use email.unsubscribe).
     * GET only shows the button: mail scanners open links on their own.
     */
    public function unsubscribe(Request $request, string $hash): View
    {
        if ($request->isMethod('post')) {
            DB::table('community_email_suppressions')->insertOrIgnore(['email_hash' => $hash]);
        }
        $this->seo->applyPage(__('requests.unsubscribe_title'), null, route('requests.index'), null, 'noindex, nofollow', false);

        return view('requests.unsubscribe', ['done' => $request->isMethod('post')]);
    }

    /* ==================== Posting ==================== */

    public function create(Request $request): View
    {
        $this->seo->applyPage(__('requests.create_title'), __('requests.create_subtitle'), route('requests.create'));

        return view('requests.create', $this->choices() + [
            // "Change my request" on the code page comes back here.
            'draft' => $request->session()->get(self::DRAFT, []) + [
                'category_id' => $this->mainServiceId($request->integer('category_id') ?: null),
                'location_id' => $request->integer('location_id'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request, $user);
        $email = $user?->email ?? $data['email'];

        // Only Google proves an address: registering as a provider stamps
        // email_verified_at without checking anything.
        $proven = $user?->google_id && $user->email_verified_at;
        if ($proven || $this->codes->isTrusted($request, $email)) {
            return $this->publish($data, $user);
        }

        // Kept even when the code is refused, so nothing typed is lost.
        $old = $request->session()->get(self::DRAFT, []);
        $request->session()->put(self::DRAFT, $data + ['email' => $email]
            // Same email, edited text: the code already sent still works.
            + (($old['email'] ?? null) === $email ? array_intersect_key($old, ['token' => 1]) : []));

        return $this->sendCode($request, $email) ?? redirect()->route('requests.verify');
    }

    public function verify(Request $request): View|RedirectResponse
    {
        $draft = $this->draft($request);
        if (! $draft) {
            return redirect()->route('requests.create');
        }

        $this->seo->applyPage(__('requests.verify_title'), null, route('requests.verify'), null, 'noindex, nofollow', false);

        return view('requests.verify', ['email' => $draft['email']]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $draft = $this->draft($request);
        if (! $draft) {
            return redirect()->route('requests.create');
        }

        // Arabic and Persian keyboards type their own digits.
        $code = preg_replace('/\D/', '', strtr((string) $request->input('code'), array_combine(
            mb_str_split('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'),
            [...range(0, 9), ...range(0, 9)],
        )));

        if (! $this->codes->check($draft['token'], $draft['email'], $code)) {
            return redirect()->route('requests.verify')->withErrors(['code' => __('requests.code_wrong')]);
        }

        return $this->publish($draft, $request->user())->withCookie($this->codes->trustCookie($draft['email']));
    }

    public function resend(Request $request): RedirectResponse
    {
        $draft = $this->draft($request);
        if (! $draft) {
            return redirect()->route('requests.create');
        }

        return $this->sendCode($request, $draft['email'])
            ?? redirect()->route('requests.verify')->with('success', __('requests.code_sent'));
    }

    public function thanks(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('community_posted')) {
            return redirect()->route('requests.create');
        }

        $this->seo->applyPage(__('requests.thanks_title'), null, route('requests.thanks'), null, 'noindex, nofollow', false);

        return view('requests.thanks');
    }

    private function publish(array $data, ?User $user): RedirectResponse
    {
        $this->requests->publish($data, $user);
        session()->forget(self::DRAFT);

        return redirect()->route('requests.thanks')->with('community_posted', true);
    }

    /** Null when the code is on its way, else the page that explains why not. */
    private function sendCode(Request $request, string $email): ?RedirectResponse
    {
        $result = $this->codes->send($email, (string) $request->ip());

        if ($result['status'] === EmailCodeService::SENT) {
            $request->session()->put(self::DRAFT . '.token', $result['token']);

            return null;
        }

        // A code already on its way still works: stay on its page.
        $page = $this->draft($request) ? 'requests.verify' : 'requests.create';

        return redirect()->route($page)->with('error', __('requests.code_' . $result['status']));
    }

    /** The waiting request, only when it belongs to the person asking. */
    private function draft(Request $request): ?array
    {
        $draft = $request->session()->get(self::DRAFT);
        $email = $request->user()?->email;

        return isset($draft['token']) && (! $email || $email === $draft['email']) ? $draft : null;
    }

    private function validated(Request $request, ?User $user): array
    {
        // Kept as typed ("under <500$"): every view and email escapes it.
        foreach (['body', 'author_name'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => trim($request->input($field))]);
            }
        }

        $data = $request->validate([
            'author_name' => $user ? ['exclude'] : ['required', 'string', 'min:2', 'max:60', function ($attribute, $value, $fail) {
                if (CommunityRequest::isReservedName($value)) {
                    $fail(__('requests.name_reserved'));
                }
            }],
            'email' => $user ? ['exclude'] : ['required', 'string', 'max:255', app()->runningUnitTests() ? 'email:rfc' : 'email:rfc,dns'],
            'category_id' => ['required', 'integer', function ($attribute, $value, $fail) {
                if (! $this->services()->contains('id', (int) $value)) {
                    $fail(__('requests.category_invalid'));
                }
            }],
            'location_id' => ['required', 'integer', function ($attribute, $value, $fail) {
                if (! SignupLocations::supports(Location::where('is_active', true)->whereKey($value)->value('city'))) {
                    $fail(__('requests.city_invalid'));
                }
            }],
            'body' => ['required', 'string', 'min:20', 'max:2000'],
            // Honeypot: hidden from people, filled in by spam bots.
            'website' => ['nullable', 'max:0'],
        ], [], [
            'author_name' => __('requests.field_name'),
            'email' => __('requests.field_email'),
            'category_id' => __('requests.field_category'),
            'location_id' => __('requests.field_city'),
            'body' => __('requests.field_body'),
        ]);

        unset($data['website']);
        if (isset($data['email'])) {
            $data['email'] = EmailCodeService::normalize($data['email']);
        }

        return $data + ['locale' => app()->getLocale()];
    }

    /**
     * The main services, as in the "All Categories" list on the providers
     * page. A request reaches every provider under the one chosen.
     */
    private function services(): Collection
    {
        [$others, $services] = MergedCategoryFilters::apply(app(CategoryCacheService::class)->getFilterGroups())
            // A merged option has no row of its own: its first member stands for it.
            ->each(fn (Category $option) => $option->id ??= MergedCategoryFilters::membersOf($option->slug)->first()?->id)
            ->partition(fn (Category $option) => strcasecmp($option->name_en ?: $option->name, 'Others') === 0);

        // Every section has its own "Others"; the general one is ordered first.
        return $services->concat($others->sortBy('sort_order')->take(1));
    }

    /** The main service that covers a category a link asked for. */
    private function mainServiceId(?int $categoryId): ?int
    {
        $ids = $this->services()->pluck('id');
        for ($category = Category::find($categoryId); $category; $category = $category->parent) {
            $id = MergedCategoryFilters::membersOf((string) $category->slug)->first()?->id ?? $category->id;
            if ($ids->contains($id)) {
                return $id;
            }
        }

        return null;
    }

    /** The main services, and the cities providers register under. */
    private function choices(): array
    {
        return [
            'services' => $this->services(),
            'cityGroups' => SignupLocations::groupActiveLocations(app(LocationCacheService::class)->getActiveLocations()),
        ];
    }
}
