<?php

namespace App\Support;

use App\Models\Board;
use App\Models\CustomPage;
use App\Models\FaqCategory;
use App\Models\FaqItem;
use App\Models\FaqSlugRedirect;
use App\Models\NavigationItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Central manager for AstraBB's optional FAQ module:
 * - Idempotent one-time seeding of 7 default categories & 32 questions
 * - Safe, non-destructive migration of legacy static CMS FAQ pages
 * - Cached raw tree with dynamic per-user visibility & module filtering
 * - Safe search highlighting and support-link resolution
 */
class FaqManager
{
    public const CACHE_KEY = 'obb.faq.raw_tree.v1';

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function isEnabled(): bool
    {
        return Setting::featureEnabled('feature_faq');
    }

    public static function hasPendingLegacyImport(): bool
    {
        return Setting::getValue('faq_legacy_pending_import', '0') === '1';
    }

    /**
     * Real AstraBB modules that FAQ items can optionally depend on (Section 11).
     *
     * @return array<string, string>
     */
    public static function linkableModules(): array
    {
        return [
            'feature_pm' => 'Private Nachrichten (PN-Box)',
            'feature_polls' => 'Umfragen',
            'feature_thanks' => 'Bedankomat',
            'feature_awards' => 'Auszeichnungen',
            'feature_team_page' => 'Team-Seite',
            'feature_members_list' => 'Mitgliederliste',
            'feature_calendar' => 'Kalender',
            'feature_portal' => 'Portal',
            'feature_stats' => 'Statistik-Seite',
            'feature_warnings' => 'Verwarnungs-System',
            'feature_thread_ratings' => 'Themen-Bewertung',
            'shoutbox_enabled' => 'Shoutbox',
        ];
    }

    /**
     * Ensure FAQ settings & initial state exist exactly once (idempotent, respects legacy CMS FAQ).
     */
    public static function ensureInitialized(): void
    {
        if (! Schema::hasTable('faq_categories') || ! Schema::hasTable('faq_items') || ! Schema::hasTable('settings')) {
            return;
        }

        if (Setting::getValue('faq_initialized', '0') === '1') {
            return;
        }

        // Default FAQ settings (non-destructive if already set)
        $defaultSettings = [
            ['faq_title', 'Häufig gestellte Fragen', 'FAQ-Seitentitel', 'string'],
            ['faq_intro', 'Hier findest du Antworten auf häufig gestellte Fragen zur Nutzung unserer Community.', 'FAQ-Einleitungstext', 'text'],
            ['faq_show_search', '1', 'FAQ-Suchfeld anzeigen', 'boolean'],
            ['faq_show_categories', '1', 'FAQ-Kategorienavigation anzeigen', 'boolean'],
            ['faq_single_open', '0', 'Nur eine FAQ-Antwort gleichzeitig öffnen', 'boolean'],
            ['faq_support_type', 'none', 'FAQ-Supportlink-Typ', 'string'],
            ['faq_support_target_id', '', 'FAQ-Supportlink-Ziel-ID', 'string'],
            ['faq_support_url', '', 'FAQ-Supportlink-URL', 'string'],
            ['faq_support_label', 'Zum Support', 'FAQ-Supportlink-Beschriftung', 'string'],
        ];
        foreach ($defaultSettings as [$key, $val, $label, $type]) {
            if (Setting::query()->where('key', $key)->doesntExist()) {
                Setting::setValue($key, $val, 'internal', $label, $type);
            }
        }

        // Inspect existing CMS FAQ page (or legacy board_faq/faq_text setting) if present (Section 12)
        if (Schema::hasTable('custom_pages')) {
            $legacySettingFaq = trim((string) Setting::getValue('faq_text', ''));
            if ($legacySettingFaq === '') {
                $legacySettingFaq = trim((string) Setting::getValue('board_faq', ''));
            }
            if ($legacySettingFaq !== '' && CustomPage::withTrashed()->where('slug', 'faq')->doesntExist()) {
                CustomPage::ensureDefaultPages();
            }
        }

        $legacyPage = Schema::hasTable('custom_pages')
            ? CustomPage::withTrashed()->where('slug', 'faq')->first()
            : null;

        $isCustomizedLegacy = false;
        $wasDeletedOrUnpublished = false;

        if ($legacyPage !== null) {
            if ($legacyPage->trashed() || ! $legacyPage->isPublishedStatus()) {
                $wasDeletedOrUnpublished = true;
            } else {
                $isCustomizedLegacy = ! static::isUnmodifiedDefaultCmsFaq((string) $legacyPage->content);
            }
        }

        if ($wasDeletedOrUnpublished) {
            // Respect operator decision (keep module disabled), but still pre-populate editable default catalog
            static::seedDefaultCatalogIfEmpty();
            Setting::setValue('feature_faq', '0', 'features', 'Häufig gestellte Fragen und Antworten', 'boolean');
            Setting::setValue('faq_legacy_pending_import', '0', 'internal', 'Legacy-FAQ-Import ausstehend', 'boolean');
        } elseif ($isCustomizedLegacy) {
            // Preserve custom legacy CMS FAQ as fallback until operator explicitly imports/switches
            Setting::setValue('faq_legacy_pending_import', '1', 'internal', 'Legacy-FAQ-Import ausstehend', 'boolean');
            static::seedDefaultCatalogIfEmpty();
        } else {
            // Fresh install or unmodified default CMS FAQ -> activate structured FAQ & migrate nav links cleanly
            static::seedDefaultCatalogIfEmpty();
            Setting::setValue('faq_legacy_pending_import', '0', 'internal', 'Legacy-FAQ-Import ausstehend', 'boolean');
            static::migrateNavigationItemsToFaqModule($legacyPage);
        }

        Setting::setValue('faq_initialized', '1', 'internal', 'FAQ-Modul initialisiert', 'boolean');
        static::flushCache();
    }

    /**
     * Detect whether an existing CMS FAQ page still holds the unmodified default AstraBB starter text.
     */
    public static function isUnmodifiedDefaultCmsFaq(string $content): bool
    {
        $norm = trim(preg_replace('/\s+/', ' ', strip_tags($content)) ?? '');
        if ($norm === '') {
            return true;
        }

        $markers = [
            'Wie erstelle ich ein neues Thema?',
            'Welche BBCode-Tags werden unterstützt?',
            'Wähle auf der Forenübersicht ein passendes Forum aus und klicke oben rechts auf',
            'Wie formatiere ich Beiträge?',
            'Wie tausche ich die Icons gegen eigene Grafiken aus?',
            'Wie verwende ich BBCode?',
        ];
        foreach ($markers as $marker) {
            if (str_contains($norm, $marker)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Convert existing navigation_items pointing to the legacy 'faq' CMS page to the 'faq' module target
     * without changing order, label, or visibility and without creating duplicates.
     */
    public static function migrateNavigationItemsToFaqModule(?CustomPage $legacyPage = null): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        if ($legacyPage !== null) {
            $pageNavItems = NavigationItem::query()
                ->where('type', NavigationItem::TYPE_PAGE)
                ->where('target_id', $legacyPage->id)
                ->get();

            foreach ($pageNavItems as $nav) {
                $alreadyExists = NavigationItem::query()
                    ->where('location', $nav->location)
                    ->where('type', NavigationItem::TYPE_MODULE)
                    ->where('target_key', 'faq')
                    ->where('id', '!=', $nav->id)
                    ->exists();

                if ($alreadyExists) {
                    $nav->delete();
                } else {
                    $nav->update([
                        'type' => NavigationItem::TYPE_MODULE,
                        'target_key' => 'faq',
                        'target_id' => null,
                    ]);
                }
            }
            NavigationManager::flushCache();
        }
    }

    /**
     * Controlled import of a customized legacy CMS FAQ page into draft FAQ items (Section 12).
     * Never truncates content: unrecognized content is preserved in full as a draft item.
     *
     * @return array{imported: int, category_id: int}
     */
    public static function importLegacyCmsFaq(?User $actor = null): array
    {
        $legacyPage = CustomPage::withTrashed()->where('slug', 'faq')->first();
        $targetCategory = FaqCategory::query()->orderBy('sort_order')->first();

        if ($targetCategory === null) {
            $targetCategory = FaqCategory::create([
                'slug' => 'allgemeines',
                'title' => 'Allgemeines',
                'icon' => 'info',
                'sort_order' => 10,
                'is_active' => true,
                'visibility' => FaqCategory::VISIBILITY_PUBLIC,
            ]);
        }

        $imported = 0;
        if ($legacyPage !== null && trim((string) $legacyPage->content) !== '') {
            $raw = (string) $legacyPage->content;
            $format = (string) ($legacyPage->content_format ?: CustomPage::FORMAT_BBCODE);
            $html = $format === CustomPage::FORMAT_BBCODE
                ? CmsContentConverter::bbcodeToHtml($raw)
                : CmsHtmlSanitizer::sanitize($raw);

            // Try to split by H2/H3 headings into structured Q&A draft items
            $pairs = static::extractHeadingPairs($html);

            if ($pairs !== []) {
                $sort = ((int) FaqItem::query()->where('faq_category_id', $targetCategory->id)->max('sort_order')) + 10;
                foreach ($pairs as [$qTitle, $aHtml]) {
                    $slug = static::uniqueItemSlug($qTitle);
                    FaqItem::create([
                        'faq_category_id' => $targetCategory->id,
                        'slug' => $slug,
                        'question' => Str::limit($qTitle, 240, ''),
                        'answer_html' => CmsHtmlSanitizer::sanitize($aHtml),
                        'sort_order' => $sort,
                        'is_published' => false, // Draft so admin reviews before publishing
                        'visibility' => FaqItem::VISIBILITY_PUBLIC,
                        'created_by' => $actor?->id,
                        'updated_by' => $actor?->id,
                    ]);
                    $sort += 10;
                    $imported++;
                }
            } else {
                // Preserve full content without loss as a single reviewable draft
                $slug = static::uniqueItemSlug('bisherige-faq-inhalte');
                FaqItem::create([
                    'faq_category_id' => $targetCategory->id,
                    'slug' => $slug,
                    'question' => 'Importierte FAQ-Inhalte (bitte prüfen)',
                    'answer_html' => CmsHtmlSanitizer::sanitize($html),
                    'sort_order' => ((int) FaqItem::query()->where('faq_category_id', $targetCategory->id)->max('sort_order')) + 10,
                    'is_published' => false,
                    'visibility' => FaqItem::VISIBILITY_PUBLIC,
                    'created_by' => $actor?->id,
                    'updated_by' => $actor?->id,
                ]);
                $imported = 1;
            }
        }

        Setting::setValue('faq_legacy_pending_import', '0', 'internal', 'Legacy-FAQ-Import ausstehend', 'boolean');
        static::migrateNavigationItemsToFaqModule($legacyPage);
        static::flushCache();

        return ['imported' => $imported, 'category_id' => $targetCategory->id];
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    protected static function extractHeadingPairs(string $html): array
    {
        $parts = preg_split('/(<h[23][^>]*>.*?<\/h[23]>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if (! is_array($parts) || count($parts) < 2) {
            return [];
        }

        $pairs = [];
        $currentHeading = null;
        $buffer = '';

        foreach ($parts as $chunk) {
            if (preg_match('/^<h[23][^>]*>(.*?)<\/h[23]>$/is', $chunk, $m)) {
                if ($currentHeading !== null && trim(strip_tags($buffer)) !== '') {
                    $pairs[] = [$currentHeading, trim($buffer)];
                }
                $currentHeading = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $buffer = '';
            } else {
                $buffer .= $chunk;
            }
        }

        if ($currentHeading !== null && trim(strip_tags($buffer)) !== '') {
            $pairs[] = [$currentHeading, trim($buffer)];
        }

        return $pairs;
    }

    public static function uniqueItemSlug(string $seed, ?int $ignoreId = null): string
    {
        $base = Str::slug($seed);
        if ($base === '') {
            $base = 'frage';
        }
        $base = Str::limit($base, 120, '');
        $candidate = $base;
        $i = 2;

        while (FaqItem::query()
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }

    public static function uniqueCategorySlug(string $seed, ?int $ignoreId = null): string
    {
        $base = Str::slug($seed);
        if ($base === '') {
            $base = 'kategorie';
        }
        $base = Str::limit($base, 100, '');
        $candidate = $base;
        $i = 2;

        while (FaqCategory::query()
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }

    /**
     * Fetch visible categories with their visible items for a user (cached raw tree, zero N+1, dynamic filtering).
     *
     * @return Collection<int, array{category: FaqCategory, items: Collection<int, FaqItem>}>
     */
    public static function visibleTreeFor(?User $user, ?string $categorySlug = null, string $search = ''): Collection
    {
        static::ensureInitialized();

        if (! Schema::hasTable('faq_categories') || ! Schema::hasTable('faq_items')) {
            return collect();
        }

        $raw = Cache::remember(self::CACHE_KEY, 300, function (): array {
            return [
                'categories' => FaqCategory::query()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (FaqCategory $c): array => $c->getAttributes())
                    ->all(),
                'items' => FaqItem::query()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (FaqItem $i): array => $i->getAttributes())
                    ->all(),
            ];
        });

        /** @var Collection<int, FaqCategory> $categories */
        $categories = FaqCategory::hydrate($raw['categories'] ?? []);
        /** @var Collection<int, FaqItem> $allItems */
        $allItems = FaqItem::hydrate($raw['items'] ?? []);

        $itemsByCat = $allItems->groupBy('faq_category_id');
        $qLower = mb_strtolower(trim($search));

        $result = collect();
        foreach ($categories as $category) {
            if (! $category->isVisibleFor($user)) {
                continue;
            }
            if ($categorySlug !== null && $categorySlug !== '' && $category->slug !== $categorySlug) {
                continue;
            }

            $catItems = ($itemsByCat->get($category->id) ?? collect())
                ->filter(fn (FaqItem $item): bool => $item->isVisibleFor($user))
                ->filter(function (FaqItem $item) use ($qLower, $category): bool {
                    if ($qLower === '') {
                        return true;
                    }
                    $plainAnswer = html_entity_decode(strip_tags((string) $item->answer_html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $haystack = mb_strtolower($item->question.' '.$plainAnswer.' '.$category->title);

                    return str_contains($haystack, $qLower);
                })
                ->values();

            // Never display empty categories on frontend (Section 5 & 11)
            if ($catItems->isEmpty()) {
                continue;
            }

            $result->push([
                'category' => $category,
                'items' => $catItems,
            ]);
        }

        return $result;
    }

    /**
     * Resolve old_slug -> current_slug redirect map for client-side hash resolution.
     *
     * @return array<string, string>
     */
    public static function slugRedirectMap(): array
    {
        if (! Schema::hasTable('faq_slug_redirects')) {
            return [];
        }

        return FaqSlugRedirect::query()
            ->with('item:id,slug')
            ->get()
            ->filter(fn (FaqSlugRedirect $r): bool => $r->item !== null)
            ->mapWithKeys(fn (FaqSlugRedirect $r): array => [$r->old_slug => $r->item->slug])
            ->all();
    }

    /**
     * Resolve optional support link configured in ACP FAQ settings (Section 3 & 9).
     *
     * @return array{url: string, label: string, external: bool}|null
     */
    public static function resolveSupportLink(): ?array
    {
        $type = Setting::getValue('faq_support_type', 'none');
        $label = trim((string) Setting::getValue('faq_support_label', 'Zum Support'));
        if ($label === '') {
            $label = 'Zum Support';
        }

        if ($type === 'board') {
            $board = Board::find((int) Setting::getValue('faq_support_target_id', '0'));
            if ($board && ! $board->is_hidden) {
                return ['url' => route('forum.board', $board), 'label' => $label, 'external' => false];
            }
        } elseif ($type === 'page') {
            $page = CustomPage::find((int) Setting::getValue('faq_support_target_id', '0'));
            if ($page && $page->isPublishedStatus()) {
                return ['url' => $page->publicUrl(), 'label' => $label, 'external' => false];
            }
        } elseif ($type === 'url') {
            $url = trim((string) Setting::getValue('faq_support_url', ''));
            if ($url !== '' && CmsHtmlSanitizer::isSafeUrl($url, allowRelative: true, allowHash: false, allowMailto: true)) {
                $external = (bool) preg_match('#^https?://#i', $url);

                return ['url' => $url, 'label' => $label, 'external' => $external];
            }
        }

        return null;
    }

    /**
     * Safely highlight search matches inside plain text (returns escaped HTML with <mark>).
     */
    public static function highlightPlain(string $text, string $query): string
    {
        $escaped = e($text);
        $q = trim($query);
        if ($q === '' || mb_strlen($q) < 2) {
            return $escaped;
        }

        $pattern = '/('.preg_quote(e($q), '/').')/iu';

        return (string) preg_replace($pattern, '<mark class="faq-mark">$1</mark>', $escaped);
    }

    /**
     * Safely highlight search matches inside already-sanitized HTML (text nodes only, never breaks tags/attributes).
     */
    public static function highlightHtml(string $html, string $query): string
    {
        $q = trim($query);
        if ($q === '' || mb_strlen($q) < 2) {
            return $html;
        }

        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (! is_array($parts)) {
            return $html;
        }

        $pattern = '/('.preg_quote($q, '/').')/iu';
        $out = '';
        foreach ($parts as $part) {
            if ($part !== '' && $part[0] === '<') {
                $out .= $part;
            } else {
                $out .= (string) preg_replace($pattern, '<mark class="faq-mark">$1</mark>', $part);
            }
        }

        return $out;
    }

    /**
     * Idempotent import of default categories & questions by stable slug (Phase 1.5).
     * Never overwrites existing customized entries and never creates duplicates on repeated runs.
     *
     * @return array{categories_created: int, items_created: int, items_skipped: int}
     */
    public static function importDefaultCatalogIdempotent(?User $actor = null): array
    {
        $catalog = static::defaultCatalog();
        $catCreated = 0;
        $itemsCreated = 0;
        $itemsSkipped = 0;
        $catOrder = ((int) FaqCategory::query()->max('sort_order')) + 10;

        foreach ($catalog as $catDef) {
            $category = FaqCategory::query()->where('slug', $catDef['slug'])->first();
            if ($category === null) {
                $category = FaqCategory::create([
                    'slug' => $catDef['slug'],
                    'title' => $catDef['title'],
                    'description' => $catDef['description'],
                    'icon' => $catDef['icon'],
                    'sort_order' => $catOrder,
                    'is_active' => true,
                    'visibility' => FaqCategory::VISIBILITY_PUBLIC,
                ]);
                $catOrder += 10;
                $catCreated++;
            }

            $itemOrder = ((int) FaqItem::query()->where('faq_category_id', $category->id)->max('sort_order')) + 10;
            foreach ($catDef['items'] as $itemDef) {
                if (FaqItem::query()->where('slug', $itemDef['slug'])->exists()) {
                    $itemsSkipped++;

                    continue;
                }
                FaqItem::create([
                    'faq_category_id' => $category->id,
                    'slug' => $itemDef['slug'],
                    'question' => $itemDef['question'],
                    'answer_html' => $itemDef['answer_html'],
                    'sort_order' => $itemOrder,
                    'is_published' => true,
                    'visibility' => FaqItem::VISIBILITY_PUBLIC,
                    'required_module' => $itemDef['required_module'] ?? null,
                    'created_by' => $actor?->id,
                    'updated_by' => $actor?->id,
                ]);
                $itemOrder += 10;
                $itemsCreated++;
            }
        }

        static::flushCache();

        return [
            'categories_created' => $catCreated,
            'items_created' => $itemsCreated,
            'items_skipped' => $itemsSkipped,
        ];
    }

    /**
     * Seed the 7 default categories and all 32 default FAQ questions once (only when tables are empty).
     */
    public static function seedDefaultCatalogIfEmpty(): void
    {
        if (FaqCategory::query()->exists() || FaqItem::query()->exists()) {
            return;
        }

        $catalog = static::defaultCatalog();
        $catOrder = 10;

        foreach ($catalog as $catDef) {
            $category = FaqCategory::create([
                'slug' => $catDef['slug'],
                'title' => $catDef['title'],
                'description' => $catDef['description'],
                'icon' => $catDef['icon'],
                'sort_order' => $catOrder,
                'is_active' => true,
                'visibility' => FaqCategory::VISIBILITY_PUBLIC,
            ]);
            $catOrder += 10;

            $itemOrder = 10;
            foreach ($catDef['items'] as $itemDef) {
                FaqItem::create([
                    'faq_category_id' => $category->id,
                    'slug' => $itemDef['slug'],
                    'question' => $itemDef['question'],
                    'answer_html' => $itemDef['answer_html'],
                    'sort_order' => $itemOrder,
                    'is_published' => true,
                    'visibility' => FaqItem::VISIBILITY_PUBLIC,
                    'required_module' => $itemDef['required_module'] ?? null,
                ]);
                $itemOrder += 10;
            }
        }
    }

    /**
     * Default 7 categories & 32 questions (Section 10).
     *
     * @return list<array{slug: string, title: string, description: string, icon: string, items: list<array{slug: string, question: string, answer_html: string, required_module?: string|null}>}>
     */
    public static function defaultCatalog(): array
    {
        return [
            [
                'slug' => 'allgemeines',
                'title' => 'Allgemeines',
                'description' => 'Registrierung, Anmeldung und dein Benutzerprofil.',
                'icon' => 'info',
                'items' => [
                    [
                        'slug' => 'wie-kann-ich-mich-registrieren',
                        'question' => 'Wie kann ich mich registrieren?',
                        'answer_html' => '<p>Klicke auf „Registrieren“ und fülle das Anmeldeformular aus. Je nach Einstellung des Forums musst du anschließend deine E-Mail-Adresse bestätigen oder auf eine Freischaltung durch das Forenteam warten.</p>',
                    ],
                    [
                        'slug' => 'passwort-vergessen',
                        'question' => 'Ich habe mein Passwort vergessen. Was kann ich tun?',
                        'answer_html' => '<p>Klicke auf der Anmeldeseite auf „Passwort vergessen“ und folge den Anweisungen. Sofern der E-Mail-Versand eingerichtet ist, erhältst du einen Link, mit dem du ein neues Passwort festlegen kannst.</p>',
                    ],
                    [
                        'slug' => 'profil-bearbeiten',
                        'question' => 'Wie kann ich mein Profil bearbeiten?',
                        'answer_html' => '<p>Öffne das Benutzermenü über deinen Benutzernamen oder Avatar. Dort findest du deine persönlichen Einstellungen und kannst beispielsweise deinen Avatar, deine Signatur und deine Profilinformationen anpassen.</p>',
                    ],
                    [
                        'slug' => 'benutzernamen-aendern',
                        'question' => 'Kann ich meinen Benutzernamen ändern?',
                        'answer_html' => '<p>Ob eine Änderung des Benutzernamens möglich ist, hängt von den Einstellungen der Community ab. Sollte dir keine entsprechende Option zur Verfügung stehen, wende dich an das Forenteam.</p>',
                    ],
                ],
            ],
            [
                'slug' => 'themen-und-beitraege',
                'title' => 'Themen & Beiträge',
                'description' => 'Themen erstellen, antworten, Dateianhänge und Umfragen.',
                'icon' => 'messages-square',
                'items' => [
                    [
                        'slug' => 'neues-thema-erstellen',
                        'question' => 'Wie erstelle ich ein neues Thema?',
                        'answer_html' => '<p>Öffne das passende Forum und klicke auf „Neues Thema“. Gib einen aussagekräftigen Titel ein, verfasse deinen Beitrag und veröffentliche das Thema.</p>',
                    ],
                    [
                        'slug' => 'auf-thema-antworten',
                        'question' => 'Wie antworte ich auf ein bestehendes Thema?',
                        'answer_html' => '<p>Öffne das gewünschte Thema und klicke auf „Antworten“. Über die Zitierfunktion kannst du außerdem direkt auf einen bestimmten Beitrag Bezug nehmen.</p>',
                    ],
                    [
                        'slug' => 'beitraege-bearbeiten-oder-loeschen',
                        'question' => 'Kann ich meine Beiträge nachträglich bearbeiten oder löschen?',
                        'answer_html' => '<p>Sofern du über die entsprechenden Berechtigungen verfügst, kannst du deine eigenen Beiträge bearbeiten oder löschen. Die verfügbaren Aktionen findest du am jeweiligen Beitrag.</p>',
                    ],
                    [
                        'slug' => 'bilder-und-dateien-hochladen',
                        'question' => 'Wie kann ich Bilder und Dateien hochladen?',
                        'answer_html' => '<p>Nutze die Upload-Funktion des Beitragseditors. Welche Dateitypen und Dateigrößen erlaubt sind, hängt von den Einstellungen des Forums und deinen Benutzergruppenrechten ab.</p>',
                    ],
                    [
                        'slug' => 'mitglieder-erwaehnen',
                        'question' => 'Wie kann ich andere Mitglieder erwähnen?',
                        'answer_html' => '<p>Schreibe ein @-Zeichen gefolgt vom Benutzernamen, beispielsweise @Benutzername. Das erwähnte Mitglied erhält bei entsprechender Einstellung eine Benachrichtigung.</p>',
                    ],
                    [
                        'slug' => 'videos-und-inhalte-einbetten',
                        'question' => 'Wie kann ich Videos und andere Inhalte einbetten?',
                        'answer_html' => '<p>Unterstützte Inhalte lassen sich über den Editor oder durch das Einfügen entsprechender Links in Beiträge integrieren. Je nach Plattform und Foreneinstellungen wird automatisch eine passende Vorschau erzeugt.</p>',
                    ],
                    [
                        'slug' => 'umfrage-erstellen',
                        'question' => 'Wie erstelle ich eine Umfrage?',
                        'answer_html' => '<p>Sofern Umfragen aktiviert sind und du über die erforderlichen Berechtigungen verfügst, kannst du deinem Thema eine Umfrage hinzufügen. Lege eine Frage und die gewünschten Antwortmöglichkeiten fest.</p>',
                        'required_module' => 'feature_polls',
                    ],
                    [
                        'slug' => 'beitrag-melden',
                        'question' => 'Wie melde ich einen unangemessenen Beitrag?',
                        'answer_html' => '<p>Nutze die Meldefunktion am betreffenden Beitrag und beschreibe kurz den Grund deiner Meldung. Das Forenteam wird sich anschließend darum kümmern.</p>',
                    ],
                ],
            ],
            [
                'slug' => 'suche-und-navigation',
                'title' => 'Suche & Navigation',
                'description' => 'Inhalte finden, Lesezeichen setzen und Themen abonnieren.',
                'icon' => 'compass',
                'items' => [
                    [
                        'slug' => 'themen-oder-beitraege-finden',
                        'question' => 'Wie finde ich bestimmte Themen oder Beiträge?',
                        'answer_html' => '<p>Verwende die Suchfunktion im Header des Forums. Gib einen Suchbegriff ein, um passende Inhalte zu finden.</p>',
                    ],
                    [
                        'slug' => 'schnellsuche-oeffnen',
                        'question' => 'Wie kann ich die Suche besonders schnell öffnen?',
                        'answer_html' => '<p>Mit Strg + K unter Windows beziehungsweise Cmd + K unter macOS kannst du die Schnellsuche öffnen, sofern diese Funktion verfügbar ist.</p>',
                    ],
                    [
                        'slug' => 'neue-und-ungelesene-beitraege',
                        'question' => 'Wo finde ich neue und ungelesene Beiträge?',
                        'answer_html' => '<p>Über den Bereich „Aktive Themen“ beziehungsweise „Neue Beiträge“ kannst du aktuelle Diskussionen entdecken. Ungelesene Themen und Foren werden zusätzlich durch entsprechende visuelle Markierungen hervorgehoben.</p>',
                    ],
                    [
                        'slug' => 'beitraege-speichern-lesezeichen',
                        'question' => 'Wie kann ich interessante Beiträge speichern?',
                        'answer_html' => '<p>Nutze die Lesezeichen-Funktion am jeweiligen Beitrag, um ihn für später zu speichern. Deine gespeicherten Beiträge findest du im Bereich „Lesezeichen“, sofern diese Funktion aktiviert ist.</p>',
                    ],
                    [
                        'slug' => 'thema-abonnieren',
                        'question' => 'Wie kann ich ein Thema abonnieren?',
                        'answer_html' => '<p>Öffne das gewünschte Thema und nutze die Abonnement-Funktion. Abonnierte Themen ermöglichen es dir, bei neuen Antworten entsprechend deinen Benachrichtigungseinstellungen informiert zu werden.</p>',
                    ],
                ],
            ],
            [
                'slug' => 'nachrichten-und-benachrichtigungen',
                'title' => 'Nachrichten & Benachrichtigungen',
                'description' => 'Private Nachrichten, Hinweise und Ignorierliste.',
                'icon' => 'bell',
                'items' => [
                    [
                        'slug' => 'private-nachricht-senden',
                        'question' => 'Wie sende ich einem Mitglied eine private Nachricht?',
                        'answer_html' => '<p>Öffne das Profil des gewünschten Mitglieds und wähle „PN senden“. Alternativ kannst du über die PN-Box eine neue Nachricht verfassen, sofern private Nachrichten aktiviert sind.</p>',
                        'required_module' => 'feature_pm',
                    ],
                    [
                        'slug' => 'benachrichtigungen-finden',
                        'question' => 'Wo finde ich meine Benachrichtigungen?',
                        'answer_html' => '<p>Über das Glockensymbol im Header gelangst du zu deinen Benachrichtigungen. Dort findest du beispielsweise Hinweise auf Erwähnungen, Antworten oder andere Aktivitäten, die dich betreffen.</p>',
                    ],
                    [
                        'slug' => 'benachrichtigungen-deaktivieren',
                        'question' => 'Kann ich Benachrichtigungen deaktivieren?',
                        'answer_html' => '<p>In deinen persönlichen Einstellungen kannst du die verfügbaren Benachrichtigungsoptionen anpassen und festlegen, über welche Aktivitäten du informiert werden möchtest.</p>',
                    ],
                    [
                        'slug' => 'mitglieder-ignorieren',
                        'question' => 'Kann ich bestimmte Mitglieder ignorieren?',
                        'answer_html' => '<p>Sofern die Funktion verfügbar ist, kannst du ein Mitglied über dessen Profil auf deine Ignorierliste setzen. Dadurch werden bestimmte Inhalte oder Interaktionen dieses Mitglieds für dich eingeschränkt.</p>',
                    ],
                ],
            ],
            [
                'slug' => 'community-und-auszeichnungen',
                'title' => 'Community & Auszeichnungen',
                'description' => 'Bedankungen, Auszeichnungen, Benutzerränge und Forenteam.',
                'icon' => 'award',
                'items' => [
                    [
                        'slug' => 'fuer-beitrag-bedanken',
                        'question' => 'Wie kann ich mich für einen Beitrag bedanken?',
                        'answer_html' => '<p>Wenn das Bedankungssystem aktiviert ist, kannst du über die entsprechende Funktion unter einem Beitrag deine Wertschätzung ausdrücken.</p>',
                        'required_module' => 'feature_thanks',
                    ],
                    [
                        'slug' => 'was-sind-auszeichnungen',
                        'question' => 'Was sind Auszeichnungen?',
                        'answer_html' => '<p>Auszeichnungen sind besondere Abzeichen, die ein Mitglied für bestimmte Aktivitäten, Leistungen oder Meilensteine innerhalb der Community erhalten kann.</p>',
                        'required_module' => 'feature_awards',
                    ],
                    [
                        'slug' => 'wie-erhalte-ich-auszeichnungen',
                        'question' => 'Wie erhalte ich Auszeichnungen?',
                        'answer_html' => '<p>Je nach Konfiguration der Community werden Auszeichnungen beispielsweise für geschriebene Beiträge, erhaltene Bedankungen oder eine längere Mitgliedschaft vergeben. Die verfügbaren Auszeichnungen und ihre Voraussetzungen werden vom Forenteam festgelegt.</p>',
                        'required_module' => 'feature_awards',
                    ],
                    [
                        'slug' => 'wie-funktionieren-benutzerraenge',
                        'question' => 'Wie funktionieren Benutzerränge?',
                        'answer_html' => '<p>Benutzerränge können sich abhängig von deiner Aktivität oder anderen festgelegten Voraussetzungen verändern. Welche Ränge verfügbar sind und wie sie erreicht werden, entscheidet die Administration.</p>',
                    ],
                    [
                        'slug' => 'wo-finde-ich-das-forenteam',
                        'question' => 'Wo finde ich das Forenteam?',
                        'answer_html' => '<p>Über den Menüpunkt „Team“ gelangst du zur Übersicht der Administratoren, Moderatoren und weiteren Teammitglieder.</p>',
                        'required_module' => 'feature_team_page',
                    ],
                ],
            ],
            [
                'slug' => 'darstellung-und-einstellungen',
                'title' => 'Darstellung & Einstellungen',
                'description' => 'Dark Mode, Foren-Styles und mobile Nutzung.',
                'icon' => 'sliders',
                'items' => [
                    [
                        'slug' => 'gibt-es-einen-dark-mode',
                        'question' => 'Gibt es einen Dark Mode?',
                        'answer_html' => '<p>Sofern der verwendete Style einen Dark Mode unterstützt, kannst du über das entsprechende Symbol im Header zwischen heller und dunkler Darstellung wechseln.</p>',
                    ],
                    [
                        'slug' => 'design-des-forums-aendern',
                        'question' => 'Kann ich das Design des Forums ändern?',
                        'answer_html' => '<p>Falls mehrere Styles zur Auswahl stehen und der Betreiber die individuelle Style-Auswahl erlaubt, kannst du über deine persönlichen Einstellungen einen anderen Style auswählen.</p>',
                    ],
                    [
                        'slug' => 'forum-auf-smartphone-nutzen',
                        'question' => 'Kann ich das Forum auf meinem Smartphone nutzen?',
                        'answer_html' => '<p>Ja. AstraBB ist responsiv gestaltet und passt seine Darstellung automatisch an Smartphones, Tablets und Desktop-Computer an.</p>',
                    ],
                ],
            ],
            [
                'slug' => 'hilfe-und-support',
                'title' => 'Hilfe & Support',
                'description' => 'Zugriffsrechte, Fehler melden und Kontakt zum Team.',
                'icon' => 'life-buoy',
                'items' => [
                    [
                        'slug' => 'warum-kann-ich-bereiche-nicht-nutzen',
                        'question' => 'Warum kann ich bestimmte Foren oder Funktionen nicht nutzen?',
                        'answer_html' => '<p>Einige Bereiche und Funktionen können für bestimmte Benutzergruppen reserviert oder vorübergehend deaktiviert sein. Fehlende Berechtigungen sind daher nicht zwangsläufig ein technischer Fehler.</p>',
                    ],
                    [
                        'slug' => 'technischen-fehler-melden',
                        'question' => 'Wie kann ich einen technischen Fehler melden?',
                        'answer_html' => '<p>Erstelle ein Thema im vorgesehenen Supportforum und beschreibe das Problem möglichst genau. Hilfreich sind dabei:</p><ul><li>Eine Beschreibung des Fehlers</li><li>Die Schritte, mit denen sich der Fehler reproduzieren lässt</li><li>Dein verwendeter Browser und dein Gerät</li><li>Gegebenenfalls ein Screenshot</li></ul><p>Bitte veröffentliche niemals Passwörter oder andere vertrauliche Zugangsdaten.</p>',
                    ],
                    [
                        'slug' => 'an-wen-kann-ich-mich-wenden',
                        'question' => 'An wen kann ich mich bei weiteren Fragen wenden?',
                        'answer_html' => '<p>Bei Fragen zur Community, zu deinem Benutzerkonto oder zu den Forenregeln steht dir das Forenteam gerne zur Verfügung.</p>',
                    ],
                ],
            ],
        ];
    }
}
