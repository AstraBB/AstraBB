<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('rank_title')->default('Mitglied')->after('name');
            $table->unsignedTinyInteger('rank_stars')->default(1)->after('rank_title');
            $table->text('signature')->nullable()->after('rank_stars');
            $table->string('location')->nullable()->after('signature');
            $table->string('avatar_url')->nullable()->after('location');
            $table->unsignedInteger('posts_count')->default(0)->after('avatar_url');
            $table->boolean('is_admin')->default(false)->after('posts_count');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'rank_title',
                'rank_stars',
                'signature',
                'location',
                'avatar_url',
                'posts_count',
                'is_admin',
            ]);
        });
    }
};
