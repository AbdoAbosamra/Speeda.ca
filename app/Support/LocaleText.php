<?php

namespace App\Support;

/**
 * Keeps each page in one language: Arabic text never shows on an English or
 * French page, and Latin-only text never shows on an Arabic page.
 *
 * Brand names and numbers are fine: an Arabic text only needs at least one
 * Arabic letter ("خدمات التنظيف | SPEEDA"), and an English or French text
 * must contain no Arabic letter.
 */
class LocaleText
{
    public static function fits(?string $text, string $locale): bool
    {
        $text = trim((string) $text);
        if ($text === '') {
            return false;
        }

        $hasArabic = preg_match('/\p{Arabic}/u', $text) === 1;

        return $locale === 'ar' ? $hasArabic : ! $hasArabic;
    }

    /** The text when it fits the language, otherwise null. */
    public static function orNull(?string $text, string $locale): ?string
    {
        return self::fits($text, $locale) ? trim((string) $text) : null;
    }
}
