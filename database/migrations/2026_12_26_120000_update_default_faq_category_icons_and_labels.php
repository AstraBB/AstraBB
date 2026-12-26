<?php

use App\Support\FaqManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Safely update ONLY unmodified legacy default FAQ category icons and the default
     * "Nachrichten & Benachrichtigungen" label -> "Kommunikation" (preserving slug).
     * Never overwrites custom titles, custom icons, or intentionally empty ("Kein Icon") values.
     */
    public function up(): void
    {
        if (! Schema::hasTable('faq_categories')) {
            return;
        }

        DB::table('faq_categories')
            ->where('slug', 'suche-und-navigation')
            ->where('icon', 'compass')
            ->update(['icon' => 'search']);

        DB::table('faq_categories')
            ->where('slug', 'darstellung-und-einstellungen')
            ->where('icon', 'sliders')
            ->update(['icon' => 'palette']);

        DB::table('faq_categories')
            ->where('slug', 'nachrichten-und-benachrichtigungen')
            ->where('title', 'Nachrichten & Benachrichtigungen')
            ->update(['title' => 'Kommunikation']);

        FaqManager::flushCache();
    }

    public function down(): void
    {
        if (! Schema::hasTable('faq_categories')) {
            return;
        }

        DB::table('faq_categories')
            ->where('slug', 'suche-und-navigation')
            ->where('icon', 'search')
            ->update(['icon' => 'compass']);

        DB::table('faq_categories')
            ->where('slug', 'darstellung-und-einstellungen')
            ->where('icon', 'palette')
            ->update(['icon' => 'sliders']);

        DB::table('faq_categories')
            ->where('slug', 'nachrichten-und-benachrichtigungen')
            ->where('title', 'Kommunikation')
            ->update(['title' => 'Nachrichten & Benachrichtigungen']);

        FaqManager::flushCache();
    }
};
