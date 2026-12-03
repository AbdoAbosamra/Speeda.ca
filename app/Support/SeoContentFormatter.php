<?php

namespace App\Support;

/**
 * Turns the plain text an admin types into "SEO Content" into safe HTML.
 *
 * No HTML is accepted; everything is escaped. Three simple conventions give
 * the text structure that search engines read:
 *
 *   - a blank line starts a new paragraph,
 *   - a line starting with "## " is a sub-heading (h2), "### " a smaller one (h3),
 *   - lines starting with "- " form a bullet list.
 */
class SeoContentFormatter
{
    public static function toHtml(?string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim((string) $text));
        if ($text === '') {
            return '';
        }

        $html = [];
        $paragraph = [];
        $list = [];

        $flushParagraph = function () use (&$paragraph, &$html) {
            if ($paragraph) {
                $html[] = '<p>'.implode('<br>', $paragraph).'</p>';
                $paragraph = [];
            }
        };
        $flushList = function () use (&$list, &$html) {
            if ($list) {
                $html[] = '<ul>'.implode('', array_map(fn ($item) => "<li>{$item}</li>", $list)).'</ul>';
                $list = [];
            }
        };

        foreach (explode("\n", $text) as $line) {
            $line = trim($line);

            if ($line === '') {
                $flushParagraph();
                $flushList();
                continue;
            }

            if (preg_match('/^(#{2,3})\s+(.+)$/u', $line, $m)) {
                $flushParagraph();
                $flushList();
                $tag = strlen($m[1]) === 2 ? 'h2' : 'h3';
                $html[] = "<{$tag}>".e($m[2])."</{$tag}>";
                continue;
            }

            if (preg_match('/^[-•*]\s+(.+)$/u', $line, $m)) {
                $flushParagraph();
                $list[] = e($m[1]);
                continue;
            }

            $flushList();
            $paragraph[] = e($line);
        }

        $flushParagraph();
        $flushList();

        return implode("\n", $html);
    }
}
