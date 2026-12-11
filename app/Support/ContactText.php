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

    // 9+ digits of any script with up to three separators between any two: a
    // phone number, but not a price. Full dates (either order) are skipped, or
    // "2026-12-25 10:00" would read as one.
    private const PHONE = '/(?<!\p{Nd})(?:(?:19|20)\d\d[\-\/.]\d\d?[\-\/.]\d\d?|\d\d?[\-\/.]\d\d?[\-\/.](?:19|20)\d\d)(?!\p{Nd})(*SKIP)(*F)'
        . '|\(?\+?\p{Nd}(?:[\s().\/_\p{Pd}]{0,3}\p{Nd}){8,}/u';

    private const LINK = '/(?:https?:\/\/|www\.)\S+|\b(?:[a-z0-9\-]+\.)+[a-z]{2,}\/[^\s,]+'
        . '|\b[a-z0-9\-]+\.(?:com|ca|net|org|info|me|io|co|biz|shop|app|site|online)\b/iu';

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
