<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use App\Models\User;
use App\Models\ServiceProvider as ServiceProviderModel;
use Illuminate\Support\ServiceProvider;
use App\Observers\ServiceProviderObserver;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * All of the container bindings that should be registered.
     *
     * @var array
     */
    public $bindings = [
        //
    ];

    /**
     * All of the container singletons that should be registered.
     *
     * @var array
     */
    public $singletons = [
        //
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Read-only API (/api/v1): per token, so one client cannot starve another.
        RateLimiter::for('api-v1', fn (Request $request) => \Illuminate\Cache\RateLimiting\Limit::perMinute(60)
            ->by('api-v1:'.($request->user()?->currentAccessToken()?->id ?? $request->ip())));

        // One 30/day budget per IP for every way to get a provider's WhatsApp:
        // the profile reveal and the offer button (offers.go) share this key.
        RateLimiter::for('reveal-contact-daily', function (Request $request) {
            // An offer click only spends the budget when it really opens WhatsApp
            // (live offer, WhatsApp CTA); ended offers and profile CTAs are plain links.
            if ($request->routeIs('offers.go')) {
                $offer = \App\Models\Offer::where('slug', $request->route('slug'))->first();
                if (! $offer?->isLive() || $offer->effectiveCta() !== \App\Models\Offer::CTA_WHATSAPP) {
                    return Limit::none();
                }
            }

            return Limit::perDay(30)->by($request->ip())->response(function (Request $request) {
                $message = __('service_provider.contact_limit_reached');
                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 429);
                }

                // offers.go is a plain link: show the message, never open WhatsApp. Not back():
                // without a Referer it falls to the session's last URL, offers.go itself (a loop).
                $to = $request->routeIs('offers.go')
                    ? redirect()->route('offers.show', $request->route('slug'))
                    : redirect()->back();

                return $to->with('error', $message);
            });
        });

        RateLimiter::for('offer-comments', function (Request $request) {
            $ip = hash('sha256', (string) $request->ip());
            $limits = [
                \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by('offer-minute:'.$ip),
                \Illuminate\Cache\RateLimiting\Limit::perDay(20)->by('offer-day:'.$ip),
            ];
            if ($request->user()) {
                $limits[] = \Illuminate\Cache\RateLimiting\Limit::perDay(20)->by('offer-user:'.$request->user()->id);
            }

            return $limits;
        });

        // Named, so they do not share one counter with every other unnamed throttle.
        RateLimiter::for('community-post', fn (Request $request) => [
            Limit::perMinute(5)->by('community-minute:'.$request->ip()),
            Limit::perDay(20)->by('community-day:'.$request->ip()),
        ]);
        RateLimiter::for('community-reply', fn (Request $request) => [
            Limit::perMinute(10)->by('community-reply-minute:'.$request->user()?->id),
            Limit::perDay(100)->by('community-reply-day:'.$request->user()?->id),
        ]);
        RateLimiter::for('community-code', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        Password::defaults(function () {
            return Password::min(8);
        });

        RateLimiter::for('password-reset', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));
            $ip = $request->ip() ?: 'unknown-ip';

            return [
                Limit::perMinute((int) config('auth.password_reset.rate_limit_per_minute', 5))->by($ip.'|'.$email),
                Limit::perHour((int) config('auth.password_reset.rate_limit_per_hour', 20))->by($ip),
            ];
        });

        // PERFORMANCE: Prevent lazy loading in development/staging to catch N+1 queries
        // CRITICAL: This is NOT enabled in production to avoid breaking the live site
        Model::preventLazyLoading(app()->environment(['local', 'staging', 'testing']));

        Paginator::defaultView('components.pagination.default');
        Paginator::defaultSimpleView('components.pagination.default');

        View::share('supportedLocales', config('app.supported_locales'));

        // Record login metadata (count / timestamp / IP) on every successful login.
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Auth\Events\Login::class,
            \App\Listeners\RecordSuccessfulLogin::class
        );

        // SEO & Business Logic Observers
        \App\Models\Category::observe(\App\Observers\CategoryObserver::class);
        ServiceProviderModel::observe(ServiceProviderObserver::class);
        
        // PERFORMANCE: Recalculate provider rating when reviews change
        // This keeps the calculated_rating column in sync without subqueries
        \App\Models\Review::observe(\App\Observers\ReviewObserver::class);

        // Auto-create admin user if configured via environment (only when explicitly enabled)
        try {
            $autoCreateConfig = config('auth.auto_create_admin');
            if ($autoCreateConfig['enabled'] ?? false) {
                $adminEmail = $autoCreateConfig['email'] ?? null;
                $adminPassword = $autoCreateConfig['password'] ?? null;
                if ($adminEmail && $adminPassword) {
                    $exists = User::where('email', $adminEmail)->first();
                    if (!$exists) {
                        $user = User::create([
                            'name' => $autoCreateConfig['name'] ?? 'Administrator',
                            'email' => $adminEmail,
                            'password' => Hash::make($adminPassword),
                            'role' => 'admin',
                        ]);
                        Log::warning('Auto-created admin user: '.$adminEmail);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('Auto-create admin failed: '.$e->getMessage());
        }

        // Share active notifications for service providers in the navbar
        // PERFORMANCE: Cache notifications for 5 minutes to reduce DB queries
        View::composer('components.main-nav', function ($view) {
            if (auth()->check() && auth()->user()->isServiceProvider()) {
                $user = auth()->user();
                $cacheKey = "nav_notifications_{$user->id}";
                
                $notificationData = \Illuminate\Support\Facades\Cache::remember($cacheKey, 300, function () use ($user) {
                    // Get active notifications with limit for dropdown (max 10 for preview)
                    $notifications = \App\Models\AdminNotification::active()
                        ->visibleToUser($user)
                        ->orderBy('created_at', 'desc')
                        ->take(10)
                        ->get();
                    
                    $readNotificationIds = $user->readAdminNotifications()
                        ->whereIn('admin_notification_id', $notifications->pluck('id'))
                        ->pluck('admin_notification_id')
                        ->toArray();

                    $unreadCount = $notifications->whereNotIn('id', $readNotificationIds)->count();

                    return [
                        'notifications' => $notifications,
                        'unreadCount' => $unreadCount,
                        'readNotificationIds' => $readNotificationIds
                    ];
                });

                $view->with([
                    'activeNotifications' => $notificationData['notifications'],
                    'unreadCount' => $notificationData['unreadCount'],
                    'readNotificationIds' => $notificationData['readNotificationIds']
                ]);
            } else {
                $view->with([
                    'activeNotifications' => collect(),
                    'unreadCount' => 0,
                    'readNotificationIds' => []
                ]);
            }
        });
    }
}
