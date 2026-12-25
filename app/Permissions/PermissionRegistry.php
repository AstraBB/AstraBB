<?php

namespace App\Permissions;

/**
 * Central, single-source-of-truth registry of all implemented AstraBB permissions & numeric group limits.
 * Only actually implemented features are registered here (no dead toggles in ACP).
 */
class PermissionRegistry
{
    /**
     * Ordered ACP permission sections.
     *
     * @return array<string, array{label: string, description: string}>
     */
    public static function sections(): array
    {
        return [
            'general' => ['label' => 'Allgemein & Zugriff', 'description' => 'Grundlegender Forumzugang, Sichtbarkeit, Suche und öffentliche Listen'],
            'threads' => ['label' => 'Themen & Beiträge', 'description' => 'Erstellen, Bearbeiten, Präfixe, Umfragen, Erwähnungen und Inhalte'],
            'attachments' => ['label' => 'Anhänge', 'description' => 'Hochladen, Herunterladen, Bildvorschau und Entfernen eigener Anhänge'],
            'profile' => ['label' => 'Profil & Konto', 'description' => 'Avatar, Titelbild, Signatur und Benutzertitel im eigenen Profil'],
            'pm' => ['label' => 'Private Nachrichten', 'description' => 'Zugriff auf die PN-Box sowie Senden, Empfangen und Antworten'],
            'moderation' => ['label' => 'Moderation', 'description' => 'Einzelrechte für Themen-, Beitrags-, Benutzer- und Meldungsmoderation'],
            'admin' => ['label' => 'Administration (ACP)', 'description' => 'Granulare Zugriffs- und Verwaltungsrechte im Admin Control Panel'],
            'modules' => ['label' => 'Module', 'description' => 'Rechte für installierte Module (Bedankomat, Shoutbox, Kalender, Auszeichnungen, Lesezeichen)'],
        ];
    }

    /**
     * All implemented boolean permissions.
     *
     * @return array<string, array{
     *     label: string,
     *     description: string,
     *     section: string,
     *     scope: 'global'|'board'|'module',
     *     module?: string|null,
     *     requires?: list<string>,
     *     sensitive?: bool
     * }>
     */
    public static function all(): array
    {
        return [
            // --- Allgemein & Zugriff ---
            'general.enter_forum' => [
                'label' => 'Forum betreten',
                'description' => 'Darf das Forum grundsätzlich aufrufen.',
                'section' => 'general',
                'scope' => 'global',
            ],
            'board.view' => [
                'label' => 'Foren sehen',
                'description' => 'Kategorien und Foren in der Übersicht sehen (getrennt vom Lesen von Themen).',
                'section' => 'general',
                'scope' => 'board',
                'requires' => ['general.enter_forum'],
            ],
            'board.read_threads' => [
                'label' => 'Themen lesen',
                'description' => 'Themen, Beiträge, Vorschauen und letzte Beiträge eines Forums lesen.',
                'section' => 'general',
                'scope' => 'board',
                'requires' => ['general.enter_forum', 'board.view'],
            ],
            'general.search' => [
                'label' => 'Suche verwenden',
                'description' => 'Globale und lokale Forensuche nutzen (Ergebnisse bleiben auf lesbare Foren begrenzt).',
                'section' => 'general',
                'scope' => 'global',
                'requires' => ['general.enter_forum'],
            ],
            'general.view_members' => [
                'label' => 'Mitgliederliste sehen',
                'description' => 'Öffentliche Mitgliederliste aufrufen.',
                'section' => 'general',
                'scope' => 'global',
                'requires' => ['general.enter_forum'],
            ],
            'general.view_profiles' => [
                'label' => 'Benutzerprofile sehen',
                'description' => 'Öffentliche Profile anderer Mitglieder aufrufen.',
                'section' => 'general',
                'scope' => 'global',
                'requires' => ['general.enter_forum'],
            ],
            'general.view_team' => [
                'label' => 'Teamseite sehen',
                'description' => 'Öffentliche Forenteam-Übersicht aufrufen.',
                'section' => 'general',
                'scope' => 'global',
                'requires' => ['general.enter_forum'],
            ],
            'general.bypass_maintenance' => [
                'label' => 'Wartungsmodus betreten',
                'description' => 'Darf das Forum auch bei aktivem Wartungsmodus aufrufen.',
                'section' => 'general',
                'scope' => 'global',
            ],

            // --- Themen & Beiträge ---
            'thread.create' => [
                'label' => 'Themen starten',
                'description' => 'Neue Themen in berechtigten Foren eröffnen.',
                'section' => 'threads',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'post.reply' => [
                'label' => 'Antworten',
                'description' => 'Antworten in offenen, berechtigten Themen verfassen.',
                'section' => 'threads',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'post.edit_own' => [
                'label' => 'Eigene Beiträge bearbeiten',
                'description' => 'Eigene Beiträge nachträglich ändern (innerhalb optionaler Zeitlimits).',
                'section' => 'threads',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'post.delete_own' => [
                'label' => 'Eigene Beiträge löschen',
                'description' => 'Eigene Beiträge nach bestehender Löschlogik entfernen.',
                'section' => 'threads',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'thread.rename_own' => [
                'label' => 'Eigene Themen umbenennen',
                'description' => 'Titel eigener Themen nachträglich ändern.',
                'section' => 'threads',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'thread.delete_own' => [
                'label' => 'Eigene Themen löschen',
                'description' => 'Eigene Themen nach Bestätigung entfernen (sofern keine fremden Antworten vorliegen).',
                'section' => 'threads',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'thread.close_own' => [
                'label' => 'Eigene Themen schließen & öffnen',
                'description' => 'Eigene Themen selbst schließen oder wieder öffnen.',
                'section' => 'threads',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'thread.use_prefixes' => [
                'label' => 'Themenpräfixe verwenden',
                'description' => 'Für das jeweilige Forum zugelassene Präfixe beim Erstellen/Bearbeiten auswählen.',
                'section' => 'threads',
                'scope' => 'board',
                'module' => 'thread_prefixes',
                'requires' => ['thread.create'],
            ],
            'poll.create' => [
                'label' => 'Umfragen erstellen',
                'description' => 'Beim Erstellen eines Themas eine Abstimmung anlegen.',
                'section' => 'threads',
                'scope' => 'board',
                'module' => 'polls',
                'requires' => ['thread.create'],
            ],
            'poll.vote' => [
                'label' => 'Bei Umfragen abstimmen',
                'description' => 'An laufenden Abstimmungen in lesbaren Themen teilnehmen.',
                'section' => 'threads',
                'scope' => 'board',
                'module' => 'polls',
                'requires' => ['board.read_threads'],
            ],
            'post.report' => [
                'label' => 'Beiträge melden',
                'description' => 'Beiträge über die Meldefunktion an das Moderationsteam melden.',
                'section' => 'threads',
                'scope' => 'global',
                'requires' => ['general.enter_forum'],
            ],
            'post.mention_users' => [
                'label' => 'Benutzer erwähnen',
                'description' => 'Mitglieder per @Benutzername mit Benachrichtigung erwähnen.',
                'section' => 'threads',
                'scope' => 'global',
                'requires' => ['general.enter_forum'],
            ],
            'post.embed_links' => [
                'label' => 'Externe Links veröffentlichen',
                'description' => 'Klickbare externe URLs in Themen und Antworten veröffentlichen.',
                'section' => 'threads',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'post.embed_images' => [
                'label' => 'Bilder einbetten',
                'description' => 'Bilder per BBCode [img] oder Inline-Upload im Editor einbinden.',
                'section' => 'threads',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],

            // --- Anhänge ---
            'attachment.upload' => [
                'label' => 'Anhänge hochladen',
                'description' => 'Dateien und Bilder an Beiträge anhängen.',
                'section' => 'attachments',
                'scope' => 'board',
                'module' => 'attachments',
                'requires' => ['board.read_threads'],
            ],
            'attachment.download' => [
                'label' => 'Anhänge herunterladen',
                'description' => 'Dateianhänge in lesbaren Themen herunterladen.',
                'section' => 'attachments',
                'scope' => 'board',
                'module' => 'attachments',
                'requires' => ['board.read_threads'],
            ],
            'attachment.view_images' => [
                'label' => 'Bildanhänge ansehen',
                'description' => 'Eingebettete Bildanhänge und Vollbild-Vorschauen ansehen.',
                'section' => 'attachments',
                'scope' => 'board',
                'module' => 'attachments',
                'requires' => ['board.read_threads'],
            ],
            'attachment.delete_own' => [
                'label' => 'Eigene Anhänge löschen',
                'description' => 'Eigene hochgeladene Anhänge wieder entfernen.',
                'section' => 'attachments',
                'scope' => 'board',
                'module' => 'attachments',
                'requires' => ['post.edit_own'],
            ],

            // --- Profil & Konto ---
            'profile.avatar' => [
                'label' => 'Eigenen Avatar hochladen',
                'description' => 'Eigenes Profilbild im Benutzer-CP hochladen oder ändern.',
                'section' => 'profile',
                'scope' => 'global',
                'requires' => ['general.enter_forum'],
            ],
            'profile.banner' => [
                'label' => 'Eigenes Titelbild hochladen',
                'description' => 'Eigenes Profil-Titelbild hochladen und zuschneiden.',
                'section' => 'profile',
                'scope' => 'global',
                'requires' => ['general.enter_forum'],
            ],
            'profile.signature' => [
                'label' => 'Signatur erstellen & bearbeiten',
                'description' => 'Eigene Forensignatur im Benutzer-CP pflegen.',
                'section' => 'profile',
                'scope' => 'global',
                'requires' => ['general.enter_forum'],
            ],
            'profile.custom_title' => [
                'label' => 'Eigenen Benutzertitel festlegen',
                'description' => 'Einen individuellen Benutzertitel im Profil setzen.',
                'section' => 'profile',
                'scope' => 'global',
                'requires' => ['general.enter_forum'],
            ],

            // --- Private Nachrichten ---
            'pm.access' => [
                'label' => 'PN-Box öffnen',
                'description' => 'Auf das eigene Postfach zugreifen und bisherige Nachrichten lesen.',
                'section' => 'pm',
                'scope' => 'global',
                'module' => 'private_messages',
                'requires' => ['general.enter_forum'],
            ],
            'pm.send' => [
                'label' => 'Private Nachrichten senden',
                'description' => 'Neue private Nachrichten an andere Mitglieder versenden.',
                'section' => 'pm',
                'scope' => 'global',
                'module' => 'private_messages',
                'requires' => ['pm.access'],
            ],
            'pm.receive' => [
                'label' => 'Private Nachrichten empfangen',
                'description' => 'Darf als Empfänger für private Nachrichten ausgewählt werden.',
                'section' => 'pm',
                'scope' => 'global',
                'module' => 'private_messages',
                'requires' => ['pm.access'],
            ],
            'pm.reply' => [
                'label' => 'Auf private Nachrichten antworten',
                'description' => 'Auf empfangene private Nachrichten antworten.',
                'section' => 'pm',
                'scope' => 'global',
                'module' => 'private_messages',
                'requires' => ['pm.access'],
            ],

            // --- Moderation ---
            'mod.pin' => [
                'label' => 'Themen anpinnen & lösen',
                'description' => 'Themen als Wichtig oder Ankündigung anpinnen bzw. lösen.',
                'section' => 'moderation',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'mod.close' => [
                'label' => 'Themen schließen & öffnen',
                'description' => 'Beliebige Themen im Forum schließen oder wieder öffnen.',
                'section' => 'moderation',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'mod.move' => [
                'label' => 'Themen verschieben',
                'description' => 'Themen zwischen Foren verschieben (prüft Quell- und Zielforum).',
                'section' => 'moderation',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'mod.merge' => [
                'label' => 'Themen zusammenführen',
                'description' => 'Zwei Themen zusammenführen (prüft Quell- und Zielforum).',
                'section' => 'moderation',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'mod.split' => [
                'label' => 'Themen teilen',
                'description' => 'Beiträge aus einem Thema in ein neues Thema abtrennen.',
                'section' => 'moderation',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'mod.edit_posts' => [
                'label' => 'Fremde Beiträge bearbeiten',
                'description' => 'Beiträge anderer Mitglieder moderativ bearbeiten.',
                'section' => 'moderation',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'mod.delete_posts' => [
                'label' => 'Fremde Beiträge & Themen löschen',
                'description' => 'Fremde Beiträge und Themen in den Papierkorb verschieben.',
                'section' => 'moderation',
                'scope' => 'board',
                'requires' => ['board.read_threads'],
            ],
            'mod.warn' => [
                'label' => 'Benutzer verwarnen',
                'description' => 'Verwarnungen aussprechen (ohne Sperrbefugnis).',
                'section' => 'moderation',
                'scope' => 'global',
            ],
            'mod.ban' => [
                'label' => 'Benutzer sperren',
                'description' => 'Benutzerkonten sperren und entsperren (schützt Administratoren/Team).',
                'section' => 'moderation',
                'scope' => 'global',
                'sensitive' => true,
            ],
            'mod.reports' => [
                'label' => 'Meldungen bearbeiten',
                'description' => 'Gemeldete Beiträge einsehen, prüfen und abschließen.',
                'section' => 'moderation',
                'scope' => 'global',
            ],
            'mod.trash' => [
                'label' => 'Papierkorb verwalten',
                'description' => 'Gelöschte Themen/Beiträge einsehen, wiederherstellen oder endgültig löschen.',
                'section' => 'moderation',
                'scope' => 'global',
                'sensitive' => true,
            ],
            'mod.logs' => [
                'label' => 'Moderationsprotokolle einsehen',
                'description' => 'Audit-Log für Moderationsaktionen im ACP einsehen.',
                'section' => 'moderation',
                'scope' => 'global',
            ],

            // --- Administration (ACP) ---
            'admin.access' => [
                'label' => 'ACP betreten',
                'description' => 'Grundzugang zur ACP-Oberfläche (erfordert für Aktionen jeweilige Einzelrechte).',
                'section' => 'admin',
                'scope' => 'global',
                'sensitive' => true,
            ],
            'admin.boards' => [
                'label' => 'Foren & Kategorien verwalten',
                'description' => 'Forenstruktur, Kategorien, Icons und Präfixe anlegen und bearbeiten.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
                'sensitive' => true,
            ],
            'admin.users' => [
                'label' => 'Benutzer verwalten',
                'description' => 'Benutzerkonten bearbeiten, freischalten und Gruppen zuweisen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
                'sensitive' => true,
            ],
            'admin.groups' => [
                'label' => 'Benutzergruppen verwalten',
                'description' => 'Benutzergruppen, Farben und Rollennamen anlegen und bearbeiten.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
                'sensitive' => true,
            ],
            'admin.permissions' => [
                'label' => 'Berechtigungen verwalten',
                'description' => 'Globale Gruppenrechte, Forenrechte und effektive Prüfansicht verwalten.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
                'sensitive' => true,
            ],
            'admin.modules' => [
                'label' => 'Module verwalten',
                'description' => 'Forenmodule im ACP aktivieren und deaktivieren.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
                'sensitive' => true,
            ],
            'admin.styles' => [
                'label' => 'Styles & Templates verwalten',
                'description' => 'Forenstyles, Farbvariablen und Standard-Design verwalten.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
                'sensitive' => true,
            ],
            'admin.smilies' => [
                'label' => 'Smilies & BBCode verwalten',
                'description' => 'Smilies und zugehörige Shortcuts im ACP pflegen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
            ],
            'admin.settings' => [
                'label' => 'Allgemeine Einstellungen verwalten',
                'description' => 'Foreneinstellungen, Wartungsmodus, Seiten-CMS und Portal-Editor verwalten.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
                'sensitive' => true,
            ],
            'admin.logs' => [
                'label' => 'Administrative Protokolle einsehen',
                'description' => 'Vollständiges ACP-Audit-Log einsehen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
            ],
            'admin.updates' => [
                'label' => 'Updates durchführen',
                'description' => 'Software-Updates prüfen, Sicherungen verwalten und AstraBB-Updates im ACP installieren.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
                'sensitive' => true,
            ],

            // --- Inhalte, Navigation & Medienbibliothek (CMS) ---
            'admin.pages.view' => [
                'label' => 'Seitenverwaltung ansehen',
                'description' => 'CMS-Seitenübersicht im ACP einsehen und unveröffentlichte Seiten prüfen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
            ],
            'admin.pages.create' => [
                'label' => 'Seiten erstellen',
                'description' => 'Neue CMS-Seiten anlegen und bestehende Seiten duplizieren.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.pages.view'],
            ],
            'admin.pages.edit' => [
                'label' => 'Seiten bearbeiten',
                'description' => 'Inhalte, Layouts, SEO-Daten und Entwürfe bestehender CMS-Seiten bearbeiten.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.pages.view'],
            ],
            'admin.pages.publish' => [
                'label' => 'Seiten veröffentlichen',
                'description' => 'CMS-Seiten und Entwürfe veröffentlichen oder Veröffentlichungen zurücknehmen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.pages.view'],
            ],
            'admin.pages.delete' => [
                'label' => 'Seiten löschen',
                'description' => 'CMS-Seiten in den Papierkorb verschieben oder endgültig löschen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.pages.view'],
                'sensitive' => true,
            ],
            'admin.pages.restore' => [
                'label' => 'Seiten wiederherstellen',
                'description' => 'Gelöschte CMS-Seiten aus dem Papierkorb wiederherstellen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.pages.view'],
            ],
            'admin.pages.revisions' => [
                'label' => 'Revisionen ansehen und wiederherstellen',
                'description' => 'Versionsverlauf von CMS-Seiten einsehen, vergleichen und frühere Stände wiederherstellen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.pages.view'],
            ],
            'admin.media.view' => [
                'label' => 'Medienverwaltung ansehen',
                'description' => 'Zentrale Medienbibliothek im ACP und im Editor durchsuchen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
            ],
            'admin.media.upload' => [
                'label' => 'Medien hochladen und bearbeiten',
                'description' => 'Neue Dateien in die Medienbibliothek hochladen sowie Alt-Texte und Bildunterschriften pflegen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.media.view'],
            ],
            'admin.media.delete' => [
                'label' => 'Medien löschen',
                'description' => 'Nicht verwendete Dateien aus der Medienbibliothek entfernen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.media.view'],
                'sensitive' => true,
            ],
            'admin.navigation.manage' => [
                'label' => 'Navigation verwalten',
                'description' => 'Hauptnavigation, Footer-Navigation und Benutzermenü im ACP konfigurieren.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
            ],
            'admin.faq.view' => [
                'label' => 'FAQ-Verwaltung ansehen',
                'description' => 'FAQ-Fragen und -Kategorien im ACP einsehen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access'],
            ],
            'admin.faq.edit' => [
                'label' => 'FAQ-Fragen erstellen und bearbeiten',
                'description' => 'Neue FAQ-Einträge anlegen, bearbeiten, duplizieren und sortieren.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.faq.view'],
            ],
            'admin.faq.publish' => [
                'label' => 'FAQ-Fragen veröffentlichen',
                'description' => 'FAQ-Einträge veröffentlichen oder deaktivieren.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.faq.view'],
            ],
            'admin.faq.delete' => [
                'label' => 'FAQ-Fragen löschen',
                'description' => 'FAQ-Einträge dauerhaft löschen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.faq.view'],
                'sensitive' => true,
            ],
            'admin.faq.categories' => [
                'label' => 'FAQ-Kategorien verwalten',
                'description' => 'FAQ-Kategorien erstellen, bearbeiten, sortieren und löschen.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.faq.view'],
            ],
            'admin.faq.settings' => [
                'label' => 'FAQ-Einstellungen verwalten',
                'description' => 'Seitentitel, Einleitungstext, Akkordeon-Optionen und Supportlink konfigurieren.',
                'section' => 'admin',
                'scope' => 'global',
                'requires' => ['admin.access', 'admin.faq.view'],
            ],

            // --- Modulrechte (nur vorhandene Module) ---
            'module.thanks.view' => [
                'label' => 'Bedankomat · Bedankungen ansehen',
                'description' => 'Sehen, wer sich für einen Beitrag bedankt hat.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'thanks',
                'requires' => ['general.enter_forum'],
            ],
            'module.thanks.give' => [
                'label' => 'Bedankomat · Bedanken',
                'description' => 'Sich bei Beiträgen anderer Mitglieder bedanken.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'thanks',
                'requires' => ['module.thanks.view'],
            ],
            'module.thanks.revoke' => [
                'label' => 'Bedankomat · Eigene Bedankung zurücknehmen',
                'description' => 'Eine selbst abgegebene Bedankung wieder entfernen.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'thanks',
                'requires' => ['module.thanks.view'],
            ],
            'module.shoutbox.view' => [
                'label' => 'Shoutbox · Lesen',
                'description' => 'Shoutbox-Nachrichten auf der Startseite sehen.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'shoutbox',
                'requires' => ['general.enter_forum'],
            ],
            'module.shoutbox.post' => [
                'label' => 'Shoutbox · Schreiben',
                'description' => 'Nachrichten in die Shoutbox senden.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'shoutbox',
                'requires' => ['module.shoutbox.view'],
            ],
            'module.shoutbox.moderate' => [
                'label' => 'Shoutbox · Moderieren',
                'description' => 'Fremde Shoutbox-Nachrichten entfernen.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'shoutbox',
                'requires' => ['module.shoutbox.view'],
            ],
            'module.calendar.view' => [
                'label' => 'Kalender · Termine ansehen',
                'description' => 'Den Community-Kalender und Termine einsehen.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'calendar',
                'requires' => ['general.enter_forum'],
            ],
            'module.calendar.create' => [
                'label' => 'Kalender · Termine erstellen',
                'description' => 'Neue Termine im Kalender anlegen.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'calendar',
                'requires' => ['module.calendar.view'],
            ],
            'module.calendar.manage' => [
                'label' => 'Kalender · Termine verwalten',
                'description' => 'Fremde Kalendereinträge bearbeiten oder löschen.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'calendar',
                'requires' => ['module.calendar.view'],
            ],
            'module.awards.view' => [
                'label' => 'Auszeichnungen · Ansehen',
                'description' => 'Auszeichnungen im Profil und auf der Übersichtsseite ansehen.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'awards',
                'requires' => ['general.enter_forum'],
            ],
            'module.awards.grant' => [
                'label' => 'Auszeichnungen · Manuell vergeben & entziehen',
                'description' => 'Mitgliedern Auszeichnungen manuell verleihen oder aberkennen.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'awards',
                'requires' => ['admin.access'],
            ],
            'module.awards.manage' => [
                'label' => 'Auszeichnungen · Definitionen verwalten',
                'description' => 'Auszeichnungen und Vergaberegeln im ACP anlegen und bearbeiten.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'awards',
                'requires' => ['admin.access'],
            ],
            'module.bookmarks.use' => [
                'label' => 'Lesezeichen · Eigene Lesezeichen verwalten',
                'description' => 'Beiträge als persönliche Lesezeichen speichern und verwalten.',
                'section' => 'modules',
                'scope' => 'module',
                'module' => 'bookmarks',
                'requires' => ['general.enter_forum'],
            ],
        ];
    }

    /**
     * Board-scoped permissions configurable per board/category override.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function boardScoped(): array
    {
        return array_filter(static::all(), fn (array $meta): bool => $meta['scope'] === 'board');
    }

    /**
     * Numeric group limits (only for implemented features).
     * Convention: null = inherit/system default, -1 = unlimited, >= 0 = explicit value.
     *
     * @return array<string, array{
     *     label: string,
     *     description: string,
     *     unit: string,
     *     min: int,
     *     max: int,
     *     default: int,
     *     prefer: 'higher'|'lower',
     *     allow_unlimited: bool
     * }>
     */
    public static function limits(): array
    {
        return [
            'post.edit_time_limit' => [
                'label' => 'Eigene Beiträge bearbeiten (Zeitlimit)',
                'description' => 'Zeitraum nach Veröffentlichung, in dem eigene Beiträge geändert werden dürfen.',
                'unit' => 'Minuten',
                'min' => 0,
                'max' => 525600,
                'default' => -1,
                'prefer' => 'higher',
                'allow_unlimited' => true,
            ],
            'post.min_interval' => [
                'label' => 'Mindestabstand zwischen Beiträgen',
                'description' => 'Wartezeit zwischen zwei Antworten desselben Benutzers (Spam-Schutz).',
                'unit' => 'Sekunden',
                'min' => 0,
                'max' => 3600,
                'default' => 0,
                'prefer' => 'lower',
                'allow_unlimited' => false,
            ],
            'thread.min_interval' => [
                'label' => 'Mindestabstand zwischen Themenstarts',
                'description' => 'Wartezeit zwischen zwei neu erstellten Themen.',
                'unit' => 'Sekunden',
                'min' => 0,
                'max' => 86400,
                'default' => 0,
                'prefer' => 'lower',
                'allow_unlimited' => false,
            ],
            'profile.signature_max_length' => [
                'label' => 'Maximale Signaturlänge',
                'description' => 'Höchstzahl erlaubter Zeichen in der Forensignatur.',
                'unit' => 'Zeichen',
                'min' => 0,
                'max' => 5000,
                'default' => 500,
                'prefer' => 'higher',
                'allow_unlimited' => true,
            ],
            'pm.max_stored' => [
                'label' => 'Maximale gespeicherte PNs',
                'description' => 'Höchstzahl gespeicherter privater Nachrichten im Postfach.',
                'unit' => 'Nachrichten',
                'min' => 0,
                'max' => 10000,
                'default' => 250,
                'prefer' => 'higher',
                'allow_unlimited' => true,
            ],
            'attachment.max_size_kb' => [
                'label' => 'Maximale Upload-Größe je Datei',
                'description' => 'Obergrenze für Dateianhänge (harte Server-Upload-Limits gelten immer vorrangig).',
                'unit' => 'KB',
                'min' => 64,
                'max' => 65536,
                'default' => 4096,
                'prefer' => 'higher',
                'allow_unlimited' => false,
            ],
            'attachment.max_per_post' => [
                'label' => 'Maximale Anhänge je Beitrag',
                'description' => 'Höchstzahl an Dateianhängen pro Beitrag.',
                'unit' => 'Dateien',
                'min' => 0,
                'max' => 25,
                'default' => 5,
                'prefer' => 'higher',
                'allow_unlimited' => false,
            ],
            'shoutbox.min_interval' => [
                'label' => 'Mindestabstand Shoutbox-Nachrichten',
                'description' => 'Wartezeit zwischen zwei Shoutbox-Einträgen.',
                'unit' => 'Sekunden',
                'min' => 0,
                'max' => 600,
                'default' => 5,
                'prefer' => 'lower',
                'allow_unlimited' => false,
            ],
        ];
    }

    /**
     * Map legacy permission column/ability names to canonical granular keys.
     */
    public static function resolveLegacyKey(string $key): string
    {
        return match ($key) {
            'can_view_board', 'can_view' => 'board.view',
            'can_read' => 'board.read_threads',
            'can_start_thread' => 'thread.create',
            'can_reply' => 'post.reply',
            'can_edit_own_posts' => 'post.edit_own',
            'can_delete_own_posts' => 'post.delete_own',
            'can_upload_attachments' => 'attachment.upload',
            'can_use_pm' => 'pm.access',
            'can_vote_polls' => 'poll.vote',
            'can_moderate' => 'mod.pin',
            'can_access_acp' => 'admin.access',
            default => $key,
        };
    }
}
