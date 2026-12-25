<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class CustomPage extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_UNPUBLISHED = 'unpublished';

    public const FORMAT_HTML = 'html';

    public const FORMAT_BBCODE = 'bbcode';

    public const LAYOUT_STANDARD = 'standard';

    public const LAYOUT_READING = 'reading';

    public const LAYOUT_FULL = 'full';

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_GUESTS = 'guests';

    public const VISIBILITY_MEMBERS = 'members';

    public const VISIBILITY_TEAM = 'team';

    public const VISIBILITY_GROUPS = 'groups';

    public const MAX_REVISIONS = 30;

    /**
     * Slugs reserved by AstraBB system routes that cannot be hijacked by arbitrary CMS pages.
     * Note: 'faq' and 'rules' are special built-in CMS slugs served at /faq and /rules.
     *
     * @var list<string>
     */
    public const RESERVED_SLUGS = [
        'acp', 'admin', 'api', 'attachments', 'avatars', 'board', 'bookmarks',
        'calendar', 'categories', 'forum', 'install', 'login', 'logout',
        'media', 'members', 'mod', 'notifications', 'online', 'page', 'pages',
        'password', 'pm', 'poll', 'portal', 'post', 'register', 'search',
        'shoutbox', 'sitemap', 'stats', 'style', 'team', 'thread', 'ucp',
        'update-recovery', 'warnings',
    ];

    protected $fillable = [
        'slug',
        'title',
        'subtitle',
        'nav_title',
        'icon',
        'cover_image_id',
        'content',
        'content_format',
        'show_in_nav',
        'show_in_footer',
        'is_published',
        'status',
        'published_at',
        'draft_title',
        'draft_subtitle',
        'draft_content',
        'draft_content_format',
        'draft_updated_at',
        'draft_updated_by',
        'layout',
        'show_title',
        'show_subtitle',
        'show_breadcrumbs',
        'show_cover_image',
        'show_toc',
        'show_updated_at',
        'visibility',
        'allowed_group_ids',
        'seo_title',
        'meta_description',
        'og_image_id',
        'canonical_url',
        'is_indexable',
        'content_version',
        'is_system',
        'sort_order',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'show_in_nav' => 'boolean',
            'show_in_footer' => 'boolean',
            'is_published' => 'boolean',
            'is_system' => 'boolean',
            'show_title' => 'boolean',
            'show_subtitle' => 'boolean',
            'show_breadcrumbs' => 'boolean',
            'show_cover_image' => 'boolean',
            'show_toc' => 'boolean',
            'show_updated_at' => 'boolean',
            'is_indexable' => 'boolean',
            'allowed_group_ids' => 'array',
            'published_at' => 'datetime',
            'draft_updated_at' => 'datetime',
            'sort_order' => 'integer',
            'content_version' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(CmsMedia::class, 'cover_image_id');
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(CmsMedia::class, 'og_image_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function draftEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'draft_updated_by');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(CmsPageRevision::class, 'custom_page_id')->orderByDesc('revision_number');
    }

    public function redirects(): HasMany
    {
        return $this->hasMany(CmsPageRedirect::class, 'custom_page_id');
    }

    public function publicUrl(): string
    {
        return match ($this->slug) {
            'rules' => route('rules'),
            'faq' => route('faq'),
            default => route('pages.show', $this->slug),
        };
    }

    public function effectiveNavTitle(): string
    {
        $nav = trim((string) ($this->nav_title ?? ''));

        return $nav !== '' ? $nav : (string) $this->title;
    }

    public function isPublishedStatus(): bool
    {
        if ($this->trashed()) {
            return false;
        }

        return ($this->status ?? ($this->is_published ? self::STATUS_PUBLISHED : self::STATUS_DRAFT)) === self::STATUS_PUBLISHED;
    }

    public function hasPendingDraft(): bool
    {
        return $this->draft_content !== null && $this->isPublishedStatus();
    }

    public function statusLabel(): string
    {
        if ($this->trashed()) {
            return 'Papierkorb';
        }

        return match ($this->status ?? self::STATUS_DRAFT) {
            self::STATUS_PUBLISHED => 'Veröffentlicht',
            self::STATUS_UNPUBLISHED => 'Nicht veröffentlicht',
            default => 'Entwurf',
        };
    }

    public function visibilityLabel(): string
    {
        return match ($this->visibility ?? self::VISIBILITY_PUBLIC) {
            self::VISIBILITY_GUESTS => 'Nur Gäste',
            self::VISIBILITY_MEMBERS => 'Nur Mitglieder',
            self::VISIBILITY_TEAM => 'Nur Forenteam',
            self::VISIBILITY_GROUPS => 'Ausgewählte Gruppen',
            default => 'Öffentlich',
        };
    }

    /**
     * Server-side visibility check enforced on every direct page request, search & sitemap.
     */
    public function isVisibleFor(?User $user, bool $allowUnpublishedForEditors = false): bool
    {
        if ($this->trashed()) {
            return false;
        }

        $canManageUnpublished = $user !== null && (
            $user->is_admin
            || $user->canPermission('admin.pages.view')
            || $user->canPermission('admin.pages.edit')
            || $user->canPermission('admin.pages.publish')
        );

        if (! $this->isPublishedStatus()) {
            return $allowUnpublishedForEditors && $canManageUnpublished;
        }

        if ($user !== null && $user->is_admin) {
            return true;
        }

        return match ($this->visibility ?? self::VISIBILITY_PUBLIC) {
            self::VISIBILITY_GUESTS => $user === null || $canManageUnpublished,
            self::VISIBILITY_MEMBERS => $user !== null,
            self::VISIBILITY_TEAM => $user !== null && ($user->canAccessAcp() || (bool) $user->group?->is_team),
            self::VISIBILITY_GROUPS => $this->matchesAllowedGroups($user),
            default => true,
        };
    }

    protected function matchesAllowedGroups(?User $user): bool
    {
        $allowed = array_map('intval', (array) ($this->allowed_group_ids ?? []));
        if ($allowed === [] || $user === null) {
            return false;
        }

        $userGroupIds = array_map('intval', $user->allGroupIds());

        return array_intersect($allowed, $userGroupIds) !== [];
    }

    /**
     * Record a new revision and enforce retention limit.
     */
    public function recordRevision(?User $actor = null, ?string $summary = null): CmsPageRevision
    {
        $nextNum = ((int) CmsPageRevision::query()->where('custom_page_id', $this->id)->max('revision_number')) + 1;

        $rev = CmsPageRevision::create([
            'custom_page_id' => $this->id,
            'revision_number' => $nextNum,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'content' => $this->content,
            'content_format' => $this->content_format ?: self::FORMAT_HTML,
            'status' => $this->status ?: self::STATUS_DRAFT,
            'change_summary' => $summary,
            'user_id' => $actor?->id,
            'created_at' => now(),
        ]);

        // Enforce retention limit (keep latest MAX_REVISIONS)
        $keepIds = CmsPageRevision::query()
            ->where('custom_page_id', $this->id)
            ->orderByDesc('revision_number')
            ->limit(self::MAX_REVISIONS)
            ->pluck('id')
            ->all();

        if ($keepIds !== []) {
            CmsPageRevision::query()
                ->where('custom_page_id', $this->id)
                ->whereNotIn('id', $keepIds)
                ->delete();
        }

        return $rev;
    }

    public static function flushCache(): void
    {
        Cache::forget('obb.custom_pages.published');
        Cache::forget('obb.custom_pages.published.v2');
        Cache::forget('obb.custom_pages.published.v3');
        if (class_exists(\App\Support\NavigationManager::class)) {
            \App\Support\NavigationManager::flushCache();
        }
    }

    /**
     * @return Collection<int, self>
     */
    public static function publishedCached(): Collection
    {
        if (! Schema::hasTable('custom_pages')) {
            return collect();
        }

        static::ensureDefaultPages();

        $rows = Cache::remember('obb.custom_pages.published.v3', 300, function (): array {
            $query = static::query()->orderBy('sort_order')->orderBy('title');
            if (Schema::hasColumn('custom_pages', 'status')) {
                $query->where('status', self::STATUS_PUBLISHED);
            } else {
                $query->where('is_published', true);
            }

            return $query->get()
                ->map(fn (self $p): array => $p->getAttributes())
                ->all();
        });

        return static::hydrate(is_array($rows) ? $rows : []);
    }

    public static function ensureDefaultPages(): void
    {
        if (! Schema::hasTable('custom_pages')) {
            return;
        }

        // Only seed starter pages once on initial setup; if the admin deletes any page later, keep it deleted!
        if (Setting::getValue('custom_pages_seeded', '0') === '1' || static::withTrashed()->exists()) {
            if (Setting::getValue('custom_pages_seeded', '0') !== '1') {
                Setting::setValue('custom_pages_seeded', '1', 'internal', 'Seiten-CMS initialisiert', 'boolean');
            }

            return;
        }

        $rulesDefault = trim((string) Setting::getValue('rules_text', ''));
        if ($rulesDefault === '') {
            $rulesDefault = trim((string) Setting::getValue('board_rules', ''));
        }
        if ($rulesDefault === '') {
            $rulesDefault = "[b]1. Respektvoller Umgang[/b]\nBleibt fair, höflich und sachlich. Beleidigungen, persönliche Angriffe oder Diskriminierung werden nicht geduldet.\n\n[b]2. Aussagekräftige Titel & passende Foren[/b]\nWählt für neue Themen einen klaren Betreff und nutzt – sofern im Forum aktiv – ein passendes Präfix.\n\n[b]3. Urheberrecht & Quellen[/b]\nLadet nur Inhalte, Bilder und Grafiken hoch, an denen ihr die entsprechenden Rechte besitzt.\n\n[b]4. Spam & Werbung[/b]\nUngefragte Werbung, Doppelposts ohne Mehrwert und Ref-Links sind untersagt.";
        }

        $faqDefault = trim((string) Setting::getValue('faq_text', ''));
        if ($faqDefault === '') {
            $faqDefault = trim((string) Setting::getValue('board_faq', ''));
        }
        if ($faqDefault === '') {
            $faqDefault = "[b]Wie kann ich andere Mitglieder erwähnen?[/b]\nSchreibe einfach [code]@Benutzername[/code] in deinen Beitrag – das Mitglied erhält automatisch eine Benachrichtigung über die Glocke.\n\n[b]Wie finde ich schnell Themen oder Mitglieder?[/b]\nDrücke überall im Forum [b]Strg + K[/b] (bzw. [b]Cmd + K[/b] auf macOS), um die Command Palette zu öffnen.\n\n[b]Kann ich Videos, Musik oder andere Themen einbetten?[/b]\nJa! Füge einfach einen YouTube-, TikTok-, Vimeo-, Spotify-, Twitch- oder Forenthemen-Link in eine eigene Zeile ein – das Forum erzeugt automatisch eine Vorschau-Karte.";
        }

        $hasExtended = Schema::hasColumn('custom_pages', 'status');
        $baseExtra = $hasExtended ? [
            'content_format' => self::FORMAT_BBCODE,
            'status' => self::STATUS_PUBLISHED,
            'published_at' => now(),
            'layout' => self::LAYOUT_STANDARD,
            'visibility' => self::VISIBILITY_PUBLIC,
        ] : [];

        $defaults = [
            array_merge($baseExtra, [
                'slug' => 'rules',
                'title' => 'Forenregeln',
                'content' => $rulesDefault,
                'show_in_nav' => true,
                'show_in_footer' => true,
                'is_published' => true,
                'is_system' => false,
                'sort_order' => 10,
            ]),
            array_merge($baseExtra, [
                'slug' => 'faq',
                'title' => 'F.A.Q.',
                'content' => $faqDefault,
                'show_in_nav' => true,
                'show_in_footer' => true,
                'is_published' => true,
                'is_system' => false,
                'sort_order' => 20,
            ]),
            array_merge($baseExtra, [
                'slug' => 'impressum',
                'title' => 'Impressum',
                'content' => "[b]Angaben gemäß § 5 TMG[/b]\nDieses Impressum kannst du jederzeit im ACP unter [b]Seiten[/b] bearbeiten oder löschen.\n\n[b]Kontakt[/b]\nBei Fragen wende dich bitte über die PN-Box an das Forenteam.",
                'show_in_nav' => false,
                'show_in_footer' => true,
                'is_published' => true,
                'is_system' => false,
                'sort_order' => 90,
            ]),
            array_merge($baseExtra, [
                'slug' => 'datenschutz',
                'title' => 'Datenschutz',
                'content' => "[b]Datenschutzhinweise[/b]\nDiese Seite lässt sich im ACP unter [b]Seiten[/b] individuell anpassen oder löschen.\n\nEs werden ausschließlich die für den Betrieb des Forums notwendigen Daten (Benutzerkonto, Beiträge, Session-Cookie) gespeichert.",
                'show_in_nav' => false,
                'show_in_footer' => true,
                'is_published' => true,
                'is_system' => false,
                'sort_order' => 100,
            ]),
        ];

        foreach ($defaults as $page) {
            static::query()->create($page);
        }

        Setting::setValue('custom_pages_seeded', '1', 'internal', 'Seiten-CMS initialisiert', 'boolean');
        static::flushCache();
    }

    /**
     * 8 standard starter templates (Section 10) for creating new CMS pages.
     *
     * @return array<string, array{key: string, name: string, description: string, layout: string, show_toc: bool, title: string, subtitle: string, html: string}>
     */
    public static function starterTemplates(): array
    {
        return [
            'blank' => [
                'key' => 'blank',
                'name' => 'Leere Seite',
                'description' => 'Freie Ausgangsfläche ohne Vorgaben.',
                'layout' => self::LAYOUT_STANDARD,
                'show_toc' => false,
                'title' => '',
                'subtitle' => '',
                'html' => '<p></p>',
            ],
            'rules' => [
                'key' => 'rules',
                'name' => 'Forenregeln',
                'description' => 'Strukturierte Gemeinschaftsregeln für ein faires Miteinander.',
                'layout' => self::LAYOUT_READING,
                'show_toc' => true,
                'title' => 'Forenregeln',
                'subtitle' => 'Gemeinsame Richtlinien für einen respektvollen Austausch.',
                'html' => '<h2>1. Umgangston &amp; Respekt</h2><p>Behandle alle Mitglieder höflich, sachlich und auf Augenhöhe. Beleidigungen, persönliche Angriffe oder Diskriminierung werden nicht toleriert.</p><h2>2. Themen &amp; Beiträge</h2><ul><li>Wähle einen aussagekräftigen Titel und das passende Forum.</li><li>Prüfe vor dem Erstellen neuer Themen kurz über die Suche, ob das Thema bereits existiert.</li><li>Vermeide Spam, Mehrfachposts und unangekündigte Eigenwerbung.</li></ul><h2>3. Urheberrecht &amp; Medien</h2><p>Lade nur Bilder, Texte und Dateien hoch, für die du die erforderlichen Rechte besitzt, und gib bei Zitaten eine Quelle an.</p><h2>4. Moderation</h2><p>Den Hinweisen des Forenteams ist Folge zu leisten. Bei Fragen oder Unklarheiten melde dich gerne per Privater Nachricht beim Team.</p>',
            ],
            'faq' => [
                'key' => 'faq',
                'name' => 'Häufig gestellte Fragen (FAQ)',
                'description' => 'Fragen & Antworten für neue und aktive Mitglieder.',
                'layout' => self::LAYOUT_READING,
                'show_toc' => true,
                'title' => 'Häufig gestellte Fragen',
                'subtitle' => 'Antworten auf die wichtigsten Fragen rund um die Community.',
                'html' => '<h2>Konto &amp; Registrierung</h2><h3>Wie erstelle ich ein Benutzerkonto?</h3><p>Klicke oben rechts auf <strong>Registrieren</strong> und fülle das Formular aus. Nach der Anmeldung kannst du sofort Themen erstellen und auf Beiträge antworten.</p><h2>Beiträge &amp; Funktionen</h2><h3>Wie kann ich andere Mitglieder erwähnen?</h3><p>Schreibe einfach <code>@Benutzername</code> in deinen Beitrag – das Mitglied erhält automatisch eine Benachrichtigung.</p><h3>Wie finde ich schnell Themen oder Mitglieder?</h3><p>Nutze die Suche im Header oder die Tastenkombination <code>Strg + K</code> (macOS: <code>Cmd + K</code>).</p>',
            ],
            'about' => [
                'key' => 'about',
                'name' => 'Über uns',
                'description' => 'Vorstellung der Community, Ziele und Team.',
                'layout' => self::LAYOUT_STANDARD,
                'show_toc' => false,
                'title' => 'Über uns',
                'subtitle' => 'Wer wir sind und wofür diese Community steht.',
                'html' => '<h2>Unsere Idee</h2><p>Beschreibe hier kurz, wann und warum diese Community entstanden ist und welche Themen im Mittelpunkt stehen.</p><h2>Was dich erwartet</h2><ul><li>Hilfsbereite Mitglieder und strukturierte Diskussionen</li><li>Wissensaustausch ohne Algorithmus-Feed</li><li>Aktive Moderation und eine freundliche Atmosphäre</li></ul><blockquote><p>Gemeinsam entsteht hier ein Ort für echten Austausch.</p></blockquote>',
            ],
            'docs' => [
                'key' => 'docs',
                'name' => 'Dokumentation und Anleitungen',
                'description' => 'Lesemodus mit Inhaltsverzeichnis, Codeblöcken und Hinweisen.',
                'layout' => self::LAYOUT_READING,
                'show_toc' => true,
                'title' => 'Anleitung',
                'subtitle' => 'Schritt-für-Schritt-Dokumentation für Mitglieder.',
                'html' => '<h2>Übersicht</h2><p>Fasse kurz zusammen, was diese Anleitung erklärt und welche Voraussetzungen benötigt werden.</p><h2>Schritt 1: Vorbereitung</h2><ol><li>Ersten Vorbereitungsschritt beschreiben.</li><li>Zweiten Schritt ergänzen.</li></ol><h2>Schritt 2: Umsetzung</h2><p>Hier kannst du konkrete Befehle oder Beispiele als Codeblock einfügen:</p><pre><code>Beispiel-Konfiguration oder Befehl</code></pre><h2>Häufige Probleme</h2><p>Liste typische Fehlerbilder und passende Lösungen auf.</p>',
            ],
            'partners' => [
                'key' => 'partners',
                'name' => 'Partner und Empfehlungen',
                'description' => 'Übersicht befreundeter Projekte, Links und Partner.',
                'layout' => self::LAYOUT_FULL,
                'show_toc' => false,
                'title' => 'Partner & Empfehlungen',
                'subtitle' => 'Befreundete Projekte, Ressourcen und empfehlenswerte Websites.',
                'html' => '<h2>Unsere Partner</h2><table><thead><tr><th>Projekt</th><th>Beschreibung</th><th>Link</th></tr></thead><tbody><tr><td><strong>Partner-Beispiel</strong></td><td>Kurze Beschreibung des Partnerprojekts.</td><td><a href="https://example.com" rel="noopener noreferrer">example.com</a></td></tr></tbody></table><h2>Partner werden</h2><p>Interesse an einer Partnerschaft? Kontaktiere das Forenteam gerne über die Kontaktseite oder per Privater Nachricht.</p>',
            ],
            'contact' => [
                'key' => 'contact',
                'name' => 'Kontaktinformationen',
                'description' => 'Ansprechpartner, Kontaktwege und Reaktionszeiten.',
                'layout' => self::LAYOUT_STANDARD,
                'show_toc' => false,
                'title' => 'Kontakt',
                'subtitle' => 'So erreichst du das Team unserer Community.',
                'html' => '<h2>Kontaktmöglichkeiten</h2><p>Bei Fragen zur Community, zu deinem Konto oder bei technischen Problemen erreichst du uns über folgende Wege:</p><ul><li><strong>Im Forum:</strong> Über unser Support-Forum oder per Privater Nachricht an das Team.</li><li><strong>Per E-Mail:</strong> <code>kontakt@example.com</code> (bitte durch eigene Adresse ersetzen).</li></ul><h2>Hinweise</h2><p>Bitte gib bei technischen Anfragen möglichst deinen Benutzernamen und eine kurze Beschreibung des Problems an.</p>',
            ],
            'legal' => [
                'key' => 'legal',
                'name' => 'Rechtliche Informationen',
                'description' => 'Neutrale Ausgangsstruktur (kein Ersatz für Rechtsberatung).',
                'layout' => self::LAYOUT_READING,
                'show_toc' => true,
                'title' => 'Rechtliche Hinweise',
                'subtitle' => 'Neutrale Vorlage – bitte vollständig an deine rechtlichen Angaben anpassen.',
                'html' => '<blockquote><p><strong>Hinweis:</strong> Diese Vorlage ist lediglich eine neutrale Ausgangsstruktur und stellt keine Rechtsberatung oder automatisch rechtskonforme Erklärung dar. Bitte vervollständige und prüfe alle Angaben eigenverantwortlich.</p></blockquote><h2>Verantwortliche Stelle / Betreiber</h2><p>Name / Organisation<br>Anschrift<br>E-Mail / Kontaktmöglichkeit</p><h2>Hinweise zur Datenverarbeitung</h2><p>Ergänze hier deine konkreten Angaben zur Verarbeitung personenbezogener Daten, Speicherdauer, eingesetzten Diensten und Betroffenenrechten.</p>',
            ],
        ];
    }
}
