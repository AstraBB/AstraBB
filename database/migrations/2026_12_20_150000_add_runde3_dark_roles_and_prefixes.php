<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_groups', function (Blueprint $table): void {
            if (! Schema::hasColumn('user_groups', 'badge_color_dark')) {
                $table->string('badge_color_dark', 32)->nullable()->after('badge_color');
            }
            if (! Schema::hasColumn('user_groups', 'singular_title')) {
                $table->string('singular_title', 64)->nullable()->after('title');
            }
        });

        Schema::table('boards', function (Blueprint $table): void {
            if (! Schema::hasColumn('boards', 'prefix_colors')) {
                $table->json('prefix_colors')->nullable()->after('thread_prefixes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('boards', function (Blueprint $table): void {
            if (Schema::hasColumn('boards', 'prefix_colors')) {
                $table->dropColumn('prefix_colors');
            }
        });

        Schema::table('user_groups', function (Blueprint $table): void {
            if (Schema::hasColumn('user_groups', 'badge_color_dark')) {
                $table->dropColumn('badge_color_dark');
            }
            if (Schema::hasColumn('user_groups', 'singular_title')) {
                $table->dropColumn('singular_title');
            }
        });
    }
};
