<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'group',
        'label',
        'type',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();

        return $all[$key] ?? $default;
    }

    public static function featureEnabled(string $key, bool $default = true): bool
    {
        return static::getValue($key, $default ? '1' : '0') === '1';
    }

    /**
     * Canonical map of module keys (used by PermissionRegistry) to active boolean status.
     *
     * @return array<string, bool>
     */
    public static function featureFlags(): array
    {
        return [
            'thread_prefixes' => static::featureEnabled('feature_thread_prefixes', false),
            'polls' => static::featureEnabled('feature_polls'),
            'attachments' => true,
            'private_messages' => static::featureEnabled('feature_pm'),
            'thanks' => static::featureEnabled('feature_thanks'),
            'shoutbox' => static::featureEnabled('shoutbox_enabled'),
            'calendar' => static::featureEnabled('feature_calendar'),
            'awards' => static::featureEnabled('feature_awards'),
            'bookmarks' => true,
            'warnings' => static::featureEnabled('feature_warnings'),
            'ratings' => static::featureEnabled('feature_thread_ratings'),
            'members_list' => static::featureEnabled('feature_members_list'),
            'team_page' => static::featureEnabled('feature_team_page'),
            'online_list' => static::featureEnabled('feature_online_list'),
            'stats' => static::featureEnabled('feature_stats'),
            'portal' => static::featureEnabled('feature_portal'),
            'faq' => static::featureEnabled('feature_faq'),
        ];
    }

    /**
     * Strictly internal keys that must NEVER be exposed or modified via generic ACP settings endpoints.
     *
     * @var list<string>
     */
    public const INTERNAL_KEYS = [
        'last_update_check_at',
        'last_update_check_success_at',
        'last_update_check_result',
        'tuf_root_version',
        'tuf_snapshot_version',
        'tuf_targets_version',
        'tuf_timestamp_version',
        'installed_version',
        'installed_at',
        'completed_upgrade_steps',
        'online_record_count',
        'online_record_at',
        'navigation_seeded',
        'custom_pages_seeded',
        'faq_initialized',
        'faq_legacy_pending_import',
    ];

    /**
     * Explicit allowlist of public settings editable per ACP settings section (Phase 1.1).
     *
     * @return list<string>
     */
    /**
     * Resolved postbit display options with safe, migration-compatible defaults.
     *
     * @return array{
     *     show_avatar: bool,
     *     show_rank_title: bool,
     *     show_rank_stars: bool,
     *     show_online_status: bool,
     *     show_awards: bool,
     *     show_profile_fields: bool
     * }
     */
    public static function postbitOptions(): array
    {
        return [
            'show_avatar' => static::featureEnabled('postbit_show_avatar', true),
            'show_rank_title' => static::featureEnabled('postbit_show_rank_title', true),
            'show_rank_stars' => static::featureEnabled('postbit_show_rank_stars', false),
            'show_online_status' => static::featureEnabled('postbit_show_online_status', true),
            'show_awards' => static::featureEnabled('postbit_show_awards', false),
            'show_profile_fields' => static::featureEnabled('postbit_show_profile_fields', true),
        ];
    }

    /**
     * Explicit grouped & ordered display setting sections for /acp/settings/display.
     *
     * @return list<array{id: string, title: string, description: string, keys: list<string>}>
     */
    public static function acpDisplayGroups(): array
    {
        return [
            [
                'id' => 'general_display',
                'title' => 'Allgemeine Darstellung',
                'description' => 'Startseiten-Layout, Datumsdarstellung und Seitengrößen für Themen und Beiträge.',
                'keys' => [
                    'default_board_view_mode',
                    'date_format_style',
                    'threads_per_page',
                    'posts_per_page',
                ],
            ],
            [
                'id' => 'postbit_display',
                'title' => 'Beitragsansicht',
                'description' => 'Steuert die dargestellten Elemente in der Benutzer-Profilspalte neben Beiträgen.',
                'keys' => [
                    'postbit_show_avatar',
                    'postbit_show_rank_title',
                    'postbit_show_rank_stars',
                    'postbit_show_online_status',
                    'postbit_show_awards',
                    'postbit_show_profile_fields',
                ],
            ],
            [
                'id' => 'portal_display',
                'title' => 'Portal',
                'description' => 'Konfiguration der angezeigten Foreninhalte auf der Portalseite.',
                'keys' => [
                    'portal_news_board_id',
                ],
            ],
        ];
    }

    public static function acpEditableKeys(?string $section = null): array
    {
        $map = [
            'general' => [
                'board_title',
                'board_subtitle',
                'board_url',
                'global_announcement',
                'board_offline',
                'board_offline_message',
            ],
            'features' => [
                'feature_faq',
                'feature_portal',
                'shoutbox_enabled',
                'feature_calendar',
                'feature_birthdays',
                'feature_members_list',
                'feature_team_page',
                'feature_online_list',
                'feature_stats',
                'feature_pm',
                'feature_polls',
                'feature_thanks',
                'feature_awards',
                'feature_thread_ratings',
                'feature_thread_prefixes',
                'feature_warnings',
            ],
            'display' => [
                'default_board_view_mode',
                'date_format_style',
                'threads_per_page',
                'posts_per_page',
                'portal_news_board_id',
                'postbit_show_avatar',
                'postbit_show_rank_title',
                'postbit_show_rank_stars',
                'postbit_show_online_status',
                'postbit_show_awards',
                'postbit_show_profile_fields',
            ],
            'attachments' => [
                'max_attachment_kb',
                'allowed_attachment_exts',
            ],
            'security' => [
                'registration_enabled',
                'require_admin_approval',
                'flood_control_seconds',
                'badwords',
                'badword_replacement',
                'warning_mute_points',
                'warning_ban_points',
            ],
        ];

        if ($section !== null) {
            return $map[$section] ?? [];
        }

        return array_values(array_unique(array_merge(...array_values($map))));
    }

    /**
     * @return array<string, array{title: string, groups: array<int, string>}>
     */
    public static function acpSections(): array
    {
        return [
            'general' => [
                'title' => 'Allgemein',
                'groups' => ['general'],
            ],
            'features' => [
                'title' => 'Module',
                'groups' => ['features'],
            ],
            'display' => [
                'title' => 'Anzeigeeinstellungen',
                'groups' => ['display', 'community'],
            ],
            'attachments' => [
                'title' => 'Dateianhänge',
                'groups' => ['attachments'],
            ],
            'security' => [
                'title' => 'Registrierung & Sicherheit',
                'groups' => ['users', 'security'],
            ],
        ];
    }

    public static function ensureFeatureDefaults(): void
    {
        $defaults = [
            // Features
            ['key' => 'feature_faq', 'value' => '1', 'group' => 'features', 'label' => 'Häufig gestellte Fragen und Antworten', 'type' => 'boolean'],
            ['key' => 'feature_portal', 'value' => '1', 'group' => 'features', 'label' => 'Portal', 'type' => 'boolean'],
            ['key' => 'shoutbox_enabled', 'value' => '1', 'group' => 'features', 'label' => 'Shoutbox', 'type' => 'boolean'],
            ['key' => 'feature_calendar', 'value' => '1', 'group' => 'features', 'label' => 'Kalender', 'type' => 'boolean'],
            ['key' => 'feature_birthdays', 'value' => '1', 'group' => 'features', 'label' => 'Geburtstage', 'type' => 'boolean'],
            ['key' => 'feature_members_list', 'value' => '1', 'group' => 'features', 'label' => 'Mitgliederliste', 'type' => 'boolean'],
            ['key' => 'feature_team_page', 'value' => '1', 'group' => 'features', 'label' => 'Team-Seite', 'type' => 'boolean'],
            ['key' => 'feature_online_list', 'value' => '1', 'group' => 'features', 'label' => '„Wer ist online?“', 'type' => 'boolean'],
            ['key' => 'feature_stats', 'value' => '1', 'group' => 'features', 'label' => 'Statistik-Seite', 'type' => 'boolean'],
            ['key' => 'feature_pm', 'value' => '1', 'group' => 'features', 'label' => 'PN-Box (Private Nachrichten)', 'type' => 'boolean'],
            ['key' => 'feature_polls', 'value' => '1', 'group' => 'features', 'label' => 'Umfragen', 'type' => 'boolean'],
            ['key' => 'feature_thanks', 'value' => '1', 'group' => 'features', 'label' => 'Bedankomat', 'type' => 'boolean'],
            ['key' => 'feature_awards', 'value' => '1', 'group' => 'features', 'label' => 'Auszeichnungen', 'type' => 'boolean'],
            ['key' => 'feature_thread_ratings', 'value' => '1', 'group' => 'features', 'label' => 'Themen-Bewertung (1–10)', 'type' => 'boolean'],
            ['key' => 'feature_thread_prefixes', 'value' => '0', 'group' => 'features', 'label' => 'Eigene Themen-Präfixe', 'type' => 'boolean'],
            ['key' => 'feature_warnings', 'value' => '1', 'group' => 'features', 'label' => 'Verwarnungs-System (Gelbe/Rote Karte)', 'type' => 'boolean'],
            ['key' => 'warning_mute_points', 'value' => '5', 'group' => 'security', 'label' => 'Schreibsperre ab aktiven Verwarnungspunkten (0 = deaktiviert)', 'type' => 'integer'],
            ['key' => 'warning_ban_points', 'value' => '10', 'group' => 'security', 'label' => 'Automatische Konto-Sperre ab aktiven Verwarnungspunkten (0 = deaktiviert)', 'type' => 'integer'],
            // Display & Formatting
            ['key' => 'default_board_view_mode', 'value' => 'modern', 'group' => 'display', 'label' => 'Forenansicht auf der Startseite', 'type' => 'string'],
            ['key' => 'date_format_style', 'value' => 'human', 'group' => 'display', 'label' => 'Datumsformat', 'type' => 'string'],
            // Postbit Display Options (Beitragsansicht)
            ['key' => 'postbit_show_avatar', 'value' => '1', 'group' => 'display', 'label' => 'Avatar anzeigen', 'type' => 'boolean'],
            ['key' => 'postbit_show_rank_title', 'value' => '1', 'group' => 'display', 'label' => 'Rangtitel anzeigen (inkl. Team-Badge)', 'type' => 'boolean'],
            ['key' => 'postbit_show_rank_stars', 'value' => '0', 'group' => 'display', 'label' => 'Rangsterne und Ranggrafiken anzeigen', 'type' => 'boolean'],
            ['key' => 'postbit_show_online_status', 'value' => '1', 'group' => 'display', 'label' => 'Online-Status am Avatar anzeigen', 'type' => 'boolean'],
            ['key' => 'postbit_show_awards', 'value' => '0', 'group' => 'display', 'label' => 'Auszeichnungen anzeigen', 'type' => 'boolean'],
            ['key' => 'postbit_show_profile_fields', 'value' => '1', 'group' => 'display', 'label' => 'Profilinformationen anzeigen', 'type' => 'boolean'],
            // Clean labels for existing settings
            ['key' => 'board_url', 'value' => '', 'group' => 'general', 'label' => 'Foren-URL / Domain (z. B. https://deine-domain.de, leer = automatisch)', 'type' => 'url'],
            ['key' => 'board_offline', 'value' => '0', 'group' => 'general', 'label' => 'Wartungsmodus (Forum offline)', 'type' => 'boolean'],
            ['key' => 'registration_enabled', 'value' => '1', 'group' => 'users', 'label' => 'Registrierung', 'type' => 'boolean'],
            ['key' => 'require_admin_approval', 'value' => '0', 'group' => 'users', 'label' => 'Manuelle Account-Freischaltung', 'type' => 'boolean'],
            // Pages (Rules & FAQ)
            ['key' => 'rules_text', 'value' => '', 'group' => 'pages', 'label' => 'Forenregeln (BBCode)', 'type' => 'text'],
            ['key' => 'faq_text', 'value' => '', 'group' => 'pages', 'label' => 'FAQ Inhalt (BBCode)', 'type' => 'text'],
        ];

        $changed = false;

        // Migrate legacy CleanInstallSeeder keys (board_rules -> rules_text, board_faq -> faq_text)
        $legacyMigrations = [
            'board_rules' => ['key' => 'rules_text', 'label' => 'Forenregeln (BBCode)'],
            'board_faq' => ['key' => 'faq_text', 'label' => 'F.A.Q. Inhalt (BBCode)'],
        ];

        foreach ($legacyMigrations as $oldKey => $target) {
            $oldSetting = static::query()->find($oldKey);
            if ($oldSetting === null) {
                continue;
            }

            $newSetting = static::query()->find($target['key']);
            if ($newSetting === null) {
                static::query()->create([
                    'key' => $target['key'],
                    'value' => $oldSetting->value,
                    'group' => 'pages',
                    'label' => $target['label'],
                    'type' => 'text',
                ]);
            } elseif (trim((string) $newSetting->value) === '' && trim((string) $oldSetting->value) !== '') {
                $newSetting->update([
                    'value' => $oldSetting->value,
                    'type' => 'text',
                ]);
            }

            $oldSetting->delete();
            $changed = true;
        }

        // Move any internal TUF/updater keys accidentally stored in 'general' back to 'internal' without touching values
        if (static::query()->whereIn('key', self::INTERNAL_KEYS)->where('group', '!=', 'internal')->update(['group' => 'internal']) > 0) {
            $changed = true;
        }

        // Remove retired modules cleanly from existing installations
        if (static::query()->where('key', 'feature_thread_icons')->delete() > 0) {
            $changed = true;
        }

        // Normalize legacy field types from CleanInstallSeeder ('textarea' -> 'text', 'number' -> 'integer')
        if (static::query()->where('type', 'textarea')->update(['type' => 'text']) > 0) {
            $changed = true;
        }
        if (static::query()->where('type', 'number')->update(['type' => 'integer']) > 0) {
            $changed = true;
        }

        foreach ($defaults as $def) {
            $existing = static::query()->find($def['key']);
            if ($existing === null) {
                static::query()->create($def);
                $changed = true;
            } elseif ($existing->group !== $def['group'] || $existing->label !== $def['label'] || $existing->type !== $def['type']) {
                $existing->update(['group' => $def['group'], 'label' => $def['label'], 'type' => $def['type']]);
                $changed = true;
            }
        }

        if ($changed) {
            Cache::forget('obb.settings');
        }
    }

    public static function setValue(string $key, mixed $value, string $group = 'general', ?string $label = null, string $type = 'string'): void
    {
        $existing = static::query()->find($key);

        static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
                'group' => $existing?->group ?? $group,
                'label' => $label ?? $existing?->label ?? $key,
                'type' => $existing?->type ?? $type,
            ]
        );

        Cache::forget('obb.settings');
    }

    /**
     * @return array<string, string|null>
     */
    public static function allCached(): array
    {
        if (! Schema::hasTable('settings')) {
            return [];
        }

        return Cache::remember('obb.settings', 300, function (): array {
            return static::query()->pluck('value', 'key')->all();
        });
    }
}
