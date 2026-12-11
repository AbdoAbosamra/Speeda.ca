<?php

namespace App\Support;

/**
 * Finds contact details inside free text. Customers' requests are shown with
 * them masked; providers' replies that contain any are refused, because the
 * contact buttons are what protects both sides.
 */
final class ContactText
{
    private const EMAIL = '/[\p{L}\p{N}._%+\-]+\s*@\s*[\p{L}\p{N}\-]+(?:\s*\.\s*[\p{L}\p{N}\-]+)+/u';

    // 9+ digits (Latin, Arabic or Persian) with up to three separators between
    // any two: a phone number, but not a date (2026-12-25) or a price.
    private const PHONE = '/\(?\+?[0-9٠-٩۰-۹](?:[\s().\-]{0,3}[0-9٠-٩۰-۹]){8,}/u';

    private const LINK = '/(?:https?:\/\/|www\.)\S+|\b[a-z0-9\-]+\.(?:com|ca|net|org|info|me|io|co|biz|shop|app|site|online)\b/iu';

    public static function mask(string $text): string
    {
        return preg_replace([self::EMAIL, self::PHONE, self::LINK], '•••', $text) ?? '';
    }

    public static function containsContact(string $text): bool
    {
        foreach ([self::EMAIL, self::PHONE, self::LINK] as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }
}
