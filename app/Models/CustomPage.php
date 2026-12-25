<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class CustomPage extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'content',
        'show_in_nav',
        'show_in_footer',
        'is_published',
        'is_system',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'show_in_nav' => 'boolean',
            'show_in_footer' => 'boolean',
            'is_published' => 'boolean',
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function publicUrl(): string
    {
        return match ($this->slug) {
            'rules' => route('rules'),
            'faq' => route('faq'),
            default => route('pages.show', $this->slug),
        };
    }

    public static function flushCache(): void
    {
        Cache::forget('obb.custom_pages.published');
        Cache::forget('obb.custom_pages.published.v2');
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

        $rows = Cache::remember('obb.custom_pages.published.v2', 300, function (): array {
            return static::query()
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get()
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
        if (Setting::getValue('custom_pages_seeded', '0') === '1' || static::query()->exists()) {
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

        $defaults = [
            [
                'slug' => 'rules',
                'title' => 'Forenregeln',
                'content' => $rulesDefault,
                'show_in_nav' => true,
                'show_in_footer' => true,
                'is_published' => true,
                'is_system' => false,
                'sort_order' => 10,
            ],
            [
                'slug' => 'faq',
                'title' => 'F.A.Q.',
                'content' => $faqDefault,
                'show_in_nav' => true,
                'show_in_footer' => true,
                'is_published' => true,
                'is_system' => false,
                'sort_order' => 20,
            ],
            [
                'slug' => 'impressum',
                'title' => 'Impressum',
                'content' => "[b]Angaben gemäß § 5 TMG[/b]\nDieses Impressum kannst du jederzeit im ACP unter [b]Seiten-CMS[/b] bearbeiten oder löschen.\n\n[b]Kontakt[/b]\nBei Fragen wende dich bitte über die PN-Box an das Forenteam.",
                'show_in_nav' => false,
                'show_in_footer' => true,
                'is_published' => true,
                'is_system' => false,
                'sort_order' => 90,
            ],
            [
                'slug' => 'datenschutz',
                'title' => 'Datenschutz',
                'content' => "[b]Datenschutzhinweise[/b]\nDiese Seite lässt sich im ACP unter [b]Seiten-CMS[/b] individuell anpassen oder löschen.\n\nEs werden ausschließlich die für den Betrieb des Forums notwendigen Daten (Benutzerkonto, Beiträge, Session-Cookie) gespeichert.",
                'show_in_nav' => false,
                'show_in_footer' => true,
                'is_published' => true,
                'is_system' => false,
                'sort_order' => 100,
            ],
        ];

        foreach ($defaults as $page) {
            static::query()->create($page);
        }

        Setting::setValue('custom_pages_seeded', '1', 'internal', 'Seiten-CMS initialisiert', 'boolean');
        static::flushCache();
    }
}
