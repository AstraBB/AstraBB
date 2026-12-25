<?php

namespace App\Support;

use App\Models\CustomPage;

/**
 * Unified content renderer & lossless-aware BBCode <-> HTML bridge for CMS pages.
 */
class CmsContentConverter
{
    /**
     * Render a page's content (either published or draft) according to its single authoritative content_format.
     *
     * @return array{html: string, toc: list<array{id: string, text: string, level: int}>}
     */
    public static function renderPageContent(string $content, string $format): array
    {
        if ($format === CustomPage::FORMAT_BBCODE) {
            $rendered = BbCode::render($content);

            return [
                'html' => $rendered,
                'toc' => [],
            ];
        }

        return CmsHtmlSanitizer::renderForFrontend($content);
    }

    /**
     * Convert existing BBCode into clean editor HTML while preserving unknown BBCode tags as literal text.
     */
    public static function bbcodeToHtml(string $bbcode): string
    {
        $html = BbCode::render($bbcode);

        return CmsHtmlSanitizer::sanitize($html);
    }

    /**
     * Check whether HTML contains rich structures that cannot be represented losslessly in BBCode
     * (tables, task checklists, background highlights, figures/captions, headings).
     *
     * @return list<string> List of incompatible features found
     */
    public static function detectBbcodeIncompatibilities(string $html): array
    {
        $issues = [];
        if (preg_match('/<table\b/i', $html)) {
            $issues[] = 'Tabellen';
        }
        if (preg_match('/data-type="taskList"/i', $html)) {
            $issues[] = 'Checklisten';
        }
        if (preg_match('/<mark\b|background-color\s*:/i', $html)) {
            $issues[] = 'Hintergrundfarben / Hervorhebungen';
        }
        if (preg_match('/<figure\b|<figcaption\b/i', $html)) {
            $issues[] = 'Bildunterschriften';
        }
        if (preg_match('/<h[2-4]\b/i', $html)) {
            $issues[] = 'Überschriften (H2–H4)';
        }

        return $issues;
    }

    /**
     * Convert basic WYSIWYG HTML back into BBCode (for optional BBCode mode).
     */
    public static function htmlToBbcode(string $html): string
    {
        $text = CmsHtmlSanitizer::sanitize($html);

        $text = preg_replace('/<strong\b[^>]*>(.*?)<\/strong>/is', '[b]$1[/b]', $text) ?? $text;
        $text = preg_replace('/<b\b[^>]*>(.*?)<\/b>/is', '[b]$1[/b]', $text) ?? $text;
        $text = preg_replace('/<em\b[^>]*>(.*?)<\/em>/is', '[i]$1[/i]', $text) ?? $text;
        $text = preg_replace('/<i\b[^>]*>(.*?)<\/i>/is', '[i]$1[/i]', $text) ?? $text;
        $text = preg_replace('/<u\b[^>]*>(.*?)<\/u>/is', '[u]$1[/u]', $text) ?? $text;
        $text = preg_replace('/<(?:s|del)\b[^>]*>(.*?)<\/(?:s|del)>/is', '[s]$1[/s]', $text) ?? $text;
        $text = preg_replace('/<pre\b[^>]*><code\b[^>]*>(.*?)<\/code><\/pre>/is', "[code]\n$1\n[/code]\n", $text) ?? $text;
        $text = preg_replace('/<code\b[^>]*>(.*?)<\/code>/is', '[code]$1[/code]', $text) ?? $text;
        $text = preg_replace('/<blockquote\b[^>]*>(.*?)<\/blockquote>/is', "[quote]\n$1\n[/quote]\n", $text) ?? $text;
        $text = preg_replace('/<a\b[^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/is', '[url=$1]$2[/url]', $text) ?? $text;
        $text = preg_replace('/<img\b[^>]*src="([^"]+)"[^>]*>/is', '[img]$1[/img]', $text) ?? $text;
        $text = preg_replace('/<h[2-4]\b[^>]*>(.*?)<\/h[2-4]>/is', "\n[b]$1[/b]\n", $text) ?? $text;
        $text = preg_replace('/<ul\b[^>]*>(.*?)<\/ul>/is', "[list]\n$1[/list]\n", $text) ?? $text;
        $text = preg_replace('/<ol\b[^>]*>(.*?)<\/ol>/is', "[list=1]\n$1[/list]\n", $text) ?? $text;
        $text = preg_replace('/<li\b[^>]*>(.*?)<\/li>/is', "[*]$1\n", $text) ?? $text;
        $text = preg_replace('/<hr\b[^>]*\/?>/is', "\n---\n", $text) ?? $text;
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<\/p>\s*<p\b[^>]*>/i', "\n\n", $text) ?? $text;
        $text = preg_replace('/<\/?p\b[^>]*>/i', '', $text) ?? $text;

        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }

    public static function plainTextForSearch(string $content, string $format): string
    {
        if ($format === CustomPage::FORMAT_BBCODE) {
            return CmsHtmlSanitizer::toPlainText(BbCode::render($content));
        }

        return CmsHtmlSanitizer::toPlainText($content);
    }
}
