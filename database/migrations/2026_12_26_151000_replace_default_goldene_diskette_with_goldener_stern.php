<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('awards')) {
            return;
        }

        // Only update the untouched legacy default "Goldene Diskette" so custom edits or intentional deletions are respected.
        if (DB::table('awards')->where('slug', 'goldener-stern')->exists()) {
            return;
        }

        $legacy = DB::table('awards')
            ->where('slug', 'goldene-diskette')
            ->where('name', 'Goldene Diskette')
            ->first(['id', 'description']);

        if (! $legacy) {
            return;
        }

        DB::table('awards')
            ->where('id', $legacy->id)
            ->update([
                'slug' => 'goldener-stern',
                'name' => 'Goldener Stern',
                'description' => 'Für außergewöhnliches Engagement und besondere Verdienste um die Community.',
                'icon' => 'star',
                'color' => '#eab308',
                'grant_mode' => 'manual',
                'sort_order' => 160,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Intentionally non-destructive on rollback.
    }
};
