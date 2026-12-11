<?php

namespace App\Services;

use App\Mail\CommunityRequestCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Proves that the person posting owns the email they typed: a 6-digit code,
 * then a cookie that remembers this device together with that email.
 *
 * The code belongs to the token returned by send(), not to the email, so a
 * stranger's wrong guesses can never cancel somebody else's code.
 */
class EmailCodeService
{
    public const COOKIE = 'speeda_confirmed_email';

    public const SENT = 'sent';
    public const WAIT = 'wait';
    public const LIMIT = 'limit';
    public const FAILED = 'failed';

    private const MINUTES = 10;
    private const MAX_TRIES = 5;
    private const TRUST_DAYS = 90;
    private const PER_EMAIL_HOURLY = 3;
    private const PER_EMAIL_DAILY = 6;
    private const PER_IP_HOURLY = 10;
    // Protects the mailbox's reputation, whatever a botnet does.
    private const SITE_HOURLY = 100;

    /** @return array{status: string, token: ?string} */
    public function send(string $email, string $ip): array
    {
        $email = self::normalize($email);
        $key = hash('sha256', self::inbox($email));

        if (RateLimiter::tooManyAttempts("email-code-wait:{$key}", 1)) {
            return ['status' => self::WAIT, 'token' => null];
        }

        foreach ([
            "email-code-ip:{$ip}" => [self::PER_IP_HOURLY, 3600],
            "email-code:{$key}" => [self::PER_EMAIL_HOURLY, 3600],
            "email-code-day:{$key}" => [self::PER_EMAIL_DAILY, 86400],
            'email-code-site' => [self::SITE_HOURLY, 3600],
        ] as $limiter => [$max, $seconds]) {
            if (RateLimiter::hit($limiter, $seconds) > $max) {
                return ['status' => self::LIMIT, 'token' => null];
            }
        }
        RateLimiter::hit("email-code-wait:{$key}", 60);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $token = Str::random(40);

        try {
            // Now, not queued: the person is waiting in front of the page.
            Mail::to($email)->locale(app()->getLocale())->send(new CommunityRequestCode($code));
        } catch (\Throwable $e) {
            Log::error('[Community] Code email failed', ['error' => $e->getMessage()]);
            RateLimiter::clear("email-code-wait:{$key}");

            return ['status' => self::FAILED, 'token' => null];
        }

        Cache::put("email-code:{$token}", $this->hash($email, $code), now()->addMinutes(self::MINUTES));
        Cache::put("email-code-tries:{$token}", 0, now()->addMinutes(self::MINUTES));

        return ['status' => self::SENT, 'token' => $token];
    }

    public function check(string $token, string $email, string $code): bool
    {
        $hash = Cache::get("email-code:{$token}");
        if (! $hash) {
            return false;
        }

        // Counted before comparing, so parallel guesses cannot share a try.
        $tries = (int) Cache::increment("email-code-tries:{$token}");
        $right = $tries <= self::MAX_TRIES && hash_equals($hash, $this->hash(self::normalize($email), $code));

        if ($right || $tries >= self::MAX_TRIES) {
            Cache::forget("email-code:{$token}");
        }

        return $right;
    }

    public function trustCookie(string $email): Cookie
    {
        $until = now()->addDays(self::TRUST_DAYS);

        // Encrypted by EncryptCookies; HttpOnly and SameSite=Lax.
        return cookie(self::COOKIE, $until->timestamp . '|' . self::normalize($email), self::TRUST_DAYS * 1440,
            null, null, config('session.secure') ?? request()->isSecure(), true, false, 'lax');
    }

    public function isTrusted(Request $request, string $email): bool
    {
        [$until, $trusted] = array_pad(explode('|', (string) $request->cookie(self::COOKIE), 2), 2, '');

        return $trusted !== '' && (int) $until > now()->timestamp && hash_equals($trusted, self::normalize($email));
    }

    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** Aliases of one mailbox (a+1@, and Gmail's dots) share its limits. */
    private static function inbox(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $name = explode('+', $name)[0];

        return in_array($domain, ['gmail.com', 'googlemail.com'], true)
            ? str_replace('.', '', $name) . '@gmail.com'
            : "{$name}@{$domain}";
    }

    private function hash(string $email, string $code): string
    {
        return hash_hmac('sha256', $email . '|' . $code, (string) config('app.key'));
    }
}
