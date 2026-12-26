<?php

namespace Database\Seeders;

use App\Models\Board;
use App\Models\Post;
use App\Models\Rank;
use App\Models\Setting;
use App\Models\Smiley;
use App\Models\Style;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CleanInstallSeeder extends Seeder
{
    /**
     * Seed a clean production AstraBB 1.0.0 installation without demo users or demo spam.
     *
     * @param  array{
     *     board_title?: string,
     *     board_subtitle?: string,
     *     app_url?: string,
     *     admin_name?: string,
     *     admin_email?: string,
     *     admin_password?: string,
     * }  $config
     */
    public function run(array $config = []): void
    {
        $boardTitle = $config['board_title'] ?? 'AstraBB 1.0.0';
        $boardSubtitle = $config['board_subtitle'] ?? 'Community Forum';
        $appUrl = rtrim((string) ($config['app_url'] ?? ''), '/');
        $adminName = $config['admin_name'] ?? 'Admin';
        $adminEmail = $config['admin_email'] ?? 'admin@example.com';
        $adminPassword = $config['admin_password'] ?? 'ChangeMe123!';

        $adminGroup = UserGroup::query()->firstOrCreate(
            ['title' => 'Administratoren'],
            [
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
            ]
        );

        $smodGroup = UserGroup::query()->firstOrCreate(
            ['title' => 'Super-Moderatoren'],
            [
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
            ]
        );

        $modGroup = UserGroup::query()->firstOrCreate(
            ['title' => 'Moderatoren'],
            [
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
            ]
        );

        UserGroup::query()->firstOrCreate(
            ['title' => 'Registrierte Benutzer'],
            [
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
            ]
        );

        UserGroup::query()->firstOrCreate(
            ['title' => 'Gesperrte Benutzer'],
            [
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
            ]
        );

        Style::query()->firstOrCreate(
            ['name' => 'AstraBB V1'],
            [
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
            ]
        );

        if (Rank::query()->count() === 0) {
            Rank::create(['title' => 'Administrator', 'min_posts' => 0, 'stars' => 5, 'user_group_id' => $adminGroup->id]);
            Rank::create(['title' => 'Super-Moderator', 'min_posts' => 0, 'stars' => 4, 'user_group_id' => $smodGroup->id]);
            Rank::create(['title' => 'Moderator', 'min_posts' => 0, 'stars' => 3, 'user_group_id' => $modGroup->id]);
            Rank::create(['title' => 'Neuling', 'min_posts' => 0, 'stars' => 1]);
            Rank::create(['title' => 'Grünschnabel', 'min_posts' => 10, 'stars' => 2]);
            Rank::create(['title' => 'Mitglied', 'min_posts' => 25, 'stars' => 3]);
            Rank::create(['title' => 'Stammgast', 'min_posts' => 100, 'stars' => 4]);
            Rank::create(['title' => 'Foren-Legende', 'min_posts' => 500, 'stars' => 5]);
        }

        if (Smiley::query()->count() === 0) {
            $smilies = [
                ['code' => ':)', 'title' => 'Lächeln', 'fallback_glyph' => '🙂', 'sort_order' => 1],
                ['code' => ':D', 'title' => 'Grinsen', 'fallback_glyph' => '😃', 'sort_order' => 2],
                ['code' => ';)', 'title' => 'Zwinkern', 'fallback_glyph' => '😉', 'sort_order' => 3],
                ['code' => ':(', 'title' => 'Traurig', 'fallback_glyph' => '🙁', 'sort_order' => 4],
                ['code' => ':P', 'title' => 'Zunge', 'fallback_glyph' => '😛', 'sort_order' => 5],
                ['code' => ':o', 'title' => 'Erstaunt', 'fallback_glyph' => '😮', 'sort_order' => 6],
                ['code' => '8)', 'title' => 'Cool', 'fallback_glyph' => '😎', 'sort_order' => 7],
                ['code' => ':/', 'title' => 'Skeptisch', 'fallback_glyph' => '😕', 'sort_order' => 8],
                ['code' => ':mad:', 'title' => 'Wütend', 'fallback_glyph' => '😠', 'sort_order' => 9],
                ['code' => ':rolleyes:', 'title' => 'Augenrollen', 'fallback_glyph' => '🙄', 'sort_order' => 10],
            ];
            foreach ($smilies as $smiley) {
                Smiley::create($smiley);
            }
        }

        Setting::setValue('board_title', $boardTitle, 'general', 'Name des Forums', 'string');
        Setting::setValue('board_subtitle', $boardSubtitle, 'general', 'Untertitel im Header', 'string');
        Setting::setValue('board_url', $appUrl, 'general', 'Foren-URL / Domain (z. B. https://deine-domain.de, leer = automatisch)', 'url');
        Setting::setValue('global_announcement', '', 'general', 'Globale Ankündigung (BBCode)', 'text');
        Setting::setValue('board_offline', '0', 'general', 'Wartungsmodus (Forum offline)', 'boolean');
        Setting::setValue('board_offline_message', 'Das Forum befindet sich derzeit im Wartungsmodus.', 'general', 'Wartungsmeldung', 'text');
        Setting::setValue('posts_per_page', '15', 'display', 'Beiträge pro Seite', 'integer');
        Setting::setValue('threads_per_page', '20', 'display', 'Themen pro Seite', 'integer');
        Setting::setValue('portal_news_board_id', '', 'display', 'Portal News-Forum (ID)', 'integer');
        Setting::setValue('max_attachment_kb', '4096', 'attachments', 'Max. Dateianhang-Größe (KB)', 'integer');
        Setting::setValue('allowed_attachment_exts', 'jpg,jpeg,png,gif,webp,zip,pdf,txt', 'attachments', 'Erlaubte Anhang-Endungen', 'string');
        Setting::setValue('registration_enabled', '1', 'users', 'Registrierung', 'boolean');
        Setting::setValue('require_admin_approval', '0', 'users', 'Manuelle Account-Freischaltung', 'boolean');
        Setting::setValue('flood_control_seconds', '15', 'security', 'Flood-Control Sperre (Sekunden)', 'integer');
        Setting::setValue('badwords', '', 'security', 'Zensierte Wörter (kommagetrennt)', 'text');
        Setting::setValue('badword_replacement', '***', 'security', 'Ersetzung für zensierte Wörter', 'string');
        Setting::setValue('online_record_count', '1', 'internal', 'Besucherrekord', 'integer');
        Setting::setValue('online_record_at', now()->format('d.m.Y H:i'), 'internal', 'Besucherrekord Datum', 'string');
        Setting::setValue(
            'rules_text',
            "[b]1. Umgangston[/b]\nBitte behandelt alle Mitglieder respektvoll und sachlich.\n\n[b]2. Themen & Beiträge[/b]\nWählt aussagekräftige Titel und nutzt vor dem Erstellen neuer Themen die Suchfunktion.\n\n[b]3. Rechtliches[/b]\nKeine urheberrechtlich geschützten Inhalte oder Werbung ohne Genehmigung.",
            'pages',
            'Forenregeln (BBCode)',
            'text'
        );
        Setting::setValue(
            'faq_text',
            "[b]Wie erstelle ich ein neues Thema?[/b]\nÖffne ein Forum und klicke oben rechts auf [i]Neues Thema[/i].\n\n[b]Wie verwende ich BBCode?[/b]\nNutze die Buttons über dem Textfeld für [b]Fett[/b], [i]Kursiv[/i], Zitate, Bilder und Dateianhänge.",
            'pages',
            'F.A.Q. Inhalt (BBCode)',
            'text'
        );
        Setting::ensureFeatureDefaults();
        \App\Support\FaqManager::ensureInitialized();

        $admin = User::query()->firstOrCreate(
            ['email' => $adminEmail],
            [
                'user_group_id' => $adminGroup->id,
                'style_id' => null,
                'name' => $adminName,
                'password' => Hash::make($adminPassword),
                'rank_title' => 'Administrator',
                'rank_stars' => 5,
                'is_approved' => true,
                'last_activity_at' => now(),
                'last_visit_at' => now(),
            ]
        );

        if (Board::query()->count() === 0) {
            $category = Board::create([
                'title' => 'Allgemeines',
                'description' => 'Neuigkeiten und allgemeine Diskussionen',
                'is_category' => true,
                'sort_order' => 1,
            ]);

            $board = Board::create([
                'parent_id' => $category->id,
                'title' => 'Willkommen & Neuigkeiten',
                'description' => 'Ankündigungen, Infos zum Forum und erste Beiträge.',
                'is_category' => false,
                'sort_order' => 1,
                'allow_attachments' => true,
            ]);

            Setting::setValue('portal_news_board_id', (string) $board->id, 'display', 'Portal News-Forum (ID)', 'integer');

            $thread = Thread::create([
                'board_id' => $board->id,
                'user_id' => $admin->id,
                'title' => 'Willkommen im neuen '.$boardTitle.'!',
                'is_pinned' => true,
                'last_post_at' => now(),
            ]);

            Post::create([
                'thread_id' => $thread->id,
                'user_id' => $admin->id,
                'title' => $thread->title,
                'body' => "Herzlich willkommen im neuen [b]{$boardTitle}[/b]! :)\n\nDie Installation war erfolgreich. Im [b]Admin Control Panel (ACP)[/b] kannst du ab sofort Foren anlegen, Styles anpassen, Module aktivieren oder deaktivieren und die Forenregeln bearbeiten.",
            ]);

            $thread->recalculateStats();
            $board->recalculateStats();
            $admin->update(['posts_count' => $admin->posts()->count()]);
        }
    }
}
