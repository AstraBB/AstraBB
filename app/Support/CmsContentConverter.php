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
     * Convert existing BBCode into clean editor HTML while preserving special BBCode semantics
     * (spoilers, quotes with author, centering, colors, code blocks) losslessly for roundtrip editing.
     */
    public static function bbcodeToHtml(string $bbcode): string
    {
        if (trim($bbcode) === '') {
            return '';
        }

        // Normalize line endings
        $text = str_replace(["\r\n", "\r"], "\n", $bbcode);

        // Extract [spoiler] / [spoiler=Title] blocks before BbCode::render() so they never flatten into visible text
        $spoilerTokens = [];
        $text = preg_replace_callback('/\[spoiler(?:=([^\]]+))?\](.*?)\[\/spoiler\]/is', function (array $m) use (&$spoilerTokens): string {
            $idx = count($spoilerTokens);
            $token = '@@ASTRABB_SPOILER_'.$idx.'@@';
            $title = trim((string) ($m[1] ?? ''));
            $innerHtml = static::bbcodeToHtml((string) ($m[2] ?? ''));
            if (trim($innerHtml) === '') {
                $innerHtml = '<p></p>';
            }
            $titleAttr = $title !== '' ? ' data-spoiler-title="'.e($title).'"' : '';
            $spoilerTokens[$token] = '<div data-bbcode-spoiler="1"'.$titleAttr.'>'.$innerHtml.'</div>';

            return "\n".$token."\n";
        }, $text) ?? $text;

        // Extract [quote=Author] blocks to preserve author attribution cleanly
        $quoteTokens = [];
        $text = preg_replace_callback('/\[quote=([^\]]+)\](.*?)\[\/quote\]/is', function (array $m) use (&$quoteTokens): string {
            $idx = count($quoteTokens);
            $token = '@@ASTRABB_QUOTE_'.$idx.'@@';
            $author = trim(trim((string) ($m[1] ?? '')), '"\'');
            $innerHtml = static::bbcodeToHtml((string) ($m[2] ?? ''));
            if (trim($innerHtml) === '') {
                $innerHtml = '<p></p>';
            }
            $authorAttr = $author !== '' ? ' data-quote-author="'.e($author).'"' : '';
            $quoteTokens[$token] = '<blockquote'.$authorAttr.'>'.$innerHtml.'</blockquote>';

            return "\n".$token."\n";
        }, $text) ?? $text;

        // Convert [center]...[/center] to Tiptap-compatible centered paragraph
        $text = preg_replace_callback('/\[center\](.*?)\[\/center\]/is', function (array $m): string {
            $inner = trim((string) ($m[1] ?? ''));
            return '<p style="text-align: center">'.static::bbcodeToHtml($inner).'</p>';
        }, $text) ?? $text;

        $html = BbCode::render($text);

        // Restore protected spoiler & attributed quote blocks
        foreach ($spoilerTokens as $token => $replacement) {
            $html = str_replace(['<p>'.$token.'</p>', $token], $replacement, $html);
        }
        foreach ($quoteTokens as $token => $replacement) {
            $html = str_replace(['<p>'.$token.'</p>', $token], $replacement, $html);
        }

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
     * Convert WYSIWYG HTML back into BBCode losslessly for supported formatting & special blocks.
     */
    public static function htmlToBbcode(string $html): string
    {
        $text = CmsHtmlSanitizer::sanitize($html);
        if (trim($text) === '') {
            return '';
        }

        // Convert lossless Spoiler blocks back into [spoiler] / [spoiler=Title]
        $text = preg_replace_callback('/<div\b[^>]*data-bbcode-spoiler="1"[^>]*>(.*?)<\/div>/is', function (array $m): string {
            $tag = $m[0];
            $title = '';
            if (preg_match('/data-spoiler-title="([^"]*)"/i', $tag, $tm)) {
                $title = html_entity_decode($tm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            $inner = static::htmlToBbcode((string) ($m[1] ?? ''));
            $open = $title !== '' ? '[spoiler='.$title.']' : '[spoiler]';

            return "\n".$open.$inner."[/spoiler]\n";
        }, $text) ?? $text;

        // Convert centered paragraphs back into [center]...[/center]
        $text = preg_replace_callback('/<p\b[^>]*style="[^"]*text-align\s*:\s*center[^"]*"[^>]*>(.*?)<\/p>/is', function (array $m): string {
            $inner = static::htmlToBbcode((string) ($m[1] ?? ''));

            return "\n[center]".$inner."[/center]\n";
        }, $text) ?? $text;

        // Convert colored spans back into [color=...]...[/color]
        $text = preg_replace_callback('/<span\b[^>]*style="[^"]*color\s*:\s*([^;"]+)[^"]*"[^>]*>(.*?)<\/span>/is', function (array $m): string {
            $color = trim((string) ($m[1] ?? ''));
            $inner = (string) ($m[2] ?? '');

            return $color !== '' ? '[color='.$color.']'.$inner.'[/color]' : $inner;
        }, $text) ?? $text;

        // Convert attributed blockquotes back into [quote=Author]...[/quote]
        $text = preg_replace_callback('/<blockquote\b[^>]*data-quote-author="([^"]+)"[^>]*>(.*?)<\/blockquote>/is', function (array $m): string {
            $author = html_entity_decode((string) ($m[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $inner = static::htmlToBbcode((string) ($m[2] ?? ''));

            return "\n[quote=".$author."]".$inner."[/quote]\n";
        }, $text) ?? $text;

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
