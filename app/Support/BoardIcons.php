<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Curated Lucide-style open-source 24x24 SVG line icon registry for AstraBB boards, categories & awards.
 */
class BoardIcons
{
    /**
     * Ordered filter categories for the shared ACP icon picker.
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'all' => 'Alle',
            'forum' => 'Forum & Support',
            'tech' => 'Technik & Entwicklung',
            'gaming' => 'Gaming & Medien',
            'sport' => 'Sport & Freizeit',
            'life' => 'Alltag & Gesellschaft',
        ];
    }

    /**
     * Full standard icon catalog (all existing IDs preserved + curated community icons).
     *
     * @return array<string, array{label: string, categories: list<string>, keywords: list<string>, paths: string}>
     */
    public static function catalog(): array
    {
        return [
            // --- Bestehende 69 Standard-Icons (IDs unverändert erhalten) ---
            'megaphone' => [
                'label' => 'Megafon',
                'categories' => ['forum'],
                'keywords' => ['news', 'ankündigung', 'ankündigungen', 'aktuell', 'meldung', 'broadcast', 'announcement'],
                'paths' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
            ],
            'list' => [
                'label' => 'Liste',
                'categories' => ['forum'],
                'keywords' => ['liste', 'alle', 'übersicht', 'punkte', 'menü', 'aufzählung', 'katalog', 'faq', 'list'],
                'paths' => '<line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/>',
            ],
            'search' => [
                'label' => 'Lupe / Suche',
                'categories' => ['forum', 'tech'],
                'keywords' => ['suche', 'suchen', 'lupe', 'finden', 'navigation', 'filter', 'entdecken', 'search'],
                'paths' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
            ],
            'award' => [
                'label' => 'Auszeichnung',
                'categories' => ['forum', 'gaming'],
                'keywords' => ['auszeichnung', 'auszeichnungen', 'abzeichen', 'orden', 'medaille', 'pokal', 'community', 'badge', 'award'],
                'paths' => '<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"/><circle cx="12" cy="8" r="6"/>',
            ],
            'life-buoy' => [
                'label' => 'Rettungsring',
                'categories' => ['forum'],
                'keywords' => ['hilfe', 'support', 'frage', 'fragen', 'notfall', 'help', 'rettung'],
                'paths' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><path d="m4.93 4.93 4.24 4.24"/><path d="m14.83 9.17 4.24-4.24"/><path d="m14.83 14.83 4.24 4.24"/><path d="m9.17 14.83-4.24 4.24"/>',
            ],
            'user-plus' => [
                'label' => 'Benutzer +',
                'categories' => ['forum'],
                'keywords' => ['vorstellungen', 'begrüßung', 'neu hier', 'willkommen', 'mitglied', 'registrierung', 'welcome'],
                'paths' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/>',
            ],
            'messages-square' => [
                'label' => 'Sprechblasen',
                'categories' => ['forum'],
                'keywords' => ['diskussion', 'chat', 'themen', 'forum', 'austausch', 'talk', 'discussion'],
                'paths' => '<path d="M14 9a2 2 0 0 1-2 2H6l-4 4V4c0-1.1.9-2 2-2h8a2 2 0 0 1 2 2z"/><path d="M18 9h2a2 2 0 0 1 2 2v11l-4-4h-6a2 2 0 0 1-2-2v-1"/>',
            ],
            'monitor' => [
                'label' => 'Monitor',
                'categories' => ['tech'],
                'keywords' => ['technik', 'hardware', 'pc', 'desktop', 'bildschirm', 'computer', 'display'],
                'paths' => '<rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/>',
            ],
            'gamepad-2' => [
                'label' => 'Gamepad',
                'categories' => ['gaming'],
                'keywords' => ['gaming', 'spiele', 'zocken', 'konsole', 'controller', 'videospiele', 'games'],
                'paths' => '<line x1="6" x2="10" y1="11" y2="11"/><line x1="8" x2="8" y1="9" y2="13"/><line x1="15" x2="15.01" y1="12" y2="12"/><line x1="18" x2="18.01" y1="10" y2="10"/><path d="M17.32 5H6.68a4 4 0 0 0-3.978 3.59c-.006.052-.01.101-.017.152C2.604 9.416 2 14.456 2 16a3 3 0 0 0 3 3c1 0 1.5-.5 2-1l1.414-1.414A2 2 0 0 1 9.828 16h4.344a2 2 0 0 1 1.414.586L17 18c.5.5 1 1 2 1a3 3 0 0 0 3-3c0-1.545-.604-6.584-.685-7.258-.007-.05-.011-.1-.017-.151A4 4 0 0 0 17.32 5z"/>',
            ],
            'palette' => [
                'label' => 'Farbpalette',
                'categories' => ['gaming'],
                'keywords' => ['styles', 'grafik', 'design', 'kunst', 'theme', 'farben', 'kreativ', 'art'],
                'paths' => '<circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>',
            ],
            'code-2' => [
                'label' => 'Code-Klammern',
                'categories' => ['tech'],
                'keywords' => ['entwicklung', 'programmieren', 'php', 'laravel', 'javascript', 'html', 'css', 'dev', 'coding'],
                'paths' => '<path d="m18 16 4-4-4-4"/><path d="m6 8-4 4 4 4"/><path d="m14.5 4-5 16"/>',
            ],
            'archive' => [
                'label' => 'Archivbox',
                'categories' => ['forum'],
                'keywords' => ['archiv', 'alt', 'ablage', 'historie', 'kiste', 'storage'],
                'paths' => '<rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>',
            ],
            'flame' => [
                'label' => 'Flamme',
                'categories' => ['forum', 'gaming'],
                'keywords' => ['beliebt', 'trends', 'heiß', 'hot', 'feuer', 'aktiv', 'trending'],
                'paths' => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
            ],
            'book-open' => [
                'label' => 'Buch',
                'categories' => ['forum', 'life'],
                'keywords' => ['wissen', 'guides', 'dokumentation', 'doku', 'lesen', 'wiki', 'literatur', 'handbuch', 'faq'],
                'paths' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
            ],
            'lightbulb' => [
                'label' => 'Glühbirne',
                'categories' => ['forum', 'tech'],
                'keywords' => ['ideen', 'feedback', 'vorschläge', 'tipp', 'tipps', 'kreativ', 'idea'],
                'paths' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>',
            ],
            'wrench' => [
                'label' => 'Werkzeug',
                'categories' => ['forum', 'tech'],
                'keywords' => ['support', 'mods', 'schraubenschlüssel', 'wartung', 'reparatur', 'basteln', 'tools'],
                'paths' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
            ],
            'shield' => [
                'label' => 'Schild',
                'categories' => ['forum'],
                'keywords' => ['regeln', 'team', 'moderation', 'sicherheit', 'schutz', 'admin', 'security'],
                'paths' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
            ],
            'terminal' => [
                'label' => 'Terminal',
                'categories' => ['tech'],
                'keywords' => ['server', 'cli', 'konsole', 'linux', 'bash', 'shell', 'kommandozeile'],
                'paths' => '<polyline points="4 17 10 11 4 5"/><line x1="12" x2="20" y1="19" y2="19"/>',
            ],
            'camera' => [
                'label' => 'Kamera',
                'categories' => ['gaming'],
                'keywords' => ['foto', 'fotografie', 'medien', 'bilder', 'galerie', 'photo'],
                'paths' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>',
            ],
            'music' => [
                'label' => 'Musik',
                'categories' => ['gaming'],
                'keywords' => ['audio', 'kultur', 'songs', 'band', 'konzert', 'noten', 'sound'],
                'paths' => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
            ],
            'globe' => [
                'label' => 'Globus',
                'categories' => ['tech', 'sport'],
                'keywords' => ['web', 'projekte', 'internet', 'welt', 'international', 'reisen', 'world'],
                'paths' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
            ],
            'sparkles' => [
                'label' => 'Funken',
                'categories' => ['gaming', 'forum'],
                'keywords' => ['showcase', 'neu', 'highlights', 'magie', 'ki', 'ai', 'special'],
                'paths' => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/>',
            ],
            'coffee' => [
                'label' => 'Kaffee',
                'categories' => ['life', 'forum'],
                'keywords' => ['off-topic', 'lounge', 'plauderecke', 'smalltalk', 'pause', 'café', 'treffpunkt'],
                'paths' => '<path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/>',
            ],
            'star' => [
                'label' => 'Stern',
                'categories' => ['forum', 'gaming'],
                'keywords' => ['highlights', 'favoriten', 'bewertung', 'auszeichnung', 'top', 'best'],
                'paths' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
            ],
            'lock' => [
                'label' => 'Schloss',
                'categories' => ['forum'],
                'keywords' => ['geschlossen', 'privat', 'intern', 'sicherheit', 'gesperrt', 'private'],
                'paths' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            ],
            'external-link' => [
                'label' => 'Externer Link',
                'categories' => ['forum'],
                'keywords' => ['weiterleitung', 'partner', 'website', 'url', 'verweis', 'link'],
                'paths' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
            ],
            'folder' => [
                'label' => 'Ordner',
                'categories' => ['forum'],
                'keywords' => ['allgemein', 'kategorie', 'sammlung', 'dateien', 'verzeichnis', 'directory'],
                'paths' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
            ],
            'snowflake' => [
                'label' => 'Schneeflocke',
                'categories' => ['sport'],
                'keywords' => ['eisbrecher', 'winter', 'schnee', 'kälte', 'ski', 'wetter'],
                'paths' => '<line x1="2" x2="22" y1="12" y2="12"/><line x1="12" x2="12" y1="2" y2="22"/><path d="m20 16-4-4 4-4"/><path d="m4 8 4 4-4 4"/><path d="m16 4-4 4-4-4"/><path d="m8 20 4-4 4 4"/>',
            ],
            'calendar' => [
                'label' => 'Kalender',
                'categories' => ['forum', 'sport'],
                'keywords' => ['aktivität', 'termine', 'events', 'veranstaltungen', 'datum', 'schedule'],
                'paths' => '<rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>',
            ],
            'signpost' => [
                'label' => 'Wegweiser',
                'categories' => ['forum', 'sport'],
                'keywords' => ['vielfalt', 'orientierung', 'navigation', 'einstieg', 'route', 'guide'],
                'paths' => '<path d="M12 3v3"/><path d="M18.5 13h-13L2 9.5 5.5 6h13L22 9.5Z"/><path d="M12 13v8"/>',
            ],
            'rotate-ccw' => [
                'label' => 'Rückwärtspfeil',
                'categories' => ['forum'],
                'keywords' => ['comeback', 'rückblick', 'retro', 'historie', 'wiederherstellen', 'undo'],
                'paths' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
            ],
            'armchair' => [
                'label' => 'Sessel',
                'categories' => ['life'],
                'keywords' => ['inventar', 'gemütlich', 'lounge', 'wohnen', 'entspannen', 'sofa'],
                'paths' => '<path d="M19 9V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v3"/><path d="M3 16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v1.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V11a2 2 0 0 0-4 0z"/><path d="M5 18v2"/><path d="M19 18v2"/>',
            ],
            'mountain' => [
                'label' => 'Berg',
                'categories' => ['sport'],
                'keywords' => ['urgestein', 'wandern', 'alpen', 'natur', 'outdoor', 'gipfel'],
                'paths' => '<path d="m8 3 4 8 5-5 5 15H2L8 3z"/>',
            ],
            'heart' => [
                'label' => 'Herz',
                'categories' => ['life', 'forum'],
                'keywords' => ['dankbarkeit', 'liebe', 'community', 'beziehung', 'gesundheit', 'favorit'],
                'paths' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
            ],
            'hand-helping' => [
                'label' => 'Helfende Hand',
                'categories' => ['forum', 'life'],
                'keywords' => ['hilfsbereit', 'support', 'spende', 'sozial', 'ehrenamt', 'hilfe'],
                'paths' => '<path d="M11 12h2a2 2 0 1 0 0-4h-3c-.6 0-1.1.2-1.4.6L3 14"/><path d="m7 18 1.6-1.4c.3-.4.8-.6 1.4-.6h4c1.1 0 2.1-.4 2.8-1.2l4.6-4.4a2 2 0 0 0-2.75-2.91l-4.2 3.9"/><path d="m2 13 6 6"/>',
            ],
            'target' => [
                'label' => 'Zielscheibe',
                'categories' => ['gaming', 'sport'],
                'keywords' => ['volltreffer', 'ziel', 'challenge', 'esport', 'wettbewerb', 'fokus'],
                'paths' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
            ],
            'gem' => [
                'label' => 'Diamant',
                'categories' => ['gaming', 'life'],
                'keywords' => ['geheimtipp', 'premium', 'schatz', 'sammlung', 'vip', 'edelstein'],
                'paths' => '<path d="M6 3h12l4 6-10 13L2 9Z"/><path d="M11 3 8 9l4 13 4-13-3-6"/><path d="M2 9h20"/>',
            ],
            'trophy' => [
                'label' => 'Pokal',
                'categories' => ['gaming', 'sport'],
                'keywords' => ['publikumsliebling', 'wettbewerb', 'turnier', 'gewinn', 'rangliste', 'contest'],
                'paths' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
            ],
            'save' => [
                'label' => 'Diskette',
                'categories' => ['tech', 'gaming'],
                'keywords' => ['goldene diskette', 'retro', 'speichern', 'backup', 'nostalgie', 'floppy'],
                'paths' => '<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/>',
            ],
            'newspaper' => [
                'label' => 'Zeitung',
                'categories' => ['forum', 'life'],
                'keywords' => ['artikel', 'presse', 'news', 'nachrichten', 'blog', 'magazin'],
                'paths' => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>',
            ],
            'bell' => [
                'label' => 'Glocke',
                'categories' => ['forum'],
                'keywords' => ['hinweise', 'updates', 'benachrichtigung', 'alarm', 'abo', 'notifications'],
                'paths' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
            ],
            'pin' => [
                'label' => 'Pin',
                'categories' => ['forum'],
                'keywords' => ['wichtig', 'angepinnt', 'sticky', 'pinnwand', 'merkliste'],
                'paths' => '<path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/>',
            ],
            'shopping-bag' => [
                'label' => 'Einkaufstasche',
                'categories' => ['life'],
                'keywords' => ['marktplatz', 'markt', 'handel', 'biete', 'suche', 'shop', 'kaufen'],
                'paths' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
            ],
            'tag' => [
                'label' => 'Preisschild',
                'categories' => ['life', 'forum'],
                'keywords' => ['deals', 'angebote', 'schnäppchen', 'rabatt', 'markt', 'etikett', 'prefix'],
                'paths' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
            ],
            'film' => [
                'label' => 'Filmrolle',
                'categories' => ['gaming'],
                'keywords' => ['kino', 'filme', 'film', 'serien', 'movie', 'cinema'],
                'paths' => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 3v18"/><path d="M3 7.5h4"/><path d="M3 12h18"/><path d="M3 16.5h4"/><path d="M17 3v18"/><path d="M17 7.5h4"/><path d="M17 16.5h4"/>',
            ],
            'tv' => [
                'label' => 'Fernseher',
                'categories' => ['gaming'],
                'keywords' => ['tv', 'streaming', 'serien', 'film', 'fernsehen', 'netflix'],
                'paths' => '<rect width="20" height="15" x="2" y="7" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/>',
            ],
            'headphones' => [
                'label' => 'Kopfhörer',
                'categories' => ['gaming'],
                'keywords' => ['audio', 'podcasts', 'podcast', 'musik', 'hifi', 'hören'],
                'paths' => '<path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/>',
            ],
            'smartphone' => [
                'label' => 'Smartphone',
                'categories' => ['tech'],
                'keywords' => ['mobile', 'apps', 'handy', 'ios', 'android', 'telefon'],
                'paths' => '<rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/>',
            ],
            'laptop' => [
                'label' => 'Laptop',
                'categories' => ['tech'],
                'keywords' => ['notebooks', 'notebook', 'mobil', 'computer', 'hardware', 'macbook'],
                'paths' => '<path d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.28 2.55a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45L4 16"/>',
            ],
            'cpu' => [
                'label' => 'Prozessor',
                'categories' => ['tech'],
                'keywords' => ['hardware', 'chips', 'pc', 'elektronik', 'mikrocontroller', 'overclocking'],
                'paths' => '<rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2"/><path d="M15 20v2"/><path d="M2 15h2"/><path d="M2 9h2"/><path d="M20 15h2"/><path d="M20 9h2"/><path d="M9 2v2"/><path d="M9 20v2"/>',
            ],
            'server' => [
                'label' => 'Server',
                'categories' => ['tech'],
                'keywords' => ['hosting', 'netzwerk', 'webspace', 'infrastruktur', 'rechenzentrum', 'rack'],
                'paths' => '<rect width="20" height="8" x="2" y="2" rx="2" ry="2"/><rect width="20" height="8" x="2" y="14" rx="2" ry="2"/><line x1="6" x2="6.01" y1="6" y2="6"/><line x1="6" x2="6.01" y1="18" y2="18"/>',
            ],
            'database' => [
                'label' => 'Datenbank',
                'categories' => ['tech'],
                'keywords' => ['sql', 'mysql', 'daten', 'speicher', 'sqlite', 'postgres'],
                'paths' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/>',
            ],
            'bug' => [
                'label' => 'Käfer',
                'categories' => ['tech', 'forum'],
                'keywords' => ['bug', 'bugtracker', 'fehler', 'issue', 'problem', 'fehlermeldung', 'debug'],
                'paths' => '<path d="m8 2 1.88 1.88"/><path d="M14.12 3.88 16 2"/><path d="M9 7.13v-1a3.003 3.003 0 1 1 6 0v1"/><path d="M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6"/><path d="M12 20v-9"/><path d="M6.53 9C4.6 8.8 3 7.1 3 5"/><path d="M6 13H2"/><path d="M3 21c0-2.1 1.7-3.9 3.8-4"/><path d="M20.97 5c0 2.1-1.6 3.8-3.5 4"/><path d="M22 13h-4"/><path d="M17.2 17c2.1.1 3.8 1.9 3.8 4"/>',
            ],
            'puzzle' => [
                'label' => 'Puzzle',
                'categories' => ['tech', 'gaming'],
                'keywords' => ['plugins', 'erweiterungen', 'add-ons', 'mods', 'hacks', 'rätsel', 'modul'],
                'paths' => '<path d="M19.439 7.85c-.049.322.059.648.289.878l1.568 1.568c.47.47.706 1.087.706 1.704s-.235 1.233-.706 1.704l-1.611 1.611a.98.98 0 0 1-.837.276c-.47-.07-.802-.48-.968-.925a2.501 2.501 0 1 0-3.214 3.214c.446.166.855.497.925.968a.979.979 0 0 1-.276.837l-1.61 1.61a2.404 2.404 0 0 1-1.705.707 2.402 2.402 0 0 1-1.704-.706l-1.568-1.568a1.026 1.026 0 0 0-.877-.29c-.493.074-.84.504-1.02.968a2.5 2.5 0 1 1-3.237-3.237c.464-.18.894-.527.967-1.02a1.026 1.026 0 0 0-.289-.877l-1.568-1.568A2.402 2.402 0 0 1 1.998 12c0-.617.236-1.234.706-1.704L4.23 8.77c.24-.24.581-.353.917-.303.515.077.877.528 1.073 1.01a2.5 2.5 0 1 0 3.259-3.259c-.482-.196-.933-.558-1.01-1.073-.05-.336.062-.676.303-.917l1.525-1.525A2.402 2.402 0 0 1 12 1.998c.617 0 1.234.236 1.704.706l1.568 1.568c.23.23.556.338.877.29.493-.074.84-.504 1.02-.968a2.5 2.5 0 1 1 3.237 3.237c-.464.18-.894.527-.967 1.02Z"/>',
            ],
            'rocket' => [
                'label' => 'Rakete',
                'categories' => ['tech', 'forum'],
                'keywords' => ['releases', 'projekte', 'startups', 'launch', 'weltraum', 'schnellstart'],
                'paths' => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
            ],
            'car' => [
                'label' => 'Auto',
                'categories' => ['sport', 'life'],
                'keywords' => ['kfz', 'mobilität', 'fahrzeug', 'pkw', 'wagen', 'motorsport', 'verkehr'],
                'paths' => '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
            ],
            'bike' => [
                'label' => 'Fahrrad',
                'categories' => ['sport'],
                'keywords' => ['outdoor', 'sport', 'radfahren', 'mtb', 'ebike', 'cycling'],
                'paths' => '<circle cx="18.5" cy="17.5" r="3.5"/><circle cx="5.5" cy="17.5" r="3.5"/><circle cx="15" cy="5" r="1"/><path d="M12 17.5V14l-3-3 4-3 2 3h2"/>',
            ],
            'dumbbell' => [
                'label' => 'Hantel',
                'categories' => ['sport', 'life'],
                'keywords' => ['fitness', 'gesundheit', 'training', 'gym', 'kraftsport', 'workout'],
                'paths' => '<path d="M14.4 14.4 9.6 9.6"/><path d="M18.657 21.485a2 2 0 1 1-2.829-2.828l-1.767 1.768a2 2 0 1 1-2.829-2.829l6.364-6.364a2 2 0 1 1 2.829 2.829l-1.768 1.767a2 2 0 1 1 2.828 2.829z"/><path d="m21.5 21.5-1.4-1.4"/><path d="M3.9 3.9 2.5 2.5"/><path d="M6.404 12.768a2 2 0 1 1-2.829-2.829l1.768-1.767a2 2 0 1 1-2.828-2.829l2.828-2.828a2 2 0 1 1 2.829 2.828l1.767-1.768a2 2 0 1 1 2.829 2.829z"/>',
            ],
            'utensils' => [
                'label' => 'Besteck',
                'categories' => ['life'],
                'keywords' => ['kochen', 'rezepte', 'essen', 'restaurant', 'küche', 'food'],
                'paths' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
            ],
            'plane' => [
                'label' => 'Flugzeug',
                'categories' => ['sport'],
                'keywords' => ['reisen', 'urlaub', 'flug', 'ferien', 'travel', 'welt'],
                'paths' => '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
            ],
            'home' => [
                'label' => 'Haus',
                'categories' => ['life'],
                'keywords' => ['wohnen', 'garten', 'immobilien', 'zuhause', 'einrichtung', 'smarthome'],
                'paths' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
            ],
            'paw-print' => [
                'label' => 'Pfote',
                'categories' => ['life', 'sport'],
                'keywords' => ['haustiere', 'tiere', 'hund', 'katze', 'natur', 'pets'],
                'paths' => '<circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/>',
            ],
            'leaf' => [
                'label' => 'Blatt',
                'categories' => ['sport', 'life'],
                'keywords' => ['umwelt', 'nachhaltigkeit', 'natur', 'garten', 'pflanzen', 'ökologie'],
                'paths' => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
            ],
            'graduation-cap' => [
                'label' => 'Doktorhut',
                'categories' => ['life'],
                'keywords' => ['schule', 'studium', 'bildung', 'universität', 'lernen', 'ausbildung', 'education'],
                'paths' => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
            ],
            'briefcase' => [
                'label' => 'Aktentasche',
                'categories' => ['life'],
                'keywords' => ['job', 'karriere', 'beruf', 'arbeit', 'bewerbung', 'business'],
                'paths' => '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/>',
            ],
            'wallet' => [
                'label' => 'Geldbörse',
                'categories' => ['life'],
                'keywords' => ['finanzen', 'geld', 'budget', 'sparen', 'konto', 'wirtschaft'],
                'paths' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
            ],
            'scale' => [
                'label' => 'Waage',
                'categories' => ['life'],
                'keywords' => ['recht', 'politik', 'gesetz', 'justiz', 'debatte', 'regeln'],
                'paths' => '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
            ],
            'flask-conical' => [
                'label' => 'Kolben',
                'categories' => ['life', 'tech'],
                'keywords' => ['wissenschaft', 'labor', 'chemie', 'forschung', 'experiment', 'science'],
                'paths' => '<path d="M10 2v7.527a2 2 0 0 1-.211.896L4.72 20.55a1 1 0 0 0 .9 1.45h12.76a1 1 0 0 0 .9-1.45l-5.069-10.127A2 2 0 0 1 14 9.527V2"/><path d="M8.5 2h7"/><path d="M7 16h10"/>',
            ],
            'paintbrush' => [
                'label' => 'Pinsel',
                'categories' => ['gaming', 'life'],
                'keywords' => ['kunst', 'diy', 'malen', 'basteln', 'kreativ', 'handwerk'],
                'paths' => '<path d="M18.37 2.63 14 7l-1.59-1.59a2 2 0 0 0-2.82 0L8 7l9 9 1.59-1.59a2 2 0 0 0 0-2.82L17 10l4.37-4.37a2.12 2.12 0 1 0-3-3Z"/><path d="M9 8c-2 3-4 3.5-7 4l8 10c2-1 6-5 6-7"/><path d="M14.5 17.5 4.5 15"/>',
            ],
            'pen-tool' => [
                'label' => 'Zeichenfeder',
                'categories' => ['gaming'],
                'keywords' => ['design', 'texte', 'schreiben', 'grafik', 'illustration', 'vektor'],
                'paths' => '<path d="M15.707 21.293a1 1 0 0 1-1.414 0l-1.586-1.586a1 1 0 0 1 0-1.414l5.586-5.586a1 1 0 0 1 1.414 0l1.586 1.586a1 1 0 0 1 0 1.414z"/><path d="m18 13-1.375-6.874a1 1 0 0 0-.746-.776L3.235 2.028a1 1 0 0 0-1.207 1.207L5.35 15.879a1 1 0 0 0 .776.746L13 18"/><path d="m2.3 2.3 7.286 7.286"/><circle cx="11" cy="11" r="2"/>',
            ],
            'bar-chart-3' => [
                'label' => 'Diagramm',
                'categories' => ['forum', 'life'],
                'keywords' => ['umfragen', 'statistik', 'auswertung', 'zahlen', 'finanzen', 'charts'],
                'paths' => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
            ],
            'mail' => [
                'label' => 'Brief',
                'categories' => ['forum'],
                'keywords' => ['kontakt', 'feedback', 'post', 'nachricht', 'newsletter', 'email'],
                'paths' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
            ],

            // --- Neue Motive: Forum, Support und Organisation (17) ---
            'circle-help' => [
                'label' => 'Fragezeichen',
                'categories' => ['forum'],
                'keywords' => ['frage', 'hilfe', 'faq', 'help', 'question', 'support'],
                'paths' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
            ],
            'info' => [
                'label' => 'Information',
                'categories' => ['forum'],
                'keywords' => ['info', 'hinweis', 'information', 'bekanntmachung', 'details'],
                'paths' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
            ],
            'download' => [
                'label' => 'Download',
                'categories' => ['forum', 'tech'],
                'keywords' => ['downloads', 'datei', 'release', 'herunterladen', 'archiv'],
                'paths' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
            ],
            'upload' => [
                'label' => 'Upload',
                'categories' => ['forum', 'tech'],
                'keywords' => ['hochladen', 'upload', 'datei', 'einreichen', 'teilen'],
                'paths' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
            ],
            'settings' => [
                'label' => 'Einstellungen',
                'categories' => ['forum', 'tech'],
                'keywords' => ['konfiguration', 'zahnrad', 'acp', 'settings', 'optionen', 'system'],
                'paths' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
            ],
            'users' => [
                'label' => 'Benutzergruppe',
                'categories' => ['forum'],
                'keywords' => ['team', 'mitglieder', 'gruppe', 'community', 'clan', 'verein'],
                'paths' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            ],
            'clipboard-list' => [
                'label' => 'Aufgabenliste',
                'categories' => ['forum'],
                'keywords' => ['checklist', 'roadmap', 'todo', 'aufgaben', 'planung', 'protokoll'],
                'paths' => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
            ],
            'file-text' => [
                'label' => 'Dokument',
                'categories' => ['forum'],
                'keywords' => ['anleitung', 'tutorial', 'dokumentation', 'text', 'regeln', 'leitfaden'],
                'paths' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
            ],
            'image' => [
                'label' => 'Bild',
                'categories' => ['forum', 'gaming'],
                'keywords' => ['galerie', 'foto', 'bild', 'screenshot', 'medien', 'artwork'],
                'paths' => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
            ],
            'message-circle' => [
                'label' => 'Einzelne Sprechblase',
                'categories' => ['forum'],
                'keywords' => ['kommentar', 'feedback', 'diskussion', 'chat', 'antwort'],
                'paths' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
            ],
            'file-question' => [
                'label' => 'Frage-Dokument',
                'categories' => ['forum'],
                'keywords' => ['faq', 'wissensdatenbank', 'anleitung', 'hilfe', 'wiki'],
                'paths' => '<path d="M12 17h.01"/><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7z"/><path d="M9.1 9a3 3 0 0 1 5.82 1c0 2-3 3-3 3"/>',
            ],
            'circle-check' => [
                'label' => 'Erledigt',
                'categories' => ['forum'],
                'keywords' => ['gelöst', 'fertig', 'success', 'resolved', 'abgeschlossen', 'ok'],
                'paths' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
            ],
            'triangle-alert' => [
                'label' => 'Warnung',
                'categories' => ['forum'],
                'keywords' => ['fehler', 'achtung', 'wichtig', 'warning', 'störung', 'sicherheit'],
                'paths' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
            ],
            'key-round' => [
                'label' => 'Schlüssel',
                'categories' => ['forum', 'tech'],
                'keywords' => ['zugang', 'sicherheit', 'key', 'rechte', 'login', 'passwort'],
                'paths' => '<path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z"/><circle cx="16.5" cy="7.5" r=".5" fill="currentColor"/>',
            ],
            'package' => [
                'label' => 'Paket',
                'categories' => ['forum', 'tech'],
                'keywords' => ['software', 'release', 'download', 'modul', 'paket', 'lieferung'],
                'paths' => '<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><polyline points="3.29 7 12 12 20.71 7"/><path d="m7.5 4.27 9 5.15"/>',
            ],
            'link' => [
                'label' => 'Verlinkung',
                'categories' => ['forum'],
                'keywords' => ['ressourcen', 'website', 'link', 'partner', 'sammlung', 'url'],
                'paths' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
            ],
            'bookmark' => [
                'label' => 'Lesezeichen',
                'categories' => ['forum'],
                'keywords' => ['sammlung', 'gespeichert', 'bookmark', 'merkliste', 'favoriten'],
                'paths' => '<path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/>',
            ],

            // --- Neue Motive: Technik und Entwicklung (10) ---
            'git-branch' => [
                'label' => 'Versionsverwaltung',
                'categories' => ['tech'],
                'keywords' => ['git', 'branch', 'github', 'source', 'entwicklung', 'repository', 'version'],
                'paths' => '<line x1="6" x2="6" y1="3" y2="15"/><circle cx="18" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M18 9a9 9 0 0 1-9 9"/>',
            ],
            'bot' => [
                'label' => 'Roboter',
                'categories' => ['tech'],
                'keywords' => ['ki', 'ai', 'automatik', 'künstliche intelligenz', 'automation', 'chatbot'],
                'paths' => '<path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/>',
            ],
            'wifi' => [
                'label' => 'WLAN',
                'categories' => ['tech'],
                'keywords' => ['internet', 'funk', 'wlan', 'netzwerk', 'router', 'hotspot'],
                'paths' => '<path d="M12 20h.01"/><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.859a10 10 0 0 1 14 0"/><path d="M8.5 16.429a5 5 0 0 1 7 0"/>',
            ],
            'keyboard' => [
                'label' => 'Tastatur',
                'categories' => ['tech', 'gaming'],
                'keywords' => ['schreiben', 'pc', 'eingabe', 'peripherie', 'mechanical', 'hardware'],
                'paths' => '<path d="M10 8h.01"/><path d="M12 12h.01"/><path d="M14 8h.01"/><path d="M16 12h.01"/><path d="M18 8h.01"/><path d="M6 8h.01"/><path d="M7 16h10"/><path d="M8 12h.01"/><rect width="20" height="16" x="2" y="4" rx="2"/>',
            ],
            'hard-drive' => [
                'label' => 'Festplatte',
                'categories' => ['tech'],
                'keywords' => ['speicher', 'ssd', 'hdd', 'backup', 'nas', 'daten'],
                'paths' => '<line x1="22" x2="2" y1="12" y2="12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/><line x1="6" x2="6.01" y1="16" y2="16"/><line x1="10" x2="10.01" y1="16" y2="16"/>',
            ],
            'network' => [
                'label' => 'Netzwerk',
                'categories' => ['tech'],
                'keywords' => ['lan', 'infrastruktur', 'verbindung', 'switch', 'homelab', 'ethernet'],
                'paths' => '<rect x="16" y="16" width="6" height="6" rx="1"/><rect x="2" y="16" width="6" height="6" rx="1"/><rect x="9" y="2" width="6" height="6" rx="1"/><path d="M5 16v-3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3"/><path d="M12 12V8"/>',
            ],
            'cloud' => [
                'label' => 'Cloud',
                'categories' => ['tech'],
                'keywords' => ['hosting', 'online', 'cloud', 'speicher', 'server', 'saas'],
                'paths' => '<path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/>',
            ],
            'plug' => [
                'label' => 'Stecker',
                'categories' => ['tech'],
                'keywords' => ['plugin', 'strom', 'anschluss', 'integration', 'api', 'energie'],
                'paths' => '<path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/>',
            ],
            'pc-case' => [
                'label' => 'Gehäuse / Computer',
                'categories' => ['tech'],
                'keywords' => ['pc', 'hardware', 'desktop', 'computer', 'tower', 'build'],
                'paths' => '<rect width="14" height="20" x="5" y="2" rx="2"/><path d="M15 14h.01"/><path d="M9 6h6"/><path d="M9 10h6"/>',
            ],
            'radio-tower' => [
                'label' => 'Funkantenne',
                'categories' => ['tech'],
                'keywords' => ['funk', 'netz', 'amateurfunk', 'kommunikation', 'mobilfunk', 'signal'],
                'paths' => '<path d="M4.9 16.1C1 12.2 1 5.8 4.9 1.9"/><path d="M7.8 4.7a6.14 6.14 0 0 0-.8 7.5"/><circle cx="12" cy="9" r="2"/><path d="M16.2 4.8c2 2 2.26 5.11.8 7.47"/><path d="M19.1 1.9a9.96 9.96 0 0 1 0 14.1"/><path d="M9.5 18h5"/><path d="m8 22 4-11 4 11"/>',
            ],

            // --- Neue Motive: Gaming, Medien und Kreatives (12) ---
            'mic' => [
                'label' => 'Mikrofon',
                'categories' => ['gaming'],
                'keywords' => ['podcast', 'aufnahme', 'voice', 'streaming', 'audio', 'radio'],
                'paths' => '<path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/>',
            ],
            'clapperboard' => [
                'label' => 'Filmklappe',
                'categories' => ['gaming'],
                'keywords' => ['kino', 'filme', 'film', 'filmproduktion', 'cinema', 'movie'],
                'paths' => '<path d="M20.2 6 3 11l-.9-2.4c-.3-1.1.3-2.2 1.3-2.5l13.5-4c1.1-.3 2.2.3 2.5 1.3Z"/><path d="m6.2 5.3 3.1 3.9"/><path d="m12.4 3.4 3.1 4"/><path d="M3 11h18v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>',
            ],
            'video' => [
                'label' => 'Videokamera',
                'categories' => ['gaming'],
                'keywords' => ['video', 'aufnahme', 'streaming', 'youtube', 'clips', 'film'],
                'paths' => '<path d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5"/><rect x="2" y="6" width="14" height="12" rx="2"/>',
            ],
            'guitar' => [
                'label' => 'Gitarre',
                'categories' => ['gaming'],
                'keywords' => ['band', 'instrument', 'musik', 'rock', 'metal', 'akustik'],
                'paths' => '<path d="m11.9 12.1 4.514-4.514"/><path d="M20.1 2.3a1 1 0 0 0-1.4 0l-1.114 1.114A2 2 0 0 0 17 4.828v1.344a2 2 0 0 1-.586 1.414A2 2 0 0 1 17.828 7h1.344a2 2 0 0 0 1.414-.586L21.7 5.3a1 1 0 0 0 0-1.4z"/><path d="m6 16 2 2"/><path d="M8.23 9.85A3 3 0 0 1 11 8a5 5 0 0 1 5 5 3 3 0 0 1-1.85 2.77l-.92.38A2 2 0 0 0 12 18a4 4 0 0 1-4 4 6 6 0 0 1-6-6 4 4 0 0 1 4-4 2 2 0 0 0 1.85-1.23z"/>',
            ],
            'dice-5' => [
                'label' => 'Würfel',
                'categories' => ['gaming'],
                'keywords' => ['brettspiele', 'rollenspiel', 'tabletop', 'boardgame', 'gesellschaftsspiele', 'pnp'],
                'paths' => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><path d="M16 8h.01"/><path d="M8 8h.01"/><path d="M8 16h.01"/><path d="M16 16h.01"/><path d="M12 12h.01"/>',
            ],
            'swords' => [
                'label' => 'Schwerter',
                'categories' => ['gaming'],
                'keywords' => ['fantasy', 'rollenspiel', 'rpg', 'kampf', 'mmo', 'pvp', 'turnier'],
                'paths' => '<polyline points="14.5 17.5 3 6 3 3 6 3 17.5 14.5"/><line x1="13" x2="19" y1="19" y2="13"/><line x1="16" x2="20" y1="16" y2="20"/><line x1="19" x2="21" y1="21" y2="19"/><polyline points="14.5 6.5 18 3 21 3 21 6 17.5 9.5"/><line x1="5" x2="9" y1="14" y2="18"/><line x1="7" x2="4" y1="17" y2="20"/><line x1="3" x2="5" y1="19" y2="21"/>',
            ],
            'ghost' => [
                'label' => 'Geist',
                'categories' => ['gaming'],
                'keywords' => ['horror', 'grusel', 'halloween', 'mystery', 'arcade', 'retro'],
                'paths' => '<path d="M9 10h.01"/><path d="M15 10h.01"/><path d="M12 2a8 8 0 0 0-8 8v12l3-3 2.5 2.5L12 19l2.5 2.5L17 19l3 3V10a8 8 0 0 0-8-8z"/>',
            ],
            'joystick' => [
                'label' => 'Joystick',
                'categories' => ['gaming'],
                'keywords' => ['arcade', 'retro', 'konsolen', 'gaming', 'klassiker', 'emulator'],
                'paths' => '<path d="M21 17a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-2Z"/><path d="M6 15v-2"/><path d="M12 15V9"/><circle cx="12" cy="6" r="3"/>',
            ],
            'layers' => [
                'label' => 'Ebenen / Stapel',
                'categories' => ['gaming', 'tech'],
                'keywords' => ['sammlung', 'sammelkarten', 'tcg', 'design', 'collection', 'ebenen'],
                'paths' => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
            ],
            'headset' => [
                'label' => 'Kopfhörer mit Mikrofon',
                'categories' => ['gaming', 'forum'],
                'keywords' => ['voicechat', 'gaming', 'headset', 'discord', 'teamspeak', 'support'],
                'paths' => '<path d="M3 11h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5Zm0 0a9 9 0 1 1 18 0m0 0v5a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3Z"/><path d="M21 16v2a4 4 0 0 1-4 4h-5"/>',
            ],
            'speaker' => [
                'label' => 'Lautsprecher',
                'categories' => ['gaming'],
                'keywords' => ['sound', 'hifi', 'audio', 'lautsprecher', 'musik', 'heimkino'],
                'paths' => '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M12 6h.01"/><circle cx="12" cy="14" r="4"/><path d="M12 14h.01"/>',
            ],
            'drama' => [
                'label' => 'Theatermasken',
                'categories' => ['gaming', 'life'],
                'keywords' => ['kultur', 'theater', 'comedy', 'unterhaltung', 'schauspiel', 'kunst'],
                'paths' => '<path d="M10 11h.01"/><path d="M14 6h.01"/><path d="M18 6h.01"/><path d="M6.5 13.1h.01"/><path d="M22 5c0 9-4 12-6 12s-6-3-6-12c0-2 2-3 6-3s6 1 6 3"/><path d="M17.4 9.9c-.8.8-2 .8-2.8 0"/><path d="M10.1 7.1C9 7.2 7.7 7.7 6 8.6c-3.5 2-4.7 3.9-3.7 5.6 4.5 7.8 9.5 8.4 11.2 7.4.9-.5 1.9-2.1 1.9-4.7"/><path d="M9.1 16.5c.3-1.1 1.4-1.7 2.4-1.4"/>',
            ],

            // --- Neue Motive: Sport, Natur und Reisen (10) ---
            'dribbble' => [
                'label' => 'Ballsport',
                'categories' => ['sport'],
                'keywords' => ['sport', 'basketball', 'ball', 'verein', 'handball', 'volleyball'],
                'paths' => '<circle cx="12" cy="12" r="10"/><path d="M19.13 5.09C15.22 9.14 10 10.44 2.25 10.94"/><path d="M21.75 12.84c-6.62-1.41-12.14 1-16.38 6.32"/><path d="M8.56 2.75c4.37 6 6 9.42 8 17.72"/>',
            ],
            'goal' => [
                'label' => 'Fußballtor',
                'categories' => ['sport'],
                'keywords' => ['fußball', 'fussball', 'football', 'tor', 'sportverein', 'bundesliga', 'sport'],
                'paths' => '<path d="M12 13V2l8 4-8 4"/><path d="M20.561 10.222a9 9 0 1 1-12.55-5.29"/><path d="M8.002 9.997a5 5 0 1 0 8.9 2.02"/>',
            ],
            'footprints' => [
                'label' => 'Wandern',
                'categories' => ['sport'],
                'keywords' => ['wandern', 'laufen', 'outdoor', 'hiking', 'joggen', 'spazieren'],
                'paths' => '<path d="M4 16v-2.38C4 11.5 2.97 10.5 3 8c.03-2.72 1.49-6 4.5-6C9.37 2 10 3.8 10 5.5c0 3.11-2 5.66-2 8.68V16a2 2 0 1 1-4 0Z"/><path d="M20 20v-2.38c0-2.12 1.03-3.12 1-5.62-.03-2.72-1.49-6-4.5-6C14.63 6 14 7.8 14 9.5c0 3.11 2 5.66 2 8.68V20a2 2 0 1 0 4 0Z"/><path d="M16 17h4"/><path d="M4 13h4"/>',
            ],
            'map-pin' => [
                'label' => 'Kartenmarkierung',
                'categories' => ['sport', 'forum'],
                'keywords' => ['ort', 'reisen', 'region', 'treffpunkt', 'standort', 'lokal'],
                'paths' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
            ],
            'map' => [
                'label' => 'Karte',
                'categories' => ['sport'],
                'keywords' => ['reise', 'route', 'orientierung', 'landkarte', 'urlaub', 'touren'],
                'paths' => '<path d="M14.106 5.553a2 2 0 0 0 1.788 0l3.659-1.83A1 1 0 0 1 21 4.619v12.764a1 1 0 0 1-.553.894l-4.553 2.277a2 2 0 0 1-1.788 0l-4.212-2.106a2 2 0 0 0-1.788 0l-3.659 1.83A1 1 0 0 1 3 19.381V6.618a1 1 0 0 1 .553-.894l4.553-2.277a2 2 0 0 1 1.788 0z"/><path d="M15 5.764v15"/><path d="M9 3.236v15"/>',
            ],
            'tent' => [
                'label' => 'Zelt',
                'categories' => ['sport'],
                'keywords' => ['camping', 'outdoor', 'urlaub', 'festival', 'natur', 'biwak'],
                'paths' => '<path d="M3.5 21 14 3"/><path d="M20.5 21 10 3"/><path d="M15.5 21 12 15l-3.5 6"/><path d="M2 21h20"/>',
            ],
            'trees' => [
                'label' => 'Bäume',
                'categories' => ['sport'],
                'keywords' => ['natur', 'wald', 'umwelt', 'garten', 'forst', 'outdoor'],
                'paths' => '<path d="M10 10v.2A3 3 0 0 1 8.9 16H5a3 3 0 0 1-1-5.8V10a3 3 0 0 1 6 0Z"/><path d="M7 16v6"/><path d="M13 19v3"/><path d="M12 19h8.3a1 1 0 0 0 .7-1.7L18 14h.3a1 1 0 0 0 .7-1.7L16 9h.2a1 1 0 0 0 .8-1.7L13 3l-1.4 1.5"/>',
            ],
            'sun' => [
                'label' => 'Sonne',
                'categories' => ['sport'],
                'keywords' => ['wetter', 'sommer', 'klima', 'urlaub', 'solar', 'licht'],
                'paths' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
            ],
            'train-front' => [
                'label' => 'Bahn',
                'categories' => ['sport', 'life'],
                'keywords' => ['zug', 'öffis', 'bahn', 'verkehr', 'pendeln', 'eisenbahn'],
                'paths' => '<path d="M8 3.1V7a4 4 0 0 0 8 0V3.1"/><path d="m9 15-1-1"/><path d="m15 15 1-1"/><path d="M9 19c-2.8 0-5-2.2-5-5v-4a8 8 0 0 1 16 0v4c0 2.8-2.2 5-5 5Z"/><path d="m8 19-2 3"/><path d="m16 19 2 3"/>',
            ],
            'truck' => [
                'label' => 'LKW',
                'categories' => ['sport', 'life'],
                'keywords' => ['transport', 'logistik', 'nutzfahrzeuge', 'versand', 'umzug', 'lieferung'],
                'paths' => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
            ],

            // --- Neue Motive: Alltag, Wissen und Gesellschaft (13) ---
            'chef-hat' => [
                'label' => 'Kochmütze',
                'categories' => ['life'],
                'keywords' => ['kochen', 'rezepte', 'küche', 'essen', 'backen', 'gastronomie'],
                'paths' => '<path d="M17 21a1 1 0 0 0 1-1v-5.35c0-.457.316-.844.727-1.041a4 4 0 0 0-2.134-7.589 5 5 0 0 0-9.186 0 4 4 0 0 0-2.134 7.588c.411.198.727.585.727 1.041V20a1 1 0 0 0 1 1Z"/><path d="M6 17h12"/>',
            ],
            'wine' => [
                'label' => 'Weinglas',
                'categories' => ['life'],
                'keywords' => ['getränke', 'wein', 'genuss', 'bar', 'feiern', 'drinks'],
                'paths' => '<path d="M8 22h8"/><path d="M7 10h10"/><path d="M12 15v7"/><path d="M12 15a5 5 0 0 0 5-5c0-2-.5-4-2-8H9c-1.5 4-2 6-2 8a5 5 0 0 0 5 5Z"/>',
            ],
            'shopping-cart' => [
                'label' => 'Einkaufswagen',
                'categories' => ['life'],
                'keywords' => ['marktplatz', 'markt', 'kaufen', 'verkaufen', 'handel', 'biete', 'suche', 'shop'],
                'paths' => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
            ],
            'stethoscope' => [
                'label' => 'Stethoskop',
                'categories' => ['life'],
                'keywords' => ['medizin', 'gesundheit', 'arzt', 'pflege', 'krankheit', 'heilkunde'],
                'paths' => '<path d="M11 2v2"/><path d="M5 2v2"/><path d="M5 3H4a2 2 0 0 0-2 2v4a6 6 0 0 0 12 0V5a2 2 0 0 0-2-2h-1"/><path d="M8 15a6 6 0 0 0 12 0v-3"/><circle cx="20" cy="10" r="2"/>',
            ],
            'baby' => [
                'label' => 'Baby',
                'categories' => ['life'],
                'keywords' => ['familie', 'kinder', 'eltern', 'nachwuchs', 'schwangerschaft'],
                'paths' => '<path d="M9 12h.01"/><path d="M15 12h.01"/><path d="M10 16c.5.3 1.2.5 2 .5s1.5-.2 2-.5"/><path d="M19 6.3a9 9 0 0 1 1.8 3.9 2 2 0 0 1 0 3.6 9 9 0 0 1-17.6 0 2 2 0 0 1 0-3.6A9 9 0 0 1 12 3c2 0 3.5 1.1 3.5 2.5s-.9 2.5-2 2.5c-.8 0-1.5-.4-1.5-1"/>',
            ],
            'shirt' => [
                'label' => 'T-Shirt',
                'categories' => ['life'],
                'keywords' => ['mode', 'kleidung', 'merchandise', 'fashion', 'style', 'merch'],
                'paths' => '<path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>',
            ],
            'building-2' => [
                'label' => 'Gebäude',
                'categories' => ['life'],
                'keywords' => ['unternehmen', 'arbeit', 'business', 'firma', 'büro', 'stadt'],
                'paths' => '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/>',
            ],
            'landmark' => [
                'label' => 'Regierungsgebäude',
                'categories' => ['life'],
                'keywords' => ['politik', 'gesellschaft', 'institution', 'bank', 'geschichte', 'museum'],
                'paths' => '<line x1="3" x2="22" y1="22" y2="22"/><line x1="6" x2="6" y1="18" y2="11"/><line x1="10" x2="10" y1="18" y2="11"/><line x1="14" x2="14" y1="18" y2="11"/><line x1="18" x2="18" y1="18" y2="11"/><polygon points="12 2 20 7 4 7"/>',
            ],
            'coins' => [
                'label' => 'Münzen',
                'categories' => ['life'],
                'keywords' => ['finanzen', 'geld', 'wirtschaft', 'aktien', 'krypto', 'sparen'],
                'paths' => '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/>',
            ],
            'telescope' => [
                'label' => 'Teleskop',
                'categories' => ['life', 'tech'],
                'keywords' => ['astronomie', 'weltraum', 'sterne', 'wissenschaft', 'raumfahrt', 'space'],
                'paths' => '<path d="m10.065 12.493-6.18 1.318a.934.934 0 0 1-1.108-.702l-.537-2.15a1.07 1.07 0 0 1 .691-1.265l13.504-4.44"/><path d="m13.56 11.747 4.332-.924"/><path d="m16 21-3.105-6.21"/><path d="M16.485 5.94a2 2 0 0 1 1.455-2.425l1.09-.272a1 1 0 0 1 1.212.727l1.515 6.06a1 1 0 0 1-.727 1.213l-1.09.272a2 2 0 0 1-2.425-1.455z"/><path d="m6.158 8.633 1.114 4.456"/><path d="m8 21 3.105-6.21"/><circle cx="12" cy="13" r="2"/>',
            ],
            'cake' => [
                'label' => 'Kuchen',
                'categories' => ['life'],
                'keywords' => ['feiern', 'geburtstag', 'backen', 'jubiläum', 'party', 'süßes'],
                'paths' => '<path d="M20 21v-8a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8"/><path d="M4 16s.5-1 2-1 2.5 2 4 2 2.5-2 4-2 2.5 2 4 2 2-1 2-1"/><path d="M2 21h20"/><path d="M7 8v3"/><path d="M12 8v3"/><path d="M17 8v3"/><path d="M7 4h.01"/><path d="M12 4h.01"/><path d="M17 4h.01"/>',
            ],
            'hammer' => [
                'label' => 'Hammer',
                'categories' => ['life', 'tech'],
                'keywords' => ['handwerk', 'heimwerken', 'diy', 'bauen', 'werkstatt', 'renovieren'],
                'paths' => '<path d="m15 12-8.373 8.373a1 1 0 1 1-3-3L12 9"/><path d="m18 15 4-4"/><path d="m21.5 11.5-1.914-1.914A2 2 0 0 1 19 8.172V7l-2.26-2.26a6 6 0 0 0-4.202-1.756L9 2.96l.92.82A6.18 6.18 0 0 1 12 8.4V10l2 2h1.172a2 2 0 0 1 1.414.586L18.5 14.5"/>',
            ],
            'gift' => [
                'label' => 'Geschenk',
                'categories' => ['life', 'forum'],
                'keywords' => ['geschenke', 'aktionen', 'gewinnspiel', 'verlosung', 'weihnachten', 'bonus'],
                'paths' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>',
            ],
        ];
    }

    /**
     * Build a normalized, umlaut-aware search string for an icon entry.
     *
     * @param  array{label: string, categories?: list<string>, keywords?: list<string>}  $meta
     */
    public static function searchHaystack(string $key, array $meta): string
    {
        $parts = [$key, $meta['label'] ?? ''];
        foreach ($meta['keywords'] ?? [] as $kw) {
            $parts[] = $kw;
        }
        $raw = mb_strtolower(implode(' ', $parts));
        $folded = str_replace(['ä', 'ö', 'ü', 'ß'], ['ae', 'oe', 'ue', 'ss'], $raw);

        return trim($raw.' '.$folded);
    }

    public static function keys(): array
    {
        return array_keys(static::catalog());
    }

    public static function inferFromTitle(string $title, bool $isExternal = false, bool $isClosed = false): string
    {
        if ($isExternal) {
            return 'external-link';
        }

        $lower = mb_strtolower($title);
        if (str_contains($lower, 'news') || str_contains($lower, 'ankündig')) {
            return 'megaphone';
        }
        if (str_contains($lower, 'hilfe') || str_contains($lower, 'support') || str_contains($lower, 'frage')) {
            return 'life-buoy';
        }
        if (str_contains($lower, 'vorstell') || str_contains($lower, 'neu hier')) {
            return 'user-plus';
        }
        if (str_contains($lower, 'technik') || str_contains($lower, 'hardware') || str_contains($lower, 'pc')) {
            return 'monitor';
        }
        if (str_contains($lower, 'gaming') || str_contains($lower, 'spiel') || str_contains($lower, 'game')) {
            return 'gamepad-2';
        }
        if (str_contains($lower, 'style') || str_contains($lower, 'grafik') || str_contains($lower, 'design')) {
            return 'palette';
        }
        if (str_contains($lower, 'php') || str_contains($lower, 'laravel') || str_contains($lower, 'code') || str_contains($lower, 'hack') || str_contains($lower, 'entwickl')) {
            return 'code-2';
        }
        if (str_contains($lower, 'archiv')) {
            return 'archive';
        }
        if (str_contains($lower, 'off-topic') || str_contains($lower, 'plauder') || str_contains($lower, 'lounge')) {
            return 'coffee';
        }
        if ($isClosed) {
            return 'lock';
        }

        return 'messages-square';
    }

    public static function svg(?string $key, string $class = 'w-5 h-5', float $strokeWidth = 1.8): HtmlString
    {
        $catalog = static::catalog();
        $resolved = ($key !== null && isset($catalog[$key])) ? $key : 'messages-square';
        $paths = $catalog[$resolved]['paths'];
        $cls = e($class);

        return new HtmlString(
            "<svg class=\"{$cls}\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"{$strokeWidth}\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\">{$paths}</svg>"
        );
    }

    /**
     * Render a known icon or return null when empty/unknown (never forces a fallback symbol).
     */
    public static function svgOrNull(?string $key, string $class = 'w-4 h-4', float $strokeWidth = 1.8): ?HtmlString
    {
        if ($key === null || trim($key) === '') {
            return null;
        }
        $catalog = static::catalog();
        if (! isset($catalog[$key])) {
            return null;
        }
        $paths = $catalog[$key]['paths'];
        $cls = e($class);

        return new HtmlString(
            "<svg class=\"{$cls}\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"{$strokeWidth}\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\">{$paths}</svg>"
        );
    }

    /**
     * Human-readable German display label for a known icon key (or "Kein Icon").
     */
    public static function label(?string $key): string
    {
        if ($key === null || trim($key) === '') {
            return 'Kein Icon';
        }
        $catalog = static::catalog();

        return $catalog[$key]['label'] ?? 'Kein Icon';
    }

    /**
     * Complete Tailwind v4 400 color palette for ACP board icon picker.
     *
     * @return array<string, string>
     */
    public static function colorPresets(): array
    {
        return [
            '#ff6467' => 'Red 400',
            '#ff8904' => 'Orange 400',
            '#ffb900' => 'Amber 400',
            '#fdc700' => 'Yellow 400',
            '#9ae600' => 'Lime 400',
            '#05df72' => 'Green 400',
            '#00d492' => 'Emerald 400',
            '#00d5be' => 'Teal 400',
            '#00d3f3' => 'Cyan 400',
            '#00bcff' => 'Sky 400',
            '#51a2ff' => 'Blue 400',
            '#7c86ff' => 'Indigo 400',
            '#a684ff' => 'Violet 400',
            '#c27aff' => 'Purple 400',
            '#ed6aff' => 'Fuchsia 400',
            '#fb64b6' => 'Pink 400',
            '#ff637e' => 'Rose 400',
            '#90a1b9' => 'Slate 400',
        ];
    }

    /**
     * Strictly sanitize an uploaded SVG string for safe inline rendering.
     */
    public static function sanitizeSvg(string $rawSvg): ?string
    {
        $svg = trim($rawSvg);
        if ($svg === '' || ! str_contains(strtolower($svg), '<svg')) {
            return null;
        }

        // Strip XML prolog / DOCTYPE / comments
        $svg = preg_replace('/<\?xml[^>]*\?>/i', '', $svg) ?? $svg;
        $svg = preg_replace('/<!DOCTYPE[^>]*>/i', '', $svg) ?? $svg;
        $svg = preg_replace('/<!--.*?-->/s', '', $svg) ?? $svg;

        // Remove dangerous elements completely
        $svg = preg_replace('/<\s*(script|foreignObject|iframe|object|embed|style|link|meta)[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $svg) ?? $svg;
        $svg = preg_replace('/<\s*(script|foreignObject|iframe|object|embed|style|link|meta)[^>]*\/?\s*>/is', '', $svg) ?? $svg;

        // Extract only the <svg ...>...</svg> element
        if (! preg_match('/<svg\b[^>]*>.*?<\/svg>/is', $svg, $match)) {
            return null;
        }
        $svg = $match[0];

        // Remove event handlers (onclick, onload, etc.) and javascript:/data: hrefs
        $svg = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg) ?? $svg;
        $svg = preg_replace('/\s+(?:xlink:)?href\s*=\s*("\s*(?:javascript|data):[^"]*"|\'\s*(?:javascript|data):[^\']*\')/i', '', $svg) ?? $svg;

        return trim($svg);
    }

    /**
     * Render a sanitized custom SVG file inline with the requested CSS classes.
     */
    public static function renderCustomSvgFile(string $relativePath, string $class = 'w-5 h-5'): ?HtmlString
    {
        $fullPath = public_path($relativePath);
        if (! is_file($fullPath)) {
            return null;
        }

        $raw = @file_get_contents($fullPath);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $sanitized = static::sanitizeSvg($raw);
        if ($sanitized === null) {
            return null;
        }

        // Normalize root <svg> width/height/class so it scales cleanly inside board icon tiles
        $cls = e($class);
        $rendered = preg_replace_callback('/<svg\b([^>]*)>/i', static function (array $m) use ($cls): string {
            $attrs = $m[1];
            $attrs = preg_replace('/\s+(width|height|class|aria-hidden)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $attrs) ?? $attrs;

            return '<svg class="'.$cls.'" aria-hidden="true"'.$attrs.'>';
        }, $sanitized, 1);

        return new HtmlString($rendered ?? $sanitized);
    }
}
