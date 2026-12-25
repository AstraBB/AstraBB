<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boards', function (Blueprint $table): void {
            if (! Schema::hasColumn('boards', 'slug')) {
                $table->string('slug', 160)->nullable()->unique()->after('title');
            }
            if (! Schema::hasColumn('boards', 'show_active_threads')) {
                $table->boolean('show_active_threads')->default(false)->after('is_hidden');
            }
        });

        // Backfill unique, umlaut-safe slugs for all existing categories
        $used = [];
        $categories = DB::table('boards')
            ->where('is_category', true)
            ->orderBy('id')
            ->get(['id', 'title', 'slug']);

        foreach ($categories as $cat) {
            $raw = trim((string) ($cat->slug ?? ''));
            if ($raw === '') {
                $raw = (string) ($cat->title ?? '');
            }
            $transliterated = str_replace(
                ['Ä', 'Ö', 'Ü', 'ä', 'ö', 'ü', 'ß'],
                ['Ae', 'Oe', 'Ue', 'ae', 'oe', 'ue', 'ss'],
                $raw
            );
            $base = Str::slug($transliterated);
            if ($base === '') {
                $base = 'kategorie-'.$cat->id;
            }
            $candidate = $base;
            $suffix = 2;
            while (isset($used[$candidate])) {
                $candidate = $base.'-'.$suffix;
                $suffix++;
            }
            $used[$candidate] = true;

            DB::table('boards')->where('id', $cat->id)->update(['slug' => $candidate]);
        }
    }

    public function down(): void
    {
        Schema::table('boards', function (Blueprint $table): void {
            if (Schema::hasColumn('boards', 'slug')) {
                $table->dropUnique(['slug']);
                $table->dropColumn('slug');
            }
            if (Schema::hasColumn('boards', 'show_active_threads')) {
                $table->dropColumn('show_active_threads');
            }
        });
    }
};
