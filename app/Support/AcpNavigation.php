<?php

namespace App\Support;

use App\Models\PostReport;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Central ACP navigation definition shared by the ACP sidebar and ACP Command Palette search.
 */
class AcpNavigation
{
    /**
     * Build the filtered, permission- and module-aware ACP navigation groups for the given user.
     *
     * @return list<array{
     *   key: string,
     *   label: string,
     *   has_active: bool,
     *   items: list<array{
     *     key: string,
     *     label: string,
     *     subtitle: string,
     *     synonyms: list<string>,
     *     badge_label: string,
     *     url: string,
     *     active: bool,
     *     icon: string,
     *     counter: int|string|null,
     *     counter_variant: string|null
     *   }>
     * }>
     */
    public static function groupsFor(?User $user): array
    {
        if ($user === null || ! $user->canAccessAcp()) {
            return [];
        }

        $currentSettingsSection = request()->routeIs('acp.settings*')
            ? (string) (request()->route('section') ?? 'general')
            : null;

        $openReportsCount = 0;
        if (Schema::hasTable('post_reports')) {
            $openReportsCount = PostReport::where('status', 'open')->count();
        }

        $updateBadge = null;
        if ($user->canPermission('admin.updates') && Schema::hasTable('settings')) {
            $rawCheck = Setting::getValue('last_update_check_result', '');
            if ($rawCheck !== '') {
                $decoded = json_decode($rawCheck, true);
                if (is_array($decoded) && in_array($decoded['status'] ?? '', ['update_available', 'intermediate_required'], true)) {
                    $latest = trim((string) ($decoded['latest_version'] ?? ''));
                    $updateBadge = $latest !== '' ? $latest : 'Neu';
                }
            }
        }

        $rawGroups = [
            [
                'key' => 'overview',
                'label' => 'Übersicht',
                'items' => [
                    [
                        'key' => 'dashboard',
                        'label' => 'Dashboard',
                        'subtitle' => 'Kennzahlen, aktuelle Benutzer & Schnellzugriffe',
                        'synonyms' => ['startseite', 'übersicht', 'home', 'acp'],
                        'badge_label' => 'ACP',
                        'url' => route('acp.dashboard'),
                        'active' => request()->routeIs('acp.dashboard'),
                        'icon' => 'dashboard',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                ],
            ],
            [
                'key' => 'forums_moderation',
                'label' => 'Foren & Moderation',
                'items' => [
                    [
                        'key' => 'boards',
                        'label' => 'Foren verwalten',
                        'subtitle' => 'Forenstruktur, Drag-&-Drop & Präfixe',
                        'synonyms' => ['boards', 'kategorien', 'forenstruktur'],
                        'badge_label' => 'Foren',
                        'url' => route('acp.boards.index'),
                        'active' => request()->routeIs('acp.boards.*'),
                        'icon' => 'folder',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'reports',
                        'label' => 'Meldungen',
                        'subtitle' => 'Gemeldete Beiträge prüfen & erledigen',
                        'synonyms' => ['reports', 'gemeldete beiträge', 'moderation'],
                        'badge_label' => 'Mod',
                        'url' => route('acp.reports'),
                        'active' => request()->routeIs('acp.reports*'),
                        'icon' => 'flag',
                        'permission' => null,
                        'module' => null,
                        'counter' => $openReportsCount > 0 ? $openReportsCount : null,
                        'counter_variant' => 'danger',
                    ],
                    [
                        'key' => 'warnings',
                        'label' => 'Verwarnungen',
                        'subtitle' => 'Verwarnungen, Punkteschwellen & Sperrregeln',
                        'synonyms' => ['warnings', 'gelbe karte', 'rote karte', 'sanktionen'],
                        'badge_label' => 'Mod',
                        'url' => route('acp.warnings.index'),
                        'active' => request()->routeIs('acp.warnings.*'),
                        'icon' => 'warning',
                        'permission' => null,
                        'module' => 'feature_warnings',
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'trash',
                        'label' => 'Papierkorb',
                        'subtitle' => 'Gelöschte Themen & Beiträge wiederherstellen',
                        'synonyms' => ['trash', 'gelöscht', 'wiederherstellen'],
                        'badge_label' => 'Mod',
                        'url' => route('acp.trash.index'),
                        'active' => request()->routeIs('acp.trash.*'),
                        'icon' => 'trash',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                ],
            ],
            [
                'key' => 'users_permissions',
                'label' => 'Benutzer & Rechte',
                'items' => [
                    [
                        'key' => 'users',
                        'label' => 'Benutzer',
                        'subtitle' => 'Konten suchen, bearbeiten, sperren & anlegen',
                        'synonyms' => ['mitglieder', 'user', 'konten', 'benutzer verwalten'],
                        'badge_label' => 'User',
                        'url' => route('acp.users.index'),
                        'active' => request()->routeIs('acp.users.*'),
                        'icon' => 'users',
                        'permission' => 'admin.users',
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'groups',
                        'label' => 'Benutzergruppen',
                        'subtitle' => 'Rollen, Farben & Gruppenberechtigungen',
                        'synonyms' => ['gruppen', 'rollen', 'groups'],
                        'badge_label' => 'Gruppen',
                        'url' => route('acp.groups.index'),
                        'active' => request()->routeIs('acp.groups.*'),
                        'icon' => 'shield',
                        'permission' => 'admin.groups',
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'permissions',
                        'label' => 'Benutzerrechte',
                        'subtitle' => 'Tatsächlich wirksame Berechtigungen eines Benutzers prüfen',
                        'synonyms' => ['effektive rechte', 'berechtigungen', 'permissions', 'zugriffsrechte'],
                        'badge_label' => 'Rechte',
                        'url' => route('acp.permissions.effective'),
                        'active' => request()->routeIs('acp.permissions.*'),
                        'icon' => 'shield-check',
                        'permission' => 'admin.permissions',
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'profile_fields',
                        'label' => 'Profilfelder',
                        'subtitle' => 'Benutzerdefinierte Felder für Mitgliederprofile',
                        'synonyms' => ['profil', 'felder', 'profile fields'],
                        'badge_label' => 'Profil',
                        'url' => route('acp.profile-fields.index'),
                        'active' => request()->routeIs('acp.profile-fields.*'),
                        'icon' => 'contact-card',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'ranks',
                        'label' => 'Benutzerränge',
                        'subtitle' => 'Beitrags- und Gruppenränge konfigurieren',
                        'synonyms' => ['ränge', 'ranks', 'foren-legende'],
                        'badge_label' => 'Ränge',
                        'url' => route('acp.ranks.index'),
                        'active' => request()->routeIs('acp.ranks.*'),
                        'icon' => 'star',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'awards',
                        'label' => 'Auszeichnungen',
                        'subtitle' => 'Abzeichen, Kriterien & Vergaben verwalten',
                        'synonyms' => ['awards', 'abzeichen', 'medaillen', 'trophäen'],
                        'badge_label' => 'Awards',
                        'url' => route('acp.awards.index'),
                        'active' => request()->routeIs('acp.awards.*'),
                        'icon' => 'award',
                        'permission' => null,
                        'module' => 'feature_awards',
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                ],
            ],
            [
                'key' => 'content_navigation',
                'label' => 'Inhalte & Navigation',
                'items' => [
                    [
                        'key' => 'pages',
                        'label' => 'Seiten',
                        'subtitle' => 'Seiten-CMS, Entwürfe, Layouts & Revisionen',
                        'synonyms' => ['cms', 'custom pages', 'faq', 'regeln', 'impressum'],
                        'badge_label' => 'CMS',
                        'url' => route('acp.pages.index'),
                        'active' => request()->routeIs('acp.pages.*'),
                        'icon' => 'document',
                        'permission' => 'admin.pages.view',
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'navigation',
                        'label' => 'Navigation',
                        'subtitle' => 'Hauptnavigation, Footer & Benutzermenü verwalten',
                        'synonyms' => ['menü', 'navigationsverwaltung', 'links', 'header', 'footer'],
                        'badge_label' => 'Menü',
                        'url' => route('acp.navigation.index'),
                        'active' => request()->routeIs('acp.navigation.*'),
                        'icon' => 'menu',
                        'permission' => 'admin.navigation.manage',
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'faq',
                        'label' => 'FAQ',
                        'subtitle' => 'Häufig gestellte Fragen & Kategorien verwalten',
                        'synonyms' => ['fragen', 'antworten', 'hilfe', 'faq-modul', 'akkordeon'],
                        'badge_label' => 'FAQ',
                        'url' => route('acp.faq.index'),
                        'active' => request()->routeIs('acp.faq.*'),
                        'icon' => 'help-circle',
                        'permission' => 'admin.faq.view',
                        'module' => 'feature_faq',
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'portal',
                        'label' => 'Portal-Editor',
                        'subtitle' => 'Portal-Boxen, Spalten & Startseitenmodule verwalten',
                        'synonyms' => ['portal', 'startseite', 'boxen', 'widgets'],
                        'badge_label' => 'Portal',
                        'url' => route('acp.portal.index'),
                        'active' => request()->routeIs('acp.portal.*'),
                        'icon' => 'layout',
                        'permission' => null,
                        'module' => 'feature_portal',
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'media',
                        'label' => 'Medienbibliothek',
                        'subtitle' => 'Zentrale Medienverwaltung, Uploads & Alt-Texte',
                        'synonyms' => ['medienverwaltung', 'medien', 'bilder', 'uploads', 'dateien'],
                        'badge_label' => 'Medien',
                        'url' => route('acp.media.index'),
                        'active' => request()->routeIs('acp.media.*'),
                        'icon' => 'media',
                        'permission' => 'admin.media.view',
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                ],
            ],
            [
                'key' => 'design_appearance',
                'label' => 'Design & Darstellung',
                'items' => [
                    [
                        'key' => 'styles',
                        'label' => 'Styles',
                        'subtitle' => 'Designs, Standard-Style & JSON-Import',
                        'synonyms' => ['themes', 'design', 'farben', 'design & grafiken'],
                        'badge_label' => 'Design',
                        'url' => route('acp.styles.index'),
                        'active' => request()->routeIs('acp.styles.*'),
                        'icon' => 'palette',
                        'permission' => 'admin.styles',
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'smilies',
                        'label' => 'Smilies',
                        'subtitle' => 'Smiley-Codes & Grafiken pflegen',
                        'synonyms' => ['emojis', 'smilies verwalten', 'grafiken'],
                        'badge_label' => 'Design',
                        'url' => route('acp.smilies.index'),
                        'active' => request()->routeIs('acp.smilies.*'),
                        'icon' => 'smiley',
                        'permission' => 'admin.smilies',
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'settings_display',
                        'label' => 'Anzeigeeinstellungen',
                        'subtitle' => 'Forenansicht, Datumsformat & Darstellungsoptionen',
                        'synonyms' => ['anzeige & portal', 'anzeige', 'darstellung', 'display'],
                        'badge_label' => 'Setup',
                        'url' => route('acp.settings', 'display'),
                        'active' => $currentSettingsSection === 'display',
                        'icon' => 'monitor',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                ],
            ],
            [
                'key' => 'communication',
                'label' => 'Kommunikation',
                'items' => [
                    [
                        'key' => 'mass_pm',
                        'label' => 'Massenbenachrichtigungen',
                        'subtitle' => 'Systemnachricht oder E-Mail an Mitglieder senden',
                        'synonyms' => ['massen-pn', 'massen-pn & mail', 'newsletter', 'rundmail', 'mail'],
                        'badge_label' => 'Mail',
                        'url' => route('acp.mass-pm.index'),
                        'active' => request()->routeIs('acp.mass-pm.*'),
                        'icon' => 'mail',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                ],
            ],
            [
                'key' => 'system_settings',
                'label' => 'System & Einstellungen',
                'items' => [
                    [
                        'key' => 'settings_general',
                        'label' => 'Allgemein',
                        'subtitle' => 'Forentitel, URL, Zeitzone & Wartungsmodus',
                        'synonyms' => ['einstellungen', 'allgemein', 'general', 'wartungsmodus'],
                        'badge_label' => 'Setup',
                        'url' => route('acp.settings', 'general'),
                        'active' => $currentSettingsSection === 'general',
                        'icon' => 'gear',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'settings_features',
                        'label' => 'Module',
                        'subtitle' => 'Portal, Kalender, Auszeichnungen & Funktionen schalten',
                        'synonyms' => ['module & features', 'features', 'funktionen'],
                        'badge_label' => 'Setup',
                        'url' => route('acp.settings', 'features'),
                        'active' => $currentSettingsSection === 'features',
                        'icon' => 'puzzle',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'settings_attachments',
                        'label' => 'Dateianhänge',
                        'subtitle' => 'Dateigrößen, Formate & Upload-Limits konfigurieren',
                        'synonyms' => ['anhänge', 'attachments', 'uploads'],
                        'badge_label' => 'Setup',
                        'url' => route('acp.settings', 'attachments'),
                        'active' => $currentSettingsSection === 'attachments',
                        'icon' => 'paperclip',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'settings_security',
                        'label' => 'Registrierung & Sicherheit',
                        'subtitle' => 'Registrierung, Freischaltung & Schutzregeln',
                        'synonyms' => ['sicherheit', 'registrierung', 'security', 'spam'],
                        'badge_label' => 'Setup',
                        'url' => route('acp.settings', 'security'),
                        'active' => $currentSettingsSection === 'security',
                        'icon' => 'lock',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'audit_log',
                        'label' => 'Audit-Log',
                        'subtitle' => 'Moderations- & Administrationsprotokoll',
                        'synonyms' => ['protokoll', 'log', 'verlauf', 'audit'],
                        'badge_label' => 'Log',
                        'url' => route('acp.audit-log'),
                        'active' => request()->routeIs('acp.audit-log'),
                        'icon' => 'log',
                        'permission' => 'admin.logs',
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                    [
                        'key' => 'updates',
                        'label' => 'Software-Updates',
                        'subtitle' => 'Signierte AstraBB-Updates prüfen & installieren',
                        'synonyms' => ['update', 'aktualisierung', 'version', 'tuf', 'backup'],
                        'badge_label' => 'Update',
                        'url' => route('acp.updates.index'),
                        'active' => request()->routeIs('acp.updates.*'),
                        'icon' => 'refresh',
                        'permission' => 'admin.updates',
                        'module' => null,
                        'counter' => $updateBadge,
                        'counter_variant' => 'brand',
                    ],
                    [
                        'key' => 'maintenance',
                        'label' => 'Wartung',
                        'subtitle' => 'Zähler neu berechnen & Caches leeren',
                        'synonyms' => ['cache', 'wartung', 'recalculate', 'systemwerkzeuge'],
                        'badge_label' => 'System',
                        'url' => route('acp.maintenance'),
                        'active' => request()->routeIs('acp.maintenance*'),
                        'icon' => 'database',
                        'permission' => null,
                        'module' => null,
                        'counter' => null,
                        'counter_variant' => null,
                    ],
                ],
            ],
        ];

        $result = [];
        foreach ($rawGroups as $group) {
            $visibleItems = [];
            $hasActive = false;

            foreach ($group['items'] as $item) {
                if ($item['module'] !== null && ! Setting::featureEnabled($item['module'])) {
                    continue;
                }
                if ($item['permission'] !== null && ! $user->canPermission($item['permission'])) {
                    continue;
                }

                if ($item['active']) {
                    $hasActive = true;
                }

                $visibleItems[] = [
                    'key' => $item['key'],
                    'label' => $item['label'],
                    'subtitle' => $item['subtitle'],
                    'synonyms' => $item['synonyms'],
                    'badge_label' => $item['badge_label'],
                    'url' => $item['url'],
                    'active' => $item['active'],
                    'icon' => $item['icon'],
                    'counter' => $item['counter'],
                    'counter_variant' => $item['counter_variant'],
                ];
            }

            // Hide completely empty groups (Section 6)
            if ($visibleItems === []) {
                continue;
            }

            $result[] = [
                'key' => $group['key'],
                'label' => $group['label'],
                'has_active' => $hasActive,
                'items' => $visibleItems,
            ];
        }

        return $result;
    }

    /**
     * Render a consistent 16x16 outline SVG icon matching AstraBB's ACP visual style (Section 7).
     */
    public static function iconSvg(string $name): string
    {
        $paths = match ($name) {
            // Dashboard-Raster
            'dashboard' => '<rect x="2.5" y="2.5" width="4.6" height="4.6" rx="1"/><rect x="8.9" y="2.5" width="4.6" height="4.6" rx="1"/><rect x="2.5" y="8.9" width="4.6" height="4.6" rx="1"/><rect x="8.9" y="8.9" width="4.6" height="4.6" rx="1"/>',
            // Ordner
            'folder' => '<path d="M2.5 4.2C2.5 3.54 3.04 3 3.7 3H6.5L8 4.5H12.3C12.96 4.5 13.5 5.04 13.5 5.7V11.8C13.5 12.46 12.96 13 12.3 13H3.7C3.04 13 2.5 12.46 2.5 11.8V4.2Z" stroke-linejoin="round"/>',
            // Flagge
            'flag' => '<path d="M3.5 2.5V13.5M3.5 3.5H12L10.5 6.5L12 9.5H3.5" stroke-linecap="round" stroke-linejoin="round"/>',
            // Warn-Dreieck
            'warning' => '<path d="M8 2.5L13.8 12.8H2.2L8 2.5Z" stroke-linejoin="round"/><path d="M8 6.3V9.3M8 11.2H8.01" stroke-linecap="round"/>',
            // Papierkorb
            'trash' => '<path d="M3 4.5H13M5.5 4.5V3H10.5V4.5M4.5 4.5L5.2 13H10.8L11.5 4.5" stroke-linecap="round" stroke-linejoin="round"/>',
            // Benutzergruppe
            'users' => '<circle cx="6.2" cy="5.4" r="2.2"/><path d="M2.2 13C2.7 10.7 4.2 9.7 6.2 9.7C8.2 9.7 9.7 10.7 10.2 13" stroke-linecap="round"/><circle cx="11.2" cy="6.1" r="1.7"/><path d="M10.8 9.9C12.2 10.1 13.3 11 13.8 12.8" stroke-linecap="round"/>',
            // Schild
            'shield' => '<path d="M8 2.2L13 4.2V7.8C13 10.9 10.9 13 8 14C5.1 13 3 10.9 3 7.8V4.2L8 2.2Z" stroke-linejoin="round"/>',
            // Schild mit Haken
            'shield-check' => '<path d="M8 2.2L13 4.2V7.8C13 10.9 10.9 13 8 14C5.1 13 3 10.9 3 7.8V4.2L8 2.2Z" stroke-linejoin="round"/><path d="M5.7 8.1L7.3 9.7L10.5 6.5" stroke-linecap="round" stroke-linejoin="round"/>',
            // Kontaktkarte
            'contact-card' => '<rect x="2.2" y="3.2" width="11.6" height="9.6" rx="1.4"/><circle cx="5.8" cy="7.1" r="1.3"/><path d="M4 10.8C4.4 9.7 5.1 9.3 5.8 9.3C6.5 9.3 7.2 9.7 7.6 10.8" stroke-linecap="round"/><path d="M9.4 6.6H11.8M9.4 9H11.4" stroke-linecap="round"/>',
            // Stern
            'star' => '<path d="M8 2.4L9.6 5.6L13.2 6.1L10.6 8.6L11.2 12.2L8 10.5L4.8 12.2L5.4 8.6L2.8 6.1L6.4 5.6L8 2.4Z" stroke-linejoin="round"/>',
            // Auszeichnungsmedaille
            'award' => '<circle cx="8" cy="6.2" r="3.6"/><path d="M5.6 9.3L4.8 13.8L8 12.2L11.2 13.8L10.4 9.3" stroke-linecap="round" stroke-linejoin="round"/>',
            // Dokument
            'document' => '<path d="M4 2.5H9.5L12.5 5.5V13.5H4V2.5Z" stroke-linejoin="round"/><path d="M9.5 2.5V5.5H12.5M6 8.2H10.5M6 10.7H9.2" stroke-linecap="round" stroke-linejoin="round"/>',
            // Menü
            'menu' => '<path d="M2.5 4H13.5M2.5 8H10.5M2.5 12H13.5" stroke-linecap="round"/>',
            // FAQ / Fragezeichen-Kreis
            'help-circle' => '<circle cx="8" cy="8" r="5.5"/><path d="M6.2 6.3A1.9 1.9 0 0 1 9.9 6.8C9.9 8 8 8.3 8 9.4M8 11.4H8.01" stroke-linecap="round" stroke-linejoin="round"/>',
            // Layout
            'layout' => '<rect x="2.2" y="2.8" width="11.6" height="10.4" rx="1.2"/><path d="M2.2 6H13.8M6.4 6V13.2" stroke-linecap="round"/>',
            // Bildbibliothek
            'media' => '<rect x="2.2" y="3" width="11.6" height="10" rx="1.2"/><circle cx="5.8" cy="6.2" r="1"/><path d="M2.8 11.2L6.2 8.2L9 10.5L11.2 8.8L13.4 11" stroke-linecap="round" stroke-linejoin="round"/>',
            // Farbpalette
            'palette' => '<path d="M8 2.5A5.5 5.5 0 1 0 8 13.5C8.9 13.5 9.3 12.9 9.3 12.3C9.3 11.9 9.1 11.5 9.1 11.2C9.1 10.7 9.5 10.3 10 10.3H11.1A2.4 2.4 0 0 0 13.5 7.9C13.5 4.9 11 2.5 8 2.5Z" stroke-linejoin="round"/><circle cx="5.6" cy="6.8" r="0.7" fill="currentColor" stroke="none"/><circle cx="8" cy="5.3" r="0.7" fill="currentColor" stroke="none"/><circle cx="10.4" cy="6.8" r="0.7" fill="currentColor" stroke="none"/>',
            // Smiley
            'smiley' => '<circle cx="8" cy="8" r="5.5"/><path d="M5.7 9.6C6.3 10.6 7.1 11 8 11C8.9 11 9.7 10.6 10.3 9.6" stroke-linecap="round"/><circle cx="6.2" cy="6.6" r="0.7" fill="currentColor" stroke="none"/><circle cx="9.8" cy="6.6" r="0.7" fill="currentColor" stroke="none"/>',
            // Monitor
            'monitor' => '<rect x="2.2" y="2.8" width="11.6" height="8" rx="1.2"/><path d="M6 13.2H10M8 10.8V13.2" stroke-linecap="round"/>',
            // Brief
            'mail' => '<rect x="2.2" y="3.5" width="11.6" height="9" rx="1.2"/><path d="M2.6 4.4L8 8.6L13.4 4.4" stroke-linejoin="round"/>',
            // Zahnrad
            'gear' => '<circle cx="8" cy="8" r="2.2"/><path d="M8 2.4V3.8M8 12.2V13.6M2.4 8H3.8M12.2 8H13.6M4.05 4.05L5.05 5.05M10.95 10.95L11.95 11.95M11.95 4.05L10.95 5.05M5.05 10.95L4.05 11.95" stroke-linecap="round"/>',
            // Puzzle
            'puzzle' => '<path d="M6.2 3.2A1.3 1.3 0 1 1 8.8 3.2H11.5V6.2A1.3 1.3 0 1 1 11.5 8.8V12.2H3.5V8.8A1.3 1.3 0 1 0 3.5 6.2V3.2H6.2Z" stroke-linejoin="round"/>',
            // Büroklammer
            'paperclip' => '<path d="M11.6 7.4L7 12C5.8 13.2 3.9 13.2 2.8 12C1.7 10.9 1.7 9 2.8 7.8L8.3 2.3C9.1 1.5 10.4 1.5 11.2 2.3C12 3.1 12 4.4 11.2 5.2L6.2 10.2C5.8 10.6 5.1 10.6 4.7 10.2C4.3 9.8 4.3 9.1 4.7 8.7L9.1 4.3" stroke-linecap="round" stroke-linejoin="round"/>',
            // Schloss
            'lock' => '<rect x="3.5" y="7.2" width="9" height="6.2" rx="1.2"/><path d="M5.5 7.2V5.2A2.5 2.5 0 0 1 10.5 5.2V7.2" stroke-linecap="round"/>',
            // Protokoll/Dokument
            'log' => '<rect x="3" y="2.4" width="10" height="11.2" rx="1.2"/><path d="M5.4 5.5H10.6M5.4 8.2H10.6M5.4 10.9H8.6" stroke-linecap="round"/>',
            // Aktualisierungspfeile
            'refresh' => '<path d="M13 8A5 5 0 1 1 11.4 4.3L13 5.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M13 2.8V5.8H10" stroke-linecap="round" stroke-linejoin="round"/>',
            // Datenbanksicherung / Wartung
            'database' => '<ellipse cx="8" cy="4.2" rx="4.8" ry="1.8"/><path d="M3.2 4.2V8C3.2 9 5.3 9.8 8 9.8C10.7 9.8 12.8 9 12.8 8V4.2M3.2 8V11.8C3.2 12.8 5.3 13.6 8 13.6C10.7 13.6 12.8 12.8 12.8 11.8V8" stroke-linecap="round" stroke-linejoin="round"/>',
            default => '<circle cx="8" cy="8" r="5"/>',
        };

        return '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">'.$paths.'</svg>';
    }
}
