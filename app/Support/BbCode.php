<?php

namespace App\Support;

use App\Models\Attachment;
use App\Models\Setting;
use App\Models\Smiley;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class BbCode
{
    /**
     * Extract attachment IDs explicitly embedded via [attach]ID[/attach] or [attach=ID].
     *
     * @return array<int, int>
     */
    public static function embeddedAttachmentIds(string $text): array
    {
        preg_match_all('/\[attach(?:=(\d+)|\](\d+)\[\/attach)\]/i', $text, $matches);
        $ids = [];

        foreach ($matches[1] as $idx => $val) {
            $id = (int) ($val !== '' ? $val : ($matches[2][$idx] ?? 0));
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Render classic AstraBB 1.0.0 BBCode, [attach] tags (including quoted attachments), Badwords, and Smilies safely to HTML.
     *
     * @param  Collection<int, Attachment>|null  $attachments
     */
    public static function render(
        string $text,
        bool $parseBbcode = true,
        bool $parseSmilies = true,
        ?Collection $attachments = null,
    ): string {
        $escaped = e($text);

        $codeBlocks = [];

        if ($parseBbcode) {
            $escaped = preg_replace_callback('/\[code\](.*?)\[\/code\]/is', function (array $matches) use (&$codeBlocks): string {
                $token = '%%OBB_CODE_BLOCK_'.count($codeBlocks).'%%';
                $codeBlocks[$token] = '<div class="obb-code"><div class="obb-code-head">Code:</div><pre class="obb-code-body">'.trim($matches[1], "\r\n").'</pre></div>';

                return $token;
            }, $escaped);

            for ($i = 0; $i < 3; $i++) {
                $escaped = preg_replace(
                    '/\[quote=([^\]]+)\](.*?)\[\/quote\]/is',
                    '<div class="obb-quote"><div class="obb-quote-head">Zitat von $1:</div><div class="obb-quote-body">$2</div></div>',
                    $escaped
                );
                $escaped = preg_replace(
                    '/\[quote\](.*?)\[\/quote\]/is',
                    '<div class="obb-quote"><div class="obb-quote-head">Zitat:</div><div class="obb-quote-body">$1</div></div>',
                    $escaped
                );
            }

            $escaped = preg_replace('/\[b\](.*?)\[\/b\]/is', '<strong>$1</strong>', $escaped);
            $escaped = preg_replace('/\[i\](.*?)\[\/i\]/is', '<em>$1</em>', $escaped);
            $escaped = preg_replace('/\[u\](.*?)\[\/u\]/is', '<span style="text-decoration:underline">$1</span>', $escaped);
            $escaped = preg_replace('/\[s\](.*?)\[\/s\]/is', '<span style="text-decoration:line-through">$1</span>', $escaped);

            $escaped = preg_replace_callback('/\[color=([#a-zA-Z0-9]+)\](.*?)\[\/color\]/is', function (array $m): string {
                $lightColor = $m[1];
                $darkColor = static::darkSafeColor($lightColor);

                return '<span class="obb-bb-color" style="--bb-c-light:'.$lightColor.';--bb-c-dark:'.$darkColor.';">'.$m[2].'</span>';
            }, $escaped);

            $escaped = preg_replace_callback('/\[size=([1-7]|1[0-9]|2[0-4])\](.*?)\[\/size\]/is', function (array $m): string {
                $size = (int) $m[1];
                $px = $size <= 7 ? (8 + $size * 2) : $size;

                return '<span style="font-size:'.$px.'px">'.$m[2].'</span>';
            }, $escaped);

            $escaped = preg_replace('/\[center\](.*?)\[\/center\]/is', '<div style="text-align:center">$1</div>', $escaped);
            $escaped = preg_replace('/\[right\](.*?)\[\/right\]/is', '<div style="text-align:right">$1</div>', $escaped);

            $escaped = preg_replace_callback('/\[list=1\](.*?)\[\/list\]/is', function (array $m): string {
                $items = preg_split('/\[\*\]/', trim($m[1]));
                $lis = '';
                foreach ($items as $item) {
                    $item = trim($item);
                    if ($item !== '') {
                        $lis .= '<li>'.$item.'</li>';
                    }
                }

                return '<ol class="list-decimal list-inside my-1">'.$lis.'</ol>';
            }, $escaped);

            $escaped = preg_replace_callback('/\[list\](.*?)\[\/list\]/is', function (array $m): string {
                $items = preg_split('/\[\*\]/', trim($m[1]));
                $lis = '';
                foreach ($items as $item) {
                    $trimmed = trim($item);
                    if ($trimmed !== '') {
                        $lis .= '<li>'.$trimmed.'</li>';
                    }
                }

                return '<ul class="list-disc list-inside my-1">'.$lis.'</ul>';
            }, $escaped);

            $escaped = preg_replace_callback('/\[url=(https?:\/\/[^\s\]]+)\](.*?)\[\/url\]/is', function (array $m): string {
                return '<a href="'.$m[1].'" target="_blank" rel="noopener noreferrer">'.$m[2].'</a>';
            }, $escaped);
            $escaped = preg_replace_callback('/\[url\](https?:\/\/[^\s\[]+)\[\/url\]/is', function (array $m): string {
                return '<a href="'.$m[1].'" target="_blank" rel="noopener noreferrer">'.$m[1].'</a>';
            }, $escaped);

            $escaped = preg_replace_callback('/\[img\]((?:https?:\/\/|\/(?!\/))[^\s\[]+)\[\/img\]/is', function (array $m): string {
                return '<img src="'.$m[1].'" alt="Bild" class="max-w-full rounded-[6px] my-1.5 border border-[#e5edf5]" loading="lazy">';
            }, $escaped);

            $escaped = preg_replace(
                '/\[spoiler\](.*?)\[\/spoiler\]/is',
                '<details class="my-1 border border-[var(--obb-border-inner)] obb-surface px-2 py-1"><summary class="cursor-pointer font-bold text-[10px]">Spoiler anzeigen</summary><div class="pt-1">$1</div></details>',
                $escaped
            );

            // Resolve [attach] tags both from current post's attachments AND any quoted attachments by ID
            $referencedIds = static::embeddedAttachmentIds($text);
            if ($referencedIds !== []) {
                $byId = ($attachments ?? collect())->keyBy('id');
                $missingIds = array_values(array_diff($referencedIds, $byId->keys()->all()));

                if ($missingIds !== [] && Schema::hasTable('attachments')) {
                    $viewer = Auth::user();
                    foreach (Attachment::query()->with('post.thread.board')->whereIn('id', $missingIds)->get() as $extra) {
                        $extraBoard = $extra->post?->thread?->board;
                        if ($extraBoard === null || $extraBoard->userCan($viewer, 'can_view')) {
                            $byId->put($extra->id, $extra);
                        }
                    }
                }

                $escaped = preg_replace_callback('/\[attach(?:=(\d+)|\](\d+)\[\/attach)\]/i', function (array $m) use ($byId): string {
                    $id = (int) ($m[1] !== '' ? $m[1] : ($m[2] ?? 0));
                    /** @var Attachment|null $att */
                    $att = $byId->get($id);
                    if ($att === null) {
                        return $m[0];
                    }

                    if ($att->isImage()) {
                        $preview = e($att->previewUrl());
                        $name = e($att->original_name);

                        return '<a href="'.$preview.'" target="_blank" rel="noopener noreferrer" title="'.$name.' (Vollbild öffnen)" class="inline-block my-1.5">'
                            .'<img src="'.$preview.'" alt="'.$name.'" class="obb-attach-img max-w-full max-h-[480px] border border-[var(--obb-border-inner)] obb-surface p-0.5 block" loading="lazy">'
                            .'</a>';
                    }

                    $dl = e(route('attachments.download', $att));
                    $name = e($att->original_name);

                    return '<a href="'.$dl.'" class="inline-flex items-center gap-1 px-1.5 py-0.5 border border-[var(--obb-border-inner)] obb-surface font-bold text-[10px]">'
                        .$name.' ('.e($att->humanSize()).')</a>';
                }, $escaped);
            }
        }

        $escaped = static::applyBadwords($escaped);

        // Rich-Link-Embeds (YouTube + internal Thread Cards) and bare URL auto-linking
        $embedBlocks = [];
        if ($parseBbcode) {
            $escaped = static::applyRichEmbeds($escaped, $embedBlocks);
        }

        // @Mentions -> clickable member profile links
        $escaped = static::applyMentions($escaped);

        if ($parseSmilies) {
            $escaped = static::replaceSmilies($escaped);
        }

        $html = nl2br($escaped, false);

        foreach ($embedBlocks as $token => $embedHtml) {
            $html = str_replace($token, $embedHtml, $html);
        }

        foreach ($codeBlocks as $token => $blockHtml) {
            $html = str_replace($token, $blockHtml, $html);
        }

        return $html;
    }

    /**
     * Render full BBCode first (identical to thread view) and then safely excerpt the resulting DOM
     * without ever cutting inside BBCode tags, HTML tags, or mid-list-item.
     *
     * @return array{html: string, truncated: bool}
     */
    public static function renderExcerpt(
        string $text,
        int $maxChars = 520,
        bool $parseBbcode = true,
        bool $parseSmilies = true,
        ?Collection $attachments = null,
        bool $appendEllipsis = false,
    ): array {
        $safeText = $parseBbcode ? static::redactSpoilers($text, '[Spoiler]') : $text;
        $fullHtml = static::render($safeText, $parseBbcode, $parseSmilies, $attachments);
        $plainLength = mb_strlen(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($fullHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''));

        if ($plainLength <= $maxChars) {
            return ['html' => $fullHtml, 'truncated' => false];
        }

        if (! class_exists(\DOMDocument::class)) {
            return [
                'html' => e(static::plainExcerpt($text, $maxChars)),
                'truncated' => true,
            ];
        }

        $prevErrors = libxml_use_internal_errors(true);
        $srcDoc = new \DOMDocument('1.0', 'UTF-8');
        $srcDoc->loadHTML('<?xml encoding="UTF-8"><div id="obb-excerpt-root">'.$fullHtml.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $outDoc = new \DOMDocument('1.0', 'UTF-8');
        $outRoot = $outDoc->createElement('div');
        $outDoc->appendChild($outRoot);

        $srcRoot = $srcDoc->getElementById('obb-excerpt-root');
        $remaining = $maxChars;
        $truncated = false;
        $emittedChars = 0;

        if ($srcRoot !== null) {
            static::copyExcerptChildren($srcRoot, $outRoot, $outDoc, $remaining, $emittedChars, $truncated, $appendEllipsis);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $innerHtml = '';
        foreach ($outRoot->childNodes as $child) {
            $innerHtml .= $outDoc->saveHTML($child);
        }

        // Remove trailing empty <br> tags left right before the truncation boundary
        $innerHtml = preg_replace('/(?:\s*<br\s*\/?>\s*)+$/i', '', trim($innerHtml)) ?? trim($innerHtml);

        return [
            'html' => $innerHtml,
            'truncated' => $truncated,
        ];
    }

    protected static function copyExcerptChildren(
        \DOMNode $srcParent,
        \DOMNode $outParent,
        \DOMDocument $outDoc,
        int &$remaining,
        int &$emittedChars,
        bool &$truncated,
        bool $appendEllipsis,
    ): void {
        foreach ($srcParent->childNodes as $node) {
            if ($truncated) {
                return;
            }

            if ($node instanceof \DOMText) {
                $raw = $node->nodeValue ?? '';
                if ($raw === '') {
                    continue;
                }
                $len = mb_strlen($raw);
                if ($len <= $remaining) {
                    $outParent->appendChild($outDoc->createTextNode($raw));
                    $remaining -= $len;
                    $emittedChars += $len;
                } else {
                    $slice = mb_substr($raw, 0, max(0, $remaining));
                    // Break cleanly at a word boundary when possible
                    if (preg_match('/^(.+)\s+\S*$/us', $slice, $m) && mb_strlen(trim($m[1])) >= 12) {
                        $slice = rtrim($m[1]);
                    } else {
                        $slice = rtrim($slice);
                    }
                    if ($slice !== '') {
                        $outParent->appendChild($outDoc->createTextNode($slice.($appendEllipsis ? '…' : '')));
                        $emittedChars += mb_strlen($slice);
                    }
                    $remaining = 0;
                    $truncated = true;

                    return;
                }
                continue;
            }

            if (! $node instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            // Preserve void/media elements cleanly
            if (in_array($tag, ['br', 'hr', 'img'], true)) {
                if ($remaining <= 0 && $emittedChars > 0) {
                    $truncated = true;

                    return;
                }
                $outParent->appendChild($outDoc->importNode($node, true));
                continue;
            }

            // Lists: keep complete <li> items so lists never cut mid-bullet
            if ($tag === 'ul' || $tag === 'ol') {
                $listClone = $outDoc->importNode($node, false);
                $addedAnyLi = false;
                foreach ($node->childNodes as $li) {
                    if (! $li instanceof \DOMElement || strtolower($li->tagName) !== 'li') {
                        continue;
                    }
                    $liTextLen = mb_strlen(trim($li->textContent ?? ''));
                    if ($liTextLen <= $remaining) {
                        $listClone->appendChild($outDoc->importNode($li, true));
                        $remaining -= $liTextLen;
                        $emittedChars += $liTextLen;
                        $addedAnyLi = true;
                    } else {
                        // If nothing was emitted yet at all, gracefully excerpt the first item; otherwise stop on whole-item boundary
                        if (! $addedAnyLi && $emittedChars === 0) {
                            $liClone = $outDoc->importNode($li, false);
                            static::copyExcerptChildren($li, $liClone, $outDoc, $remaining, $emittedChars, $truncated, $appendEllipsis);
                            if ($liClone->hasChildNodes()) {
                                $listClone->appendChild($liClone);
                                $addedAnyLi = true;
                            }
                        }
                        $truncated = true;
                        break;
                    }
                }
                if ($addedAnyLi) {
                    $outParent->appendChild($listClone);
                }
                if ($truncated) {
                    return;
                }
                continue;
            }

            // Never expand closed [spoiler] contents in rich portal/news excerpts
            $nodeClass = (string) $node->getAttribute('class');
            if ($tag === 'details' && str_contains($nodeClass, 'obb-spoiler')) {
                $placeholder = $outDoc->createElement('span', '[Spoiler]');
                $placeholder->setAttribute('class', 'text-[#64748d] italic');
                $outParent->appendChild($placeholder);
                $emittedChars += 9;
                $remaining = max(0, $remaining - 9);
                continue;
            }

            // Preserve intentional BBCode examples inside code blocks whole when they fit, or cleanly truncated
            if (str_contains($nodeClass, 'obb-code') || str_contains($nodeClass, 'obb-quote')) {
                $blockLen = mb_strlen(trim($node->textContent ?? ''));
                if ($blockLen <= $remaining) {
                    $outParent->appendChild($outDoc->importNode($node, true));
                    $remaining -= $blockLen;
                    $emittedChars += $blockLen;
                    continue;
                }
                if ($emittedChars > 0 && $remaining < 40) {
                    $truncated = true;

                    return;
                }
            }

            $elClone = $outDoc->importNode($node, false);
            static::copyExcerptChildren($node, $elClone, $outDoc, $remaining, $emittedChars, $truncated, $appendEllipsis);
            if ($elClone->hasChildNodes()) {
                $outParent->appendChild($elClone);
            }
        }
    }

    /**
     * Replace all [spoiler] / [spoiler=Title] blocks (including multiline, multiple, and nested spoilers)
     * with a neutral placeholder so spoiler contents NEVER leak as plaintext in excerpts/snippets.
     * Literal [spoiler] examples inside [code]...[/code] blocks are preserved untouched.
     */
    public static function redactSpoilers(string $text, string $replacement = '[Spoiler]'): string
    {
        if (! str_contains(strtolower($text), '[spoiler')) {
            return $text;
        }

        $codeBlocks = [];
        $working = preg_replace_callback('/\[code\](.*?)\[\/code\]/is', function (array $m) use (&$codeBlocks): string {
            $key = '%%OBB_SPOILER_CODE_'.count($codeBlocks).'%%';
            $codeBlocks[$key] = $m[0];

            return $key;
        }, $text) ?? $text;

        // Iteratively collapse innermost [spoiler...]...[/spoiler] blocks using a neutral token
        // so the replacement text ("[Spoiler]") never collides with the negative lookahead
        $token = '%%OBB_REDACTED_SPOILER%%';
        for ($pass = 0; $pass < 10; $pass++) {
            $next = preg_replace(
                '/\[spoiler(?:=[^\]]*)?\](?:(?!\[spoiler(?:=[^\]]*)?\]).)*?\[\/spoiler\]/is',
                ' '.$token.' ',
                $working,
                -1,
                $count
            );
            if ($next === null || $count === 0) {
                break;
            }
            $working = $next;
        }

        // Redact any unclosed trailing [spoiler] block gracefully
        $working = preg_replace('/\[spoiler(?:=[^\]]*)?\].*$/is', ' '.$token.' ', $working) ?? $working;
        $working = str_replace($token, $replacement, $working);

        foreach ($codeBlocks as $key => $raw) {
            $working = str_replace($key, $raw, $working);
        }

        return $working;
    }

    /**
     * Produce a clean plain-text excerpt (e.g. for search snippets & profile post previews)
     * that strips BBCode wrappers cleanly while preserving literal text inside [code] blocks
     * and never leaking [spoiler] contents.
     */
    public static function plainExcerpt(string $text, int $maxChars = 240): string
    {
        $working = static::redactSpoilers($text, '%%OBB_SPOILER_MARK%%');

        $codePlaceholders = [];
        $working = preg_replace_callback('/\[code\](.*?)\[\/code\]/is', function (array $m) use (&$codePlaceholders): string {
            $key = '%%OBB_PLAIN_CODE_'.count($codePlaceholders).'%%';
            $codePlaceholders[$key] = ' '.trim($m[1]).' ';

            return $key;
        }, $working) ?? $working;

        // Turn list markers into readable separators instead of gluing words together
        $working = preg_replace('/\[\*\]\s*/i', ' • ', $working) ?? $working;
        $working = preg_replace('/\[\/?(?:list(?:=1)?|quote(?:=[^\]]+)?|b|i|u|s|color(?:=[^\]]+)?|size(?:=[^\]]+)?|center|right|url(?:=[^\]]+)?|img|spoiler(?:=[^\]]*)?|attach(?:=\d+)?)\]/i', ' ', $working) ?? $working;
        $working = strip_tags($working);
        $working = str_replace('%%OBB_SPOILER_MARK%%', '[Spoiler]', $working);

        foreach ($codePlaceholders as $key => $codeText) {
            $working = str_replace($key, $codeText, $working);
        }

        $clean = trim(preg_replace('/\s+/u', ' ', $working) ?? '');
        $clean = ltrim($clean, '• ');

        return \Illuminate\Support\Str::limit($clean, $maxChars);
    }

    /**
     * Render a clean, safe 2-3 line HTML preview for profile post lists:
     * strips raw BBCode tags, redacts [spoiler] contents, shortens long URLs to link-icon + domain while preserving full href,
     * and subtly highlights @mentions without ever producing nested links.
     */
    public static function profilePreviewHtml(string $text, int $maxChars = 220): string
    {
        $urlPlaceholders = [];
        $working = static::redactSpoilers($text, '%%OBB_SPOILER_MARK%%');

        // 1. Capture [url=https://...]label[/url]
        $working = preg_replace_callback('/\[url=(https?:\/\/[^\s\]]+)\](.*?)\[\/url\]/is', function (array $m) use (&$urlPlaceholders): string {
            $key = '%%OBB_PREV_URL_'.count($urlPlaceholders).'%%';
            $urlPlaceholders[$key] = ['href' => trim($m[1]), 'label' => trim(strip_tags($m[2]))];

            return ' '.$key.' ';
        }, $working) ?? $working;

        // 2. Capture [url]https://...[/url]
        $working = preg_replace_callback('/\[url\](https?:\/\/[^\s\[]+)\[\/url\]/is', function (array $m) use (&$urlPlaceholders): string {
            $key = '%%OBB_PREV_URL_'.count($urlPlaceholders).'%%';
            $urlPlaceholders[$key] = ['href' => trim($m[1]), 'label' => ''];

            return ' '.$key.' ';
        }, $working) ?? $working;

        // 3. Remove [quote]...[/quote] blocks completely so previews show the author's own words first
        $working = preg_replace('/\[quote(?:=[^\]]+)?\].*?\[\/quote\]/is', ' ', $working) ?? $working;

        // 4. Flatten remaining BBCode tags via plainExcerpt logic
        $working = preg_replace('/\[code\](.*?)\[\/code\]/is', ' $1 ', $working) ?? $working;
        $working = preg_replace('/\[\*\]\s*/i', ' • ', $working) ?? $working;
        $working = preg_replace('/\[\/?(?:list|quote(?:=[^\]]+)?|b|i|u|s|color(?:=[^\]]+)?|size(?:=[^\]]+)?|center|right|url(?:=[^\]]+)?|img|spoiler|attach(?:=\d+)?)\]/i', ' ', $working) ?? $working;
        $working = strip_tags($working);
        $working = str_replace('%%OBB_SPOILER_MARK%%', '[Spoiler]', $working);

        // 5. Capture raw plain-text URLs
        $working = preg_replace_callback('/(https?:\/\/[^\s<>"\']+)/i', function (array $m) use (&$urlPlaceholders): string {
            $href = rtrim($m[1], '.,;:!?)');
            $trail = substr($m[1], strlen($href));
            $key = '%%OBB_PREV_URL_'.count($urlPlaceholders).'%%';
            $urlPlaceholders[$key] = ['href' => $href, 'label' => ''];

            return $key.$trail;
        }, $working) ?? $working;

        $clean = ltrim(trim(preg_replace('/\s+/u', ' ', $working) ?? ''), '• ');
        // Truncate before substituting HTML so tags are never split mid-markup
        $truncated = \Illuminate\Support\Str::limit($clean, $maxChars);
        $escaped = e($truncated);

        // 6. Subtle @mention highlight
        $escaped = preg_replace(
            '/(^|[\s(])(@[A-Za-z0-9_.\-ÄÖÜäöüß]{2,32})/u',
            '$1<span class="text-sky-700 font-medium">$2</span>',
            $escaped
        ) ?? $escaped;

        // 7. Restore URL placeholders as compact link-icon + domain chips (full href preserved!)
        $linkIcon = '<svg class="inline-block w-3 h-3 -mt-0.5 mr-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>';
        foreach ($urlPlaceholders as $key => $info) {
            $href = $info['href'];
            $host = parse_url($href, PHP_URL_HOST) ?: $href;
            $host = preg_replace('/^www\./i', '', $host) ?: $host;
            $display = $info['label'] !== '' && ! preg_match('#^https?://#i', $info['label'])
                ? \Illuminate\Support\Str::limit($info['label'], 40)
                : $host;
            $anchor = '<a href="'.e($href).'" target="_blank" rel="noopener noreferrer" class="inline-flex items-center text-sky-700 hover:text-sky-800 hover:underline font-medium break-all" title="'.e($href).'">'.$linkIcon.e($display).'</a>';
            $escaped = str_replace(e($key), $anchor, $escaped);
        }

        // Remove any half-truncated placeholder token at the end
        $escaped = preg_replace('/%%OBB_PREV_URL_\d*[^\s]*/', '', $escaped) ?? $escaped;

        return trim($escaped);
    }

    /**
     * Convert standalone YouTube URLs and internal /thread/{id} URLs into clean preview cards,
     * and auto-link remaining plain URLs outside HTML tags.
     *
     * @param  array<string, string>  $embedBlocks
     */
    protected static function applyRichEmbeds(string $html, array &$embedBlocks): string
    {
        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $html;
        }

        $appHost = mb_strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $reqHost = mb_strtolower((string) (request()?->getHost() ?? ''));

        $inAnchor = 0;

        foreach ($parts as $index => $part) {
            if ($part === '') {
                continue;
            }
            if ($part[0] === '<') {
                if (preg_match('/^<a\b/i', $part)) {
                    $inAnchor++;
                } elseif (preg_match('/^<\/a>/i', $part) && $inAnchor > 0) {
                    $inAnchor--;
                }
                continue;
            }
            if ($inAnchor > 0) {
                continue;
            }

            // 1) Standalone YouTube URL on its own line -> responsive 16:9 embed card
            $part = (string) preg_replace_callback(
                '/(^|\R)[ \t]*(https?:\/\/(?:www\.|m\.)?(?:youtube\.com\/(?:watch\?v=|shorts\/|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})[^\s<]*)[ \t]*(?=\R|$)/i',
                function (array $m) use (&$embedBlocks): string {
                    $prefix = $m[1];
                    $rawUrl = $m[2];
                    $videoId = $m[3];
                    $token = '%%OBB_EMBED_BLOCK_'.count($embedBlocks).'%%';

                    $embedBlocks[$token] = '<div class="obb-embed-card obb-embed-youtube my-2.5 max-w-[560px] rounded-[6px] overflow-hidden border border-[#e5edf5] bg-white">'
                        .'<div class="relative w-full bg-[#061b31]" style="padding-top:56.25%;">'
                        .'<iframe src="https://www.youtube-nocookie.com/embed/'.e($videoId).'" title="YouTube Video" loading="lazy" allowfullscreen '
                        .'referrerpolicy="strict-origin-when-cross-origin" '
                        .'class="absolute inset-0 w-full h-full border-0"></iframe>'
                        .'</div>'
                        .'<div class="px-3 py-1.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-between gap-2 text-[11px] text-[#50617a]">'
                        .'<span class="font-semibold text-[#061b31] flex items-center gap-1.5"><span class="inline-block w-2 h-2 rounded-full bg-[#ef4444]"></span>YouTube</span>'
                        .'<a href="'.$rawUrl.'" target="_blank" rel="noopener noreferrer" class="truncate hover:underline text-[#533afd]">Auf YouTube öffnen ↗</a>'
                        .'</div>'
                        .'</div>';

                    return $prefix.$token;
                },
                $part
            );

            // 1b) Standalone TikTok Video URL -> vertical TikTok embed player card
            $part = (string) preg_replace_callback(
                '/(^|\R)[ \t]*(https?:\/\/(?:www\.|m\.)?tiktok\.com\/@[^\/\s<]+\/(?:video|photo)\/(\d+)[^\s<]*)[ \t]*(?=\R|$)/i',
                function (array $m) use (&$embedBlocks): string {
                    $prefix = $m[1];
                    $rawUrl = $m[2];
                    $videoId = $m[3];
                    $token = '%%OBB_EMBED_BLOCK_'.count($embedBlocks).'%%';

                    $embedBlocks[$token] = '<div class="obb-embed-card obb-embed-tiktok my-2.5 max-w-[340px] rounded-[6px] overflow-hidden border border-[#e5edf5] bg-white">'
                        .'<iframe src="https://www.tiktok.com/embed/v2/'.e($videoId).'" title="TikTok Video" loading="lazy" allowfullscreen '
                        .'class="w-full border-0 block bg-black" style="height:575px;"></iframe>'
                        .'<div class="px-3 py-1.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-between gap-2 text-[11px] text-[#50617a]">'
                        .'<span class="font-semibold text-[#061b31] flex items-center gap-1.5"><span class="inline-block w-2 h-2 rounded-full bg-[#061b31]"></span>TikTok</span>'
                        .'<a href="'.$rawUrl.'" target="_blank" rel="noopener noreferrer" class="truncate hover:underline text-[#533afd]">Auf TikTok öffnen ↗</a>'
                        .'</div>'
                        .'</div>';

                    return $prefix.$token;
                },
                $part
            );

            // 1c) Standalone Vimeo Video URL -> responsive 16:9 embed card
            $part = (string) preg_replace_callback(
                '/(^|\R)[ \t]*(https?:\/\/(?:www\.)?vimeo\.com\/(\d+)[^\s<]*)[ \t]*(?=\R|$)/i',
                function (array $m) use (&$embedBlocks): string {
                    $prefix = $m[1];
                    $rawUrl = $m[2];
                    $videoId = $m[3];
                    $token = '%%OBB_EMBED_BLOCK_'.count($embedBlocks).'%%';

                    $embedBlocks[$token] = '<div class="obb-embed-card obb-embed-vimeo my-2.5 max-w-[560px] rounded-[6px] overflow-hidden border border-[#e5edf5] bg-white">'
                        .'<div class="relative w-full bg-[#061b31]" style="padding-top:56.25%;">'
                        .'<iframe src="https://player.vimeo.com/video/'.e($videoId).'?dnt=1" title="Vimeo Video" loading="lazy" allowfullscreen '
                        .'class="absolute inset-0 w-full h-full border-0"></iframe>'
                        .'</div>'
                        .'<div class="px-3 py-1.5 bg-[#f8fafd] border-t border-[#e5edf5] flex items-center justify-between gap-2 text-[11px] text-[#50617a]">'
                        .'<span class="font-semibold text-[#061b31] flex items-center gap-1.5"><span class="inline-block w-2 h-2 rounded-full bg-[#1ab7ea]"></span>Vimeo</span>'
                        .'<a href="'.$rawUrl.'" target="_blank" rel="noopener noreferrer" class="truncate hover:underline text-[#533afd]">Auf Vimeo öffnen ↗</a>'
                        .'</div>'
                        .'</div>';

                    return $prefix.$token;
                },
                $part
            );

            // 1d) Standalone Spotify Track/Album/Playlist/Episode URL -> Spotify embed player
            $part = (string) preg_replace_callback(
                '/(^|\R)[ \t]*(https?:\/\/open\.spotify\.com\/(?:intl-[a-z]{2}\/)?(track|album|playlist|episode)\/([A-Za-z0-9]+)[^\s<]*)[ \t]*(?=\R|$)/i',
                function (array $m) use (&$embedBlocks): string {
                    $prefix = $m[1];
                    $rawUrl = $m[2];
                    $type = strtolower($m[3]);
                    $spotifyId = $m[4];
                    $height = in_array($type, ['track', 'episode'], true) ? 152 : 352;
                    $token = '%%OBB_EMBED_BLOCK_'.count($embedBlocks).'%%';

                    $embedBlocks[$token] = '<div class="obb-embed-card obb-embed-spotify my-2.5 max-w-[520px] rounded-[8px] overflow-hidden border border-[#e5edf5] bg-white">'
                        .'<iframe src="https://open.spotify.com/embed/'.e($type).'/'.e($spotifyId).'" title="Spotify Player" loading="lazy" '
                        .'allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" '
                        .'class="w-full border-0 block" style="height:'.$height.'px;"></iframe>'
                        .'</div>';

                    return $prefix.$token;
                },
                $part
            );

            // 1e) Standalone Twitch Video/Channel URL -> clean Twitch preview card
            $part = (string) preg_replace_callback(
                '/(^|\R)[ \t]*(https?:\/\/(?:www\.)?twitch\.tv\/(?:videos\/(\d+)|([A-Za-z0-9_]{3,25})\/clip\/([A-Za-z0-9_-]+))[^\s<]*)[ \t]*(?=\R|$)/i',
                function (array $m) use (&$embedBlocks): string {
                    $prefix = $m[1];
                    $rawUrl = $m[2];
                    $label = ! empty($m[3]) ? 'Twitch Video #'.$m[3] : 'Twitch Clip von '.($m[4] ?? 'Streamer');
                    $token = '%%OBB_EMBED_BLOCK_'.count($embedBlocks).'%%';

                    $embedBlocks[$token] = '<a href="'.$rawUrl.'" target="_blank" rel="noopener noreferrer" class="obb-embed-card obb-embed-twitch my-2.5 max-w-[520px] flex items-center justify-between gap-3 rounded-[6px] border border-[#e5edf5] bg-[#f8fafd] hover:border-[#9146ff] px-4 py-3 no-underline transition-colors">'
                        .'<div class="min-w-0">'
                        .'<div class="text-[10.5px] font-semibold uppercase tracking-[0.05em] text-[#9146ff] flex items-center gap-1.5"><span class="inline-block w-2 h-2 rounded-full bg-[#9146ff]"></span>Twitch</div>'
                        .'<div class="text-[13px] font-semibold text-[#061b31] truncate mt-0.5">'.e($label).'</div>'
                        .'<div class="text-[11px] text-[#64748d] truncate">'.$rawUrl.'</div>'
                        .'</div>'
                        .'<span class="px-2.5 py-1 rounded-[4px] bg-[#9146ff] text-white text-[11px] font-semibold shrink-0">Ansehen ↗</span>'
                        .'</a>';

                    return $prefix.$token;
                },
                $part
            );

            // 2) Standalone internal thread link (http(s)://host/thread/ID or /thread/ID) -> Rich Thread Preview Card
            $part = (string) preg_replace_callback(
                '/(^|\R)[ \t]*(?:https?:\/\/([A-Za-z0-9.\-:]+))?(\/thread\/(\d+)(?:#post-\d+)?)[ \t]*(?=\R|$)/i',
                function (array $m) use (&$embedBlocks, $appHost, $reqHost): string {
                    $prefix = $m[1];
                    $host = mb_strtolower(preg_replace('/:\d+$/', '', (string) ($m[2] ?? '')));
                    $path = $m[3];
                    $threadId = (int) $m[4];

                    if ($host !== '' && $host !== $appHost && $host !== $reqHost && ! in_array($host, ['localhost', '127.0.0.1'], true)) {
                        return $m[0];
                    }

                    if (! Schema::hasTable('threads')) {
                        return $m[0];
                    }

                    $thread = Thread::query()->with(['board', 'user'])->find($threadId);
                    if ($thread === null || $thread->board === null || ! $thread->board->userCan(Auth::user(), 'can_view')) {
                        return $m[0];
                    }

                    $token = '%%OBB_EMBED_BLOCK_'.count($embedBlocks).'%%';
                    $url = e(route('forum.thread', $thread));
                    $boardTitle = e($thread->board->title);
                    $title = e($thread->title);
                    $author = e($thread->user?->name ?? 'Gast');
                    $prefixHtml = ($thread->prefix && Setting::featureEnabled('feature_thread_prefixes'))
                        ? '<span class="px-1.5 py-0.5 rounded-[3px] bg-[#f5f5ff] border border-[#e2e4ff] text-[#533afd] text-[10px] font-semibold mr-1">['.e($thread->prefix).']</span>'
                        : '';

                    $embedBlocks[$token] = '<a href="'.$url.'" class="obb-embed-card obb-embed-thread my-2.5 max-w-[560px] block rounded-[6px] border border-[#e5edf5] bg-[#f8fafd] hover:border-[#533afd] px-3.5 py-2.5 no-underline transition-colors">'
                        .'<div class="flex items-center justify-between gap-2 text-[10.5px] text-[#64748d] mb-1">'
                        .'<span class="font-semibold uppercase tracking-[0.04em] text-[#533afd]">'.$boardTitle.'</span>'
                        .'<span>'.number_format($thread->replies_count, 0, ',', '.').' Antworten &middot; '.number_format($thread->views_count, 0, ',', '.').' Hits</span>'
                        .'</div>'
                        .'<div class="text-[13px] font-semibold text-[#061b31] leading-snug">'.$prefixHtml.$title.'</div>'
                        .'<div class="text-[11px] text-[#64748d] mt-1">von '.$author.' &middot; '.$thread->created_at->format('d.m.Y').'</div>'
                        .'</a>';

                    return $prefix.$token;
                },
                $part
            );

            // 3) Auto-link remaining bare URLs in text
            $part = (string) preg_replace_callback(
                '/(?<!["\'=])(https?:\/\/[^\s<"\']+)/i',
                function (array $m): string {
                    $url = rtrim($m[1], '.,;:!?)');
                    $trail = substr($m[1], strlen($url));

                    return '<a href="'.$url.'" target="_blank" rel="noopener noreferrer">'.$url.'</a>'.$trail;
                },
                $part
            );

            $parts[$index] = $part;
        }

        return implode('', $parts);
    }

    /**
     * Render @username mentions as clickable profile badges outside HTML tags.
     */
    protected static function applyMentions(string $html): string
    {
        if (! str_contains($html, '@') || ! Schema::hasTable('users')) {
            return $html;
        }

        if (! preg_match_all('/(?<![A-Za-z0-9_.\-])@([A-Za-z0-9_.\-]{2,32})/u', $html, $allMatches)) {
            return $html;
        }

        $names = array_values(array_unique(array_map('mb_strtolower', $allMatches[1])));
        if ($names === []) {
            return $html;
        }

        $users = User::query()
            ->with('group')
            ->whereRaw('LOWER(name) IN ('.implode(',', array_fill(0, count($names), '?')).')', $names)
            ->get(['id', 'name', 'user_group_id'])
            ->keyBy(fn (User $u): string => mb_strtolower($u->name));

        if ($users->isEmpty()) {
            return $html;
        }

        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $html;
        }

        $inAnchor = 0;
        foreach ($parts as $index => $part) {
            if ($part === '') {
                continue;
            }
            if ($part[0] === '<') {
                if (preg_match('/^<a\b/i', $part)) {
                    $inAnchor++;
                } elseif (preg_match('/^<\/a>/i', $part) && $inAnchor > 0) {
                    $inAnchor--;
                }
                continue;
            }
            if ($inAnchor > 0 || ! str_contains($part, '@')) {
                continue;
            }

            $parts[$index] = (string) preg_replace_callback(
                '/(?<![A-Za-z0-9_.\-])@([A-Za-z0-9_.\-]{2,32})/u',
                function (array $m) use ($users): string {
                    $u = $users->get(mb_strtolower($m[1]));
                    if ($u === null) {
                        return $m[0];
                    }

                    $mentionCss = $u->group?->mentionCssVars() ?? '--mention-light: #0069a8; --mention-dark: #38bdf8;';

                    return '<a href="'.e(route('members.show', $u)).'" class="obb-mention inline-flex items-center px-1.5 py-0.2 rounded-[4px] font-semibold text-[0.92em] transition-colors" style="'.e($mentionCss).'">@'.e($u->name).'</a>';
                },
                $part
            );
        }

        return implode('', $parts);
    }

    protected static function applyBadwords(string $html): string
    {
        $rawList = trim((string) Setting::getValue('badwords', ''));
        if ($rawList === '') {
            return $html;
        }

        $words = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $rawList))));
        if ($words === []) {
            return $html;
        }

        $replacement = e((string) Setting::getValue('badword_replacement', '***'));
        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $html;
        }

        foreach ($parts as $index => $part) {
            if ($part === '' || $part[0] === '<') {
                continue;
            }

            foreach ($words as $word) {
                $escapedWord = e($word);
                if ($escapedWord === '') {
                    continue;
                }
                $part = (string) preg_replace('/\b'.preg_quote($escapedWord, '/').'\b/iu', $replacement, $part);
            }

            $parts[$index] = $part;
        }

        return implode('', $parts);
    }

    protected static function replaceSmilies(string $html): string
    {
        $smilies = Smiley::allCached();
        if ($smilies->isEmpty()) {
            return $html;
        }

        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $html;
        }

        foreach ($parts as $index => $part) {
            if ($part === '' || $part[0] === '<') {
                continue;
            }

            foreach ($smilies as $smiley) {
                $code = e($smiley->code);
                if ($smiley->image_path && file_exists(public_path($smiley->image_path))) {
                    $replacement = '<img src="'.asset($smiley->image_path).'" alt="'.e($smiley->title).'" title="'.e($smiley->title).'" class="inline align-middle">';
                } else {
                    $replacement = '<span class="inline-block align-middle" title="'.e($smiley->title).'">'.e($smiley->fallback_glyph).'</span>';
                }

                $pattern = '/(?<![A-Za-z0-9])'.preg_quote($code, '/').'(?![A-Za-z0-9\/])/';
                $part = (string) preg_replace($pattern, $replacement, $part);
            }

            $parts[$index] = $part;
        }

        return implode('', $parts);
    }

    /**
     * Compute a WCAG-AA-readable dark-mode variant (>= 5:1 on #111827) for free-form [color=...] tags
     * without altering stored user content.
     */
    protected static function darkSafeColor(string $raw): string
    {
        $namedMap = [
            'black' => '#E2E8F0',
            'navy' => '#8AB4FF',
            'darkblue' => '#8AB4FF',
            'mediumblue' => '#8AB4FF',
            'blue' => '#76ADFF',
            'royalblue' => '#82B4FF',
            'indigo' => '#B3A4FF',
            'purple' => '#D0A2FF',
            'darkviolet' => '#D0A2FF',
            'rebeccapurple' => '#C5A6FF',
            'green' => '#65D99A',
            'darkgreen' => '#65D99A',
            'forestgreen' => '#65D99A',
            'seagreen' => '#65D99A',
            'teal' => '#5EEAD4',
            'darkcyan' => '#5EEAD4',
            'olive' => '#D4E157',
            'maroon' => '#FF9494',
            'darkred' => '#FF8585',
            'firebrick' => '#FF8585',
            'crimson' => '#FF8599',
            'red' => '#FF8585',
            'brown' => '#F5A67E',
            'saddlebrown' => '#F5A67E',
            'sienna' => '#F5A67E',
            'chocolate' => '#FBB078',
            'darkorange' => '#FFB067',
            'orange' => '#FDBA74',
            'goldenrod' => '#FCD34D',
            'darkgoldenrod' => '#FCD34D',
            'gray' => '#CBD5E1',
            'grey' => '#CBD5E1',
            'dimgray' => '#CBD5E1',
            'dimgrey' => '#CBD5E1',
            'slategray' => '#CBD5E1',
            'darkslategray' => '#CBD5E1',
        ];

        $lower = strtolower(trim($raw));
        if (isset($namedMap[$lower])) {
            return $namedMap[$lower];
        }

        if (preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', $lower, $m)) {
            $hex = $m[1];
            if (strlen($hex) === 3) {
                $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
            }
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));

            $toLin = static function (int $c): float {
                $v = $c / 255.0;

                return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
            };
            $lum = 0.2126 * $toLin($r) + 0.7152 * $toLin($g) + 0.0722 * $toLin($b);
            if ($lum < 0.26) {
                for ($step = 1; $step <= 20; $step++) {
                    $t = $step * 0.05;
                    $nr = (int) round($r + (255 - $r) * $t);
                    $ng = (int) round($g + (255 - $g) * $t);
                    $nb = (int) round($b + (255 - $b) * $t);
                    $nLum = 0.2126 * $toLin($nr) + 0.7152 * $toLin($ng) + 0.0722 * $toLin($nb);
                    if ($nLum >= 0.30) {
                        return sprintf('#%02X%02X%02X', $nr, $ng, $nb);
                    }
                }

                return '#E2E8F0';
            }

            return '#'.strtoupper($hex);
        }

        return $raw;
    }
}
