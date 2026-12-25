<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PortalModule extends Model
{
    protected $fillable = [
        'key',
        'title',
        'type',
        'column',
        'sort_order',
        'is_active',
        'content',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config' => 'array',
        ];
    }

    public static function ensureDefaults(): void
    {
        if (! Schema::hasTable('portal_modules') || static::query()->exists()) {
            return;
        }

        $defaults = [
            ['key' => 'navigation', 'title' => 'Persönliche Übersicht', 'type' => 'builtin', 'column' => 'left', 'sort_order' => 10, 'is_active' => true],
            ['key' => 'poll', 'title' => 'Aktuelle Umfrage', 'type' => 'builtin', 'column' => 'left', 'sort_order' => 20, 'is_active' => true],
            ['key' => 'stats', 'title' => 'Community in Zahlen', 'type' => 'builtin', 'column' => 'left', 'sort_order' => 30, 'is_active' => true],
            ['key' => 'news', 'title' => 'Community-News & Ankündigungen', 'type' => 'builtin', 'column' => 'center', 'sort_order' => 10, 'is_active' => true],
            ['key' => 'recent_threads', 'title' => 'Letzte aktive Themen', 'type' => 'builtin', 'column' => 'center', 'sort_order' => 20, 'is_active' => true],
            ['key' => 'online', 'title' => 'Wer ist online?', 'type' => 'builtin', 'column' => 'right', 'sort_order' => 10, 'is_active' => true],
            ['key' => 'top_posters', 'title' => 'Aktivste Mitglieder', 'type' => 'builtin', 'column' => 'right', 'sort_order' => 20, 'is_active' => true],
            ['key' => 'birthdays', 'title' => 'Geburtstage heute', 'type' => 'builtin', 'column' => 'right', 'sort_order' => 30, 'is_active' => true],
        ];

        foreach ($defaults as $mod) {
            static::query()->create($mod);
        }
    }
}
