<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

/**
 * Strict server-side HTML allowlist sanitizer & TOC extractor for AstraBB CMS pages.
 * Blocks scripts, iframes, event handlers, unsafe URL schemes, and arbitrary CSS.
 */
class CmsHtmlSanitizer
{
    /**
     * @var array<string, list<string>>
     */
    protected const ALLOWED_TAGS = [
        'p' => ['style', 'class'],
        'br' => [],
        'h2' => ['id', 'style', 'class'],
        'h3' => ['id', 'style', 'class'],
        'h4' => ['id', 'style', 'class'],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        's' => [],
        'del' => [],
        'code' => ['class'],
        'pre' => ['class'],
        'blockquote' => ['class', 'data-quote-author'],
        'hr' => [],
        'ul' => ['data-type', 'class'],
        'ol' => ['start', 'class'],
        'li' => ['data-type', 'data-checked', 'class'],
        'label' => [],
        'input' => ['type', 'checked', 'disabled'],
        'div' => ['class', 'data-bbcode-spoiler', 'data-spoiler-title'],
        'span' => ['style', 'class'],
        'mark' => ['style', 'data-color', 'class'],
        'a' => ['href', 'title', 'target', 'rel', 'class'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'style', 'class', 'loading', 'data-media-uuid'],
        'figure' => ['class'],
        'figcaption' => ['class'],
        'table' => ['class'],
        'thead' => [],
        'tbody' => [],
        'tfoot' => [],
        'tr' => [],
        'th' => ['colspan', 'rowspan', 'style', 'scope'],
        'td' => ['colspan', 'rowspan', 'style'],
    ];

    /**
     * Tags whose entire subtree (including text content) MUST be removed.
     *
     * @var list<string>
     */
    protected const DROP_SUBTREE_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet',
        'form', 'textarea', 'select', 'button', 'svg', 'math',
        'link', 'meta', 'base', 'head', 'title', 'template', 'noscript',
    ];

    /**
     * Sanitize untrusted rich-text HTML strictly via DOM allowlist.
     */
    public static function sanitize(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        // Strip null bytes & PHP tags before parsing
        $html = str_replace("\0", '', $html);
        $html = preg_replace('/<\?(?:php|=)?.*?\?>/is', '', $html) ?? $html;

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prevErrors = libxml_use_internal_errors(true);
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__cms_root">'.$html.'</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $root = $dom->getElementById('__cms_root');
        if ($root === null) {
            return '';
        }

        static::cleanNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    /**
     * Sanitize HTML, wrap tables for responsive scrolling, inject heading IDs,
     * and extract a Table of Contents from h2-h4 headings.
     *
     * @return array{html: string, toc: list<array{id: string, text: string, level: int}>}
     */
    public static function renderForFrontend(string $html): array
    {
        $clean = static::sanitize($html);
        if ($clean === '') {
            return ['html' => '', 'toc' => []];
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prevErrors = libxml_use_internal_errors(true);
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__cms_root">'.$clean.'</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $root = $dom->getElementById('__cms_root');
        if ($root === null) {
            return ['html' => $clean, 'toc' => []];
        }

        // 1. Extract TOC & assign unique IDs to h2, h3, h4
        $toc = [];
        $usedIds = [];
        $xpath = new \DOMXPath($dom);
        foreach ($xpath->query('.//h2 | .//h3 | .//h4', $root) ?: [] as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            $text = trim(preg_replace('/\s+/', ' ', $node->textContent) ?? '');
            if ($text === '') {
                continue;
            }
            $baseId = Str::slug($text) ?: 'abschnitt';
            $id = $baseId;
            $n = 2;
            while (isset($usedIds[$id])) {
                $id = $baseId.'-'.$n;
                $n++;
            }
            $usedIds[$id] = true;
            $node->setAttribute('id', $id);
            $toc[] = [
                'id' => $id,
                'text' => $text,
                'level' => (int) substr(strtolower($node->tagName), 1),
            ];
        }

        // 2. Wrap <table> elements in responsive scroll container
        $tables = [];
        foreach ($xpath->query('.//table', $root) ?: [] as $t) {
            if ($t instanceof DOMElement) {
                $tables[] = $t;
            }
        }
        foreach ($tables as $table) {
            $parent = $table->parentNode;
            if ($parent instanceof DOMElement && str_contains($parent->getAttribute('class'), 'cms-table-wrap')) {
                continue;
            }
            $wrapper = $dom->createElement('div');
            $wrapper->setAttribute('class', 'cms-table-wrap overflow-x-auto my-5');
            $parent?->insertBefore($wrapper, $table);
            $wrapper->appendChild($table);
        }

        // 3. Add lazy loading to images
        foreach ($xpath->query('.//img', $root) ?: [] as $img) {
            if ($img instanceof DOMElement && ! $img->hasAttribute('loading')) {
                $img->setAttribute('loading', 'lazy');
            }
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return [
            'html' => trim($out),
            'toc' => $toc,
        ];
    }

    /**
     * Strip HTML to plain text (for search indexing, word count & meta description fallback).
     */
    public static function toPlainText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    protected static function cleanNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);

                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE || ! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_SUBTREE_TAGS, true)) {
                $node->removeChild($child);

                continue;
            }

            // Recurse first
            static::cleanNode($child);

            if (! array_key_exists($tag, self::ALLOWED_TAGS)) {
                // Unwrap disallowed tag, keeping its already-cleaned children
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            // Special guard: <input> is ONLY allowed as a disabled checkbox inside task lists
            if ($tag === 'input') {
                if (strtolower($child->getAttribute('type')) !== 'checkbox') {
                    $node->removeChild($child);

                    continue;
                }
                $child->setAttribute('type', 'checkbox');
                $child->setAttribute('disabled', 'disabled');
            }

            static::cleanAttributes($child, self::ALLOWED_TAGS[$tag], $tag);
        }
    }

    /**
     * @param  list<string>  $allowedAttrs
     */
    protected static function cleanAttributes(DOMElement $el, array $allowedAttrs, string $tag): void
    {
        $toRemove = [];
        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->name);
            if (str_starts_with($name, 'on') || ! in_array($name, $allowedAttrs, true)) {
                $toRemove[] = $attr->name;
            }
        }
        foreach ($toRemove as $name) {
            $el->removeAttribute($name);
        }

        if ($el->hasAttribute('href')) {
            $href = trim($el->getAttribute('href'));
            if (! static::isSafeUrl($href, allowRelative: true, allowHash: true, allowMailto: true)) {
                $el->removeAttribute('href');
            }
        }

        if ($el->hasAttribute('src')) {
            $src = trim($el->getAttribute('src'));
            if (! static::isSafeUrl($src, allowRelative: true, allowHash: false, allowMailto: false)) {
                $el->removeAttribute('src');
            }
        }

        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        } elseif ($tag === 'a' && $el->hasAttribute('target')) {
            $el->removeAttribute('target');
        }

        if ($el->hasAttribute('style')) {
            $cleanStyle = static::sanitizeStyle($el->getAttribute('style'));
            if ($cleanStyle === '') {
                $el->removeAttribute('style');
            } else {
                $el->setAttribute('style', $cleanStyle);
            }
        }

        if ($el->hasAttribute('class')) {
            $cleanClass = static::sanitizeClassList($el->getAttribute('class'));
            if ($cleanClass === '') {
                $el->removeAttribute('class');
            } else {
                $el->setAttribute('class', $cleanClass);
            }
        }
    }

    public static function isSafeUrl(string $url, bool $allowRelative = true, bool $allowHash = true, bool $allowMailto = false): bool
    {
        if ($url === '') {
            return false;
        }

        // Remove ASCII control chars / whitespace tricks like "java\tscript:"
        $normalized = preg_replace('/[\x00-\x20]+/', '', $url) ?? '';
        if ($normalized === '') {
            return false;
        }

        if ($allowHash && str_starts_with($normalized, '#')) {
            return true;
        }

        if ($allowRelative && str_starts_with($normalized, '/') && ! str_starts_with($normalized, '//')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($normalized, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true)) {
            return true;
        }
        if ($allowMailto && $scheme === 'mailto') {
            return true;
        }

        return false;
    }

    protected static function sanitizeStyle(string $style): string
    {
        $allowedProps = [
            'color' => '/^(#[0-9a-f]{3,8}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)|rgba\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*[01]?(?:\.\d+)?\s*\)|[a-z]{3,20})$/i',
            'background-color' => '/^(#[0-9a-f]{3,8}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)|rgba\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*[01]?(?:\.\d+)?\s*\)|transparent|[a-z]{3,20})$/i',
            'text-align' => '/^(left|center|right|justify)$/i',
            'width' => '/^(\d{1,4}(?:px|%)?)$/i',
            'max-width' => '/^(\d{1,4}(?:px|%)?)$/i',
        ];

        $safe = [];
        foreach (explode(';', $style) as $decl) {
            if (! str_contains($decl, ':')) {
                continue;
            }
            [$prop, $val] = explode(':', $decl, 2);
            $prop = strtolower(trim($prop));
            $val = trim($val);
            if (isset($allowedProps[$prop]) && preg_match($allowedProps[$prop], $val)) {
                $safe[] = "{$prop}: {$val}";
            }
        }

        return implode('; ', $safe);
    }

    protected static function sanitizeClassList(string $classes): string
    {
        $allowedPrefixes = ['cms-', 'language-', 'task-', 'is-', 'text-', 'overflow-x-auto', 'my-'];
        $clean = [];
        foreach (preg_split('/\s+/', trim($classes)) ?: [] as $cls) {
            if (! preg_match('/^[a-zA-Z0-9_-]+$/', $cls)) {
                continue;
            }
            foreach ($allowedPrefixes as $prefix) {
                if (str_starts_with($cls, $prefix)) {
                    $clean[] = $cls;
                    break;
                }
            }
        }

        return implode(' ', array_unique($clean));
    }
}
