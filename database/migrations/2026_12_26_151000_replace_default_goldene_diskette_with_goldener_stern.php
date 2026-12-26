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

        // Skip if "Goldener Stern" already exists under the new slug or name (e.g. manually renamed on existing forum).
        $alreadyExists = DB::table('awards')
            ->where('slug', 'goldener-stern')
            ->orWhere('name', 'Goldener Stern')
            ->exists();

        if ($alreadyExists) {
            return;
        }

        $legacy = DB::table('awards')
            ->where('slug', 'goldene-diskette')
            ->first([
                'id',
                'name',
                'description',
                'icon',
                'color',
                'grant_mode',
                'sort_order',
                'rules',
            ]);

        if (! $legacy) {
            return;
        }

        // Verify EVERY configurable field against the exact v1.1.1 default definition.
        // If an admin customized any of these fields, leave the award completely untouched.
        $isUntouchedDefault = trim((string) $legacy->name) === 'Goldene Diskette'
            && trim((string) $legacy->description) === 'Für einen besonderen Beitrag zur Community.'
            && trim((string) $legacy->icon) === 'save'
            && strtolower(trim((string) $legacy->color)) === '#eab308'
            && trim((string) $legacy->grant_mode) === 'manual'
            && (int) $legacy->sort_order === 160
            && ($legacy->rules === null || trim((string) $legacy->rules) === '' || trim((string) $legacy->rules) === 'null');

        if (! $isUntouchedDefault) {
            return;
        }

        // Preserves id, status, is_secret, and all user_awards (recipients, timestamps, revocations, profile pins).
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
