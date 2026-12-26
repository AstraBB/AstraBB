<?php

namespace Database\Seeders;

use App\Models\Board;
use App\Models\CalendarEvent;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\PrivateMessage;
use App\Models\Rank;
use App\Models\Setting;
use App\Models\ShoutboxMessage;
use App\Models\Smiley;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminGroup = UserGroup::create([
            'title' => 'Administratoren',
            'badge_color' => '#dc2626',
            'badge_color_dark' => '#f87171',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_edit_own_posts' => true,
            'can_delete_own_posts' => true,
            'can_upload_attachments' => true,
            'can_use_pm' => true,
            'can_vote_polls' => true,
            'can_moderate' => true,
            'can_access_acp' => true,
            'is_team' => true,
            'sort_order' => 1,
        ]);

        $smodGroup = UserGroup::create([
            'title' => 'Super-Moderatoren',
            'badge_color' => '#16a34a',
            'badge_color_dark' => '#4ade80',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_edit_own_posts' => true,
            'can_delete_own_posts' => true,
            'can_upload_attachments' => true,
            'can_use_pm' => true,
            'can_vote_polls' => true,
            'can_moderate' => true,
            'can_access_acp' => false,
            'is_team' => true,
            'sort_order' => 2,
        ]);

        $modGroup = UserGroup::create([
            'title' => 'Moderatoren',
            'badge_color' => '#2563eb',
            'badge_color_dark' => '#60a5fa',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_edit_own_posts' => true,
            'can_delete_own_posts' => false,
            'can_upload_attachments' => true,
            'can_use_pm' => true,
            'can_vote_polls' => true,
            'can_moderate' => true,
            'can_access_acp' => false,
            'is_team' => true,
            'sort_order' => 3,
        ]);

        $memberGroup = UserGroup::create([
            'title' => 'Registrierte Benutzer',
            'badge_color' => '#000000',
            'can_view_board' => true,
            'can_start_thread' => true,
            'can_reply' => true,
            'can_edit_own_posts' => true,
            'can_delete_own_posts' => false,
            'can_upload_attachments' => true,
            'can_use_pm' => true,
            'can_vote_polls' => true,
            'can_moderate' => false,
            'can_access_acp' => false,
            'is_team' => false,
            'sort_order' => 4,
        ]);

        UserGroup::create([
            'title' => 'Gesperrte Benutzer',
            'badge_color' => '#777777',
            'can_view_board' => false,
            'can_start_thread' => false,
            'can_reply' => false,
            'can_edit_own_posts' => false,
            'can_delete_own_posts' => false,
            'can_upload_attachments' => false,
            'can_use_pm' => false,
            'can_vote_polls' => false,
            'can_moderate' => false,
            'can_access_acp' => false,
            'is_team' => false,
            'sort_order' => 5,
        ]);

        $classicOrange = Style::create([
            'name' => 'AstraBB Classic Orange',
            'is_default' => false,
            'is_active' => true,
            'logo_path' => 'images/logo.png',
            'icon_pack_dir' => 'images/icons/default',
            'css_vars' => [
                'template_pack' => 'classic-orange',
                'page_bg' => '#cdcdcd',
                'content_bg' => '#ffffff',
                'text_color' => '#000000',
                'link_color' => '#000000',
                'link_hover' => '#b45309',
                'border_outer' => '#333333',
                'border_inner' => '#666666',
                'tabletitle_from' => '#fbd098',
                'tabletitle_mid' => '#fabf79',
                'tabletitle_to' => '#f3b16c',
                'tabletitle_text' => '#000000',
                'tablecat_from' => '#b4b4b4',
                'tablecat_to' => '#ababab',
                'tablecat_text' => '#000000',
                'tablea_bg' => '#f3f3f3',
                'tableb_bg' => '#e8e8e8',
                'header_from' => '#e2e2e2',
                'header_to' => '#dedede',
            ],
        ]);

        Style::create([
            'name' => 'AstraBB V1',
            'is_default' => true,
            'is_active' => true,
            'logo_path' => 'images/astrabb-logo.png',
            'icon_pack_dir' => 'images/icons/default',
            'css_vars' => [
                'template_pack' => 'astra-v1',
                'shell_max_width' => '1266px',
                'content_max_width' => '100%',
                'page_bg' => '#f8fafd',
                'content_bg' => '#ffffff',
                'surface_bg' => '#f8fafd',
                'text_color' => '#061b31',
                'link_color' => '#00a6f4',
                'link_hover' => '#0084d1',
                'border_outer' => '#e5edf5',
                'border_inner' => '#edf2f7',
                'tabletitle_from' => '#f8fafd',
                'tabletitle_mid' => '#f8fafd',
                'tabletitle_to' => '#f8fafd',
                'tabletitle_text' => '#061b31',
                'tablecat_from' => '#f0f9ff',
                'tablecat_to' => '#f0f9ff',
                'tablecat_text' => '#00a6f4',
                'tablea_bg' => '#ffffff',
                'tableb_bg' => '#f8fafd',
                'header_from' => '#ffffff',
                'header_to' => '#ffffff',
                'btn_from' => '#00a6f4',
                'btn_mid' => '#00a6f4',
                'btn_to' => '#00a6f4',
                'btn_text' => '#ffffff',
                'btn_border' => '#00a6f4',
                'btn_highlight' => 'transparent',
                'input_bg' => '#ffffff',
                'input_text' => '#061b31',
            ],
            'custom_css' => null,
        ]);

        Style::create([
            'name' => 'AstraBB Atelier',
            'is_default' => false,
            'is_active' => true,
            'logo_path' => null,
            'icon_pack_dir' => 'images/icons/default',
            'css_vars' => [
                'template_pack' => 'atelier',
                'shell_max_width' => '1140px',
                'content_max_width' => '100%',
                'page_bg' => '#F4F1EA',
                'content_bg' => '#FCFBF8',
                'surface_bg' => '#EFECE3',
                'text_color' => '#171614',
                'link_color' => '#C84B31',
                'link_hover' => '#A83B24',
                'border_outer' => '#E2DDD3',
                'border_inner' => '#E2DDD3',
                'tabletitle_from' => '#EFECE3',
                'tabletitle_mid' => '#EFECE3',
                'tabletitle_to' => '#EFECE3',
                'tabletitle_text' => '#171614',
                'tablecat_from' => '#FBF0EC',
                'tablecat_to' => '#FBF0EC',
                'tablecat_text' => '#C84B31',
                'tablea_bg' => '#FCFBF8',
                'tableb_bg' => '#F7F4ED',
                'header_from' => '#FCFBF8',
                'header_to' => '#FCFBF8',
                'btn_from' => '#C84B31',
                'btn_mid' => '#C84B31',
                'btn_to' => '#C84B31',
                'btn_text' => '#FCFBF8',
                'btn_border' => '#C84B31',
                'btn_highlight' => 'transparent',
                'input_bg' => '#FCFBF8',
                'input_text' => '#171614',
            ],
            'custom_css' => null,
        ]);

        Style::create([
            'name' => 'AstraBB Nova',
            'is_default' => false,
            'is_active' => true,
            'logo_path' => null,
            'icon_pack_dir' => 'images/icons/default',
            'css_vars' => [
                'template_pack' => 'nova',
                'shell_max_width' => '1260px',
                'content_max_width' => '100%',
                'page_bg' => '#D8EEEF',
                'content_bg' => '#F5FCFC',
                'surface_bg' => '#C7E3E6',
                'text_color' => '#141D22',
                'link_color' => '#141D22',
                'link_hover' => '#1D6E6B',
                'border_outer' => '#A9C9CE',
                'border_inner' => '#A9C9CE',
                'tabletitle_from' => '#C7E3E6',
                'tabletitle_mid' => '#C7E3E6',
                'tabletitle_to' => '#C7E3E6',
                'tabletitle_text' => '#141D22',
                'tablecat_from' => '#141D22',
                'tablecat_to' => '#141D22',
                'tablecat_text' => '#F6ED1C',
                'tablea_bg' => '#F5FCFC',
                'tableb_bg' => '#E8F6F7',
                'header_from' => '#141D22',
                'header_to' => '#141D22',
                'btn_from' => '#141D22',
                'btn_mid' => '#141D22',
                'btn_to' => '#141D22',
                'btn_text' => '#F5FCFC',
                'btn_border' => '#141D22',
                'btn_highlight' => 'transparent',
                'input_bg' => '#F5FCFC',
                'input_text' => '#141D22',
            ],
            'custom_css' => null,
        ]);

        Rank::create(['title' => 'Administrator', 'min_posts' => 0, 'stars' => 5, 'user_group_id' => $adminGroup->id]);
        Rank::create(['title' => 'Super-Moderator', 'min_posts' => 0, 'stars' => 4, 'user_group_id' => $smodGroup->id]);
        Rank::create(['title' => 'Moderator', 'min_posts' => 0, 'stars' => 3, 'user_group_id' => $modGroup->id]);
        Rank::create(['title' => 'Neuling', 'min_posts' => 0, 'stars' => 1]);
        Rank::create(['title' => 'Grünschnabel', 'min_posts' => 10, 'stars' => 2]);
        Rank::create(['title' => 'Mitglied', 'min_posts' => 25, 'stars' => 3]);
        Rank::create(['title' => 'Stammgast', 'min_posts' => 100, 'stars' => 4]);
        Rank::create(['title' => 'Foren-Legende', 'min_posts' => 500, 'stars' => 5]);

        $smilies = [
            ['code' => ':)', 'title' => 'Lächeln', 'fallback_glyph' => '🙂', 'sort_order' => 1],
            ['code' => ':D', 'title' => 'Grinsen', 'fallback_glyph' => '😃', 'sort_order' => 2],
            ['code' => ';)', 'title' => 'Zwinkern', 'fallback_glyph' => '😉', 'sort_order' => 3],
            ['code' => ':(', 'title' => 'Traurig', 'fallback_glyph' => '🙁', 'sort_order' => 4],
            ['code' => ':P', 'title' => 'Zunge', 'fallback_glyph' => '😛', 'sort_order' => 5],
            ['code' => ':o', 'title' => 'Erstaunt', 'fallback_glyph' => '😮', 'sort_order' => 6],
            ['code' => '8)', 'title' => 'Cool', 'fallback_glyph' => '😎', 'sort_order' => 7],
            ['code' => ':/', 'title' => 'Skeptisch', 'fallback_glyph' => '😕', 'sort_order' => 8],
            ['code' => '^^', 'title' => 'Freudig', 'fallback_glyph' => '😊', 'sort_order' => 9],
            ['code' => ':thumbsup:', 'title' => 'Daumen hoch', 'fallback_glyph' => '👍', 'sort_order' => 10],
        ];
        foreach ($smilies as $smiley) {
            Smiley::create($smiley);
        }

        $settings = [
            ['key' => 'board_title', 'value' => 'AstraBB 1.0.0', 'group' => 'general', 'label' => 'Titel des Forums', 'type' => 'string'],
            ['key' => 'board_subtitle', 'value' => 'Fan-Projekt • The full power of PHP & Laravel', 'group' => 'general', 'label' => 'Untertitel', 'type' => 'string'],
            ['key' => 'board_url', 'value' => '', 'group' => 'general', 'label' => 'Foren-URL / Domain (z. B. https://deine-domain.de, leer = automatisch)', 'type' => 'url'],
            ['key' => 'board_offline', 'value' => '0', 'group' => 'general', 'label' => 'Wartungsmodus (Forum offline)', 'type' => 'boolean'],
            ['key' => 'board_offline_message', 'value' => 'Das Forum befindet sich derzeit im Wartungsmodus. Bitte versuche es später erneut.', 'group' => 'general', 'label' => 'Wartungsmeldung', 'type' => 'text'],
            ['key' => 'registration_enabled', 'value' => '1', 'group' => 'users', 'label' => 'Registrierung', 'type' => 'boolean'],
            ['key' => 'require_admin_approval', 'value' => '0', 'group' => 'users', 'label' => 'Manuelle Account-Freischaltung', 'type' => 'boolean'],
            ['key' => 'flood_control_seconds', 'value' => '15', 'group' => 'security', 'label' => 'Flood-Control (Sekunden zwischen zwei Beiträgen)', 'type' => 'integer'],
            ['key' => 'badwords', 'value' => '', 'group' => 'security', 'label' => 'Wortzensur / Badwords (kommagetrennt oder je Zeile)', 'type' => 'text'],
            ['key' => 'badword_replacement', 'value' => '***', 'group' => 'security', 'label' => 'Ersatztext für zensierte Wörter', 'type' => 'string'],
            ['key' => 'global_announcement', 'value' => '', 'group' => 'general', 'label' => 'Globale Ankündigungsbox (BBCode, leer = aus)', 'type' => 'text'],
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
            ['key' => 'feature_thread_ratings', 'value' => '1', 'group' => 'features', 'label' => 'Themen-Bewertung (1–10)', 'type' => 'boolean'],
            ['key' => 'feature_thread_prefixes', 'value' => '0', 'group' => 'features', 'label' => 'Eigene Themen-Präfixe', 'type' => 'boolean'],
            ['key' => 'portal_news_board_id', 'value' => '2', 'group' => 'community', 'label' => 'Forum-ID für Portal-News', 'type' => 'integer'],
            ['key' => 'threads_per_page', 'value' => '20', 'group' => 'display', 'label' => 'Themen pro Seite', 'type' => 'integer'],
            ['key' => 'posts_per_page', 'value' => '15', 'group' => 'display', 'label' => 'Beiträge pro Seite', 'type' => 'integer'],
            ['key' => 'max_attachment_kb', 'value' => '4096', 'group' => 'attachments', 'label' => 'Max. Dateianhang-Größe (KB)', 'type' => 'integer'],
            ['key' => 'allowed_attachment_exts', 'value' => 'jpg,jpeg,png,gif,webp,zip,pdf,txt', 'group' => 'attachments', 'label' => 'Erlaubte Dateiendungen (kommagetrennt)', 'type' => 'string'],
            ['key' => 'rules_text', 'value' => "[b]Forenregeln – AstraBB 1.0.0[/b]\n\n1. Respektvoller Umgang miteinander.\n2. Keine Beleidigungen, kein Spam und keine Doppelposts.\n3. Vor dem Erstellen eines Themas bitte die [b]Suchfunktion[/b] nutzen.\n4. Aussagekräftige Betreffzeilen verwenden.", 'group' => 'pages', 'label' => 'Forenregeln (BBCode)', 'type' => 'text'],
            ['key' => 'faq_text', 'value' => "[b]Häufig gestellte Fragen (F.A.Q.)[/b]\n\n[b]Wie formatiere ich Beiträge?[/b]\nDu kannst klassisches BBCode wie [code][b]fett[/b], [i]kursiv[/i], [quote]Zitat[/quote], [url=https://example.com]Link[/url][/code] nutzen.\n\n[b]Wie ändere ich mein Design oder meine Signatur?[/b]\nKlicke oben auf [b]Profil (User-CP)[/b], dort kannst du Signatur, Avatar, Profilfelder und das Farbschema anpassen.\n\n[b]Wie tausche ich die Icons gegen eigene Grafiken aus?[/b]\nEigene Grafiken können in [b]public/images/[/b] abgelegt und im ACP unter [b]Styles & Grafiken[/b] sowie [b]Smilies[/b] eingebunden werden.", 'group' => 'pages', 'label' => 'F.A.Q.-Inhalt (BBCode)', 'type' => 'text'],
        ];
        foreach ($settings as $setting) {
            Setting::create($setting);
        }

        $admin = User::create([
            'user_group_id' => $adminGroup->id,
            'style_id' => $classicOrange->id,
            'name' => 'Admin',
            'email' => 'admin@obb-fanprojekt.local',
            'password' => Hash::make('password'),
            'rank_title' => 'Administrator',
            'rank_stars' => 5,
            'location' => 'NRW',
            'homepage' => 'https://laravel.com',
            'icq' => '123-456-789',
            'signature' => "[center][color=green]Ein kluger Mann[/color] widerspricht [color=red]keiner[/color] Frau. Er wartet, bis [color=green]sie[/color] es [color=red]selbst[/color] tut.\n\n[b]... beim AstraBB 1.0.0 konnte man noch selber schrauben![/b][/center]",
            'posts_count' => 2,
            'is_admin' => true,
            'last_activity_at' => now(),
            'last_visit_at' => now()->subHours(3),
            'last_location' => 'In der Foren-Übersicht',
        ]);

        $mod = User::create([
            'user_group_id' => $smodGroup->id,
            'style_id' => $classicOrange->id,
            'name' => 'ModMax',
            'email' => 'mod@obb-fanprojekt.local',
            'password' => Hash::make('password'),
            'rank_title' => 'Super-Moderator',
            'rank_stars' => 4,
            'location' => 'Hamburg',
            'signature' => '[i]Ordnung muss sein im Board ;)[/i]',
            'posts_count' => 1,
            'is_admin' => false,
            'last_activity_at' => now()->subMinutes(4),
            'last_visit_at' => now()->subDay(),
            'last_location' => 'Liest Thema: Willkommen im neuen AstraBB 1.0.0 Fan-Projekt!',
        ]);

        $member = User::create([
            'user_group_id' => $memberGroup->id,
            'style_id' => $classicOrange->id,
            'name' => 'RetroFan',
            'email' => 'retro@obb-fanprojekt.local',
            'password' => Hash::make('password'),
            'rank_title' => 'Stammgast',
            'rank_stars' => 3,
            'location' => 'Berlin',
            'signature' => '[i]AstraBB 1.0.0 – The full power of PHP & Laravel[/i]',
            'posts_count' => 1,
            'is_admin' => false,
            'last_activity_at' => now()->subMinutes(8),
            'last_visit_at' => now()->subDays(2),
            'last_location' => 'In der Mitgliederliste',
        ]);

        $catGeneral = Board::create([
            'title' => 'Allgemeines',
            'is_category' => true,
            'sort_order' => 1,
        ]);

        $boardNews = Board::create([
            'parent_id' => $catGeneral->id,
            'title' => 'News & Ankündigungen',
            'description' => 'Hier kommen alle Neuigkeiten zum AstraBB 1.0.0 Fan-Projekt rein.',
            'sort_order' => 1,
        ]);

        $boardHelp = Board::create([
            'parent_id' => $catGeneral->id,
            'title' => 'Hilfe zur Forensoftware',
            'description' => 'Fragen zur Bedienung, BBCode, Profilen, Umfragen und Einstellungen.',
            'sort_order' => 2,
        ]);

        Board::create([
            'parent_id' => $boardHelp->id,
            'title' => 'AstraBB 2.3 Doku',
            'description' => 'Anleitungen und Tipps',
            'sort_order' => 1,
        ]);

        $catCommunity = Board::create([
            'title' => 'Hacks, Styles & Archiv',
            'description' => 'Erweiterungen, eigene Grafiken und ältere Themen.',
            'is_category' => true,
            'sort_order' => 2,
        ]);

        $boardStyles = Board::create([
            'parent_id' => $catCommunity->id,
            'title' => 'Styles & Grafiken',
            'description' => 'Eigene Buttons, Ordner-Icons, Smilies und Farbschemata.',
            'sort_order' => 1,
        ]);

        Board::create([
            'parent_id' => $catCommunity->id,
            'title' => 'Archiv (Geschlossen)',
            'description' => 'Nur lesbar – neue Themen können hier nicht erstellt werden.',
            'is_closed' => true,
            'sort_order' => 2,
        ]);

        Board::create([
            'parent_id' => $catCommunity->id,
            'title' => 'Laravel Dokumentation',
            'description' => 'Offizielle Laravel-Dokumentation (externer Link).',
            'external_url' => 'https://laravel.com/docs',
            'sort_order' => 3,
        ]);

        $thread1 = Thread::create([
            'board_id' => $boardNews->id,
            'user_id' => $admin->id,
            'title' => 'Willkommen im neuen AstraBB 1.0.0 Fan-Projekt!',
            'prefix' => 'Ankündigung',
            'is_pinned' => true,
            'is_announcement' => true,
            'views_count' => 142,
            'replies_count' => 2,
            'last_post_at' => now()->subMinutes(10),
        ]);

        $post1 = Post::create([
            'thread_id' => $thread1->id,
            'user_id' => $admin->id,
            'title' => 'Willkommen im neuen AstraBB 1.0.0 Fan-Projekt!',
            'body' => "Hallo @all,\n\nwillkommen im kompletten Nachbau des legendären [b]AstraBB 1.0.0[/b] auf Basis von Laravel & Tailwind CSS! :)\n\n[quote=Features]Klassisches Tabellen-Design, orange-goldene tabletitle-Balken, tablea/tableb-Zeilen, BBCode-Parser, Smilies, Umfragen, Dateianhänge, PN-Box, User-CP, Moderation und ein vollständiges ACP.[/quote]\n\nViel Spaß beim Ausprobieren:\n[code]php artisan serve[/code]\n\nGruß\nAdmin :D",
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);

        $post2 = Post::create([
            'thread_id' => $thread1->id,
            'user_id' => $member->id,
            'title' => 'RE: Willkommen im neuen AstraBB 1.0.0 Fan-Projekt!',
            'body' => 'Mega stark! [b]Genau so[/b] sah das damals aus – die schmalen Rahmen und die Farbverläufe treffen direkt ins Nostalgie-Herz. :thumbsup:',
            'created_at' => now()->subMinutes(25),
            'updated_at' => now()->subMinutes(25),
        ]);

        $post3 = Post::create([
            'thread_id' => $thread1->id,
            'user_id' => $mod->id,
            'title' => 'RE: Willkommen im neuen AstraBB 1.0.0 Fan-Projekt!',
            'body' => 'Stimmt oben direkt mal bei der Umfrage ab, welches Farbschema euch am besten gefällt! ;)',
            'created_at' => now()->subMinutes(10),
            'updated_at' => now()->subMinutes(10),
        ]);

        $thread1->update(['last_post_id' => $post3->id]);
        $boardNews->update(['threads_count' => 1, 'posts_count' => 3, 'last_post_id' => $post3->id]);

        $poll = Poll::create([
            'thread_id' => $thread1->id,
            'question' => 'Welcher klassische AstraBB 1.0.0 Style gefällt dir am besten?',
            'is_multiple' => false,
        ]);
        PollOption::create(['poll_id' => $poll->id, 'label' => 'Classic Orange (Standard)', 'votes_count' => 8, 'sort_order' => 1]);
        PollOption::create(['poll_id' => $poll->id, 'label' => 'Classic Blue', 'votes_count' => 5, 'sort_order' => 2]);
        PollOption::create(['poll_id' => $poll->id, 'label' => 'Dark Retro', 'votes_count' => 3, 'sort_order' => 3]);

        $thread2 = Thread::create([
            'board_id' => $boardStyles->id,
            'user_id' => $admin->id,
            'title' => 'Eigene Grafiken & Icons einbinden',
            'prefix' => 'Info',
            'views_count' => 38,
            'replies_count' => 0,
            'last_post_at' => now()->subHour(),
        ]);

        $post4 = Post::create([
            'thread_id' => $thread2->id,
            'user_id' => $admin->id,
            'title' => 'Eigene Grafiken & Icons einbinden',
            'body' => "Alle Platzhalter-Icons (Ordner, Status-Lämpchen, Logo, Smilies, Ranggrafiken) können später einfach in [b]public/images/[/b] abgelegt und im [b]ACP -> Styles & Grafiken[/b] oder [b]ACP -> Smilies[/b] zugewiesen werden! :)\n\n[list]\n[*]Header-Logo: [code]public/images/logo.png[/code]\n[*]Ordner-Icons: [code]public/images/icons/default/board_new.png[/code], [code]board_old.png[/code], [code]board_closed.png[/code], [code]board_link.png[/code]\n[*]Smilies: [code]public/images/smilies/...[/code]\n[/list]",
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);

        $thread2->update(['last_post_id' => $post4->id]);
        $boardStyles->update(['threads_count' => 1, 'posts_count' => 1, 'last_post_id' => $post4->id]);

        PrivateMessage::create([
            'sender_id' => $mod->id,
            'recipient_id' => $admin->id,
            'subject' => 'Willkommen in der PN-Box!',
            'body' => "Hey Admin,\n\ndie klassische [b]PN-Box[/b] ist jetzt einsatzbereit! Du kannst Nachrichten lesen, beantworten, zitieren und löschen. :)\n\nViele Grüße\nModMax",
            'is_read' => false,
        ]);

        ShoutboxMessage::create([
            'user_id' => $admin->id,
            'body' => 'Willkommen in der AstraBB 1.0.0 Shoutbox! :)',
        ]);
        ShoutboxMessage::create([
            'user_id' => $member->id,
            'body' => 'Endlich wieder echtes 2005er-Forenfeeling! :D',
        ]);

        CalendarEvent::create([
            'user_id' => $admin->id,
            'title' => 'AstraBB 1.0.0 Fan-Projekt Release-Treffen',
            'description' => 'Gemeinsames Testen neuer Styles, Icons und Features im Forum.',
            'event_date' => now()->addDays(5)->toDateString(),
            'is_public' => true,
        ]);

        (new \App\Awards\AwardService)->seedDefaultAwardsOnce();
    }
}
