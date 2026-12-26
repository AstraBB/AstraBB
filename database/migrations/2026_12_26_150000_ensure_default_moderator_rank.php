<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ranks') || ! Schema::hasTable('user_groups')) {
            return;
        }

        $modGroup = DB::table('user_groups')
            ->where('title', 'Moderatoren')
            ->first(['id']);

        if (! $modGroup) {
            return;
        }

        // Skip if a rank for the Moderatoren group or a "Moderator" rank already exists (no duplicates)
        $alreadyExists = DB::table('ranks')
            ->where('user_group_id', $modGroup->id)
            ->orWhere('title', 'Moderator')
            ->exists();

        if ($alreadyExists) {
            return;
        }

        DB::table('ranks')->insert([
            'title' => 'Moderator',
            'min_posts' => 0,
            'stars' => 3,
            'user_group_id' => $modGroup->id,
            'icon_path' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Intentionally non-destructive: do not remove user-managed ranks on rollback.
    }
};
