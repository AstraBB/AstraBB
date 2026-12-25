<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_groups', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('badge_color', 32)->default('#000000');
            $table->boolean('can_view_board')->default(true);
            $table->boolean('can_start_thread')->default(true);
            $table->boolean('can_reply')->default(true);
            $table->boolean('can_edit_own_posts')->default(true);
            $table->boolean('can_delete_own_posts')->default(false);
            $table->boolean('can_upload_attachments')->default(true);
            $table->boolean('can_use_pm')->default(true);
            $table->boolean('can_vote_polls')->default(true);
            $table->boolean('can_moderate')->default(false);
            $table->boolean('can_access_acp')->default(false);
            $table->boolean('is_team')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('styles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('css_vars')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('icon_pack_dir')->default('images/icons/default');
            $table->timestamps();
        });

        Schema::create('ranks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedInteger('min_posts')->default(0);
            $table->unsignedTinyInteger('stars')->default(1);
            $table->foreignId('user_group_id')->nullable()->constrained('user_groups')->nullOnDelete();
            $table->string('icon_path')->nullable();
            $table->timestamps();
        });

        Schema::create('smilies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('title', 64);
            $table->string('fallback_glyph', 16)->default('🙂');
            $table->string('image_path')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->string('group', 50)->default('general');
            $table->string('label', 150)->nullable();
            $table->string('type', 20)->default('string');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('user_group_id')->nullable()->after('id')->constrained('user_groups')->nullOnDelete();
            $table->foreignId('style_id')->nullable()->after('user_group_id')->constrained('styles')->nullOnDelete();
            $table->string('custom_title')->nullable()->after('rank_stars');
            $table->string('homepage')->nullable()->after('location');
            $table->string('icq', 32)->nullable()->after('homepage');
            $table->string('messenger', 100)->nullable()->after('icq');
            $table->date('birthday')->nullable()->after('messenger');
            $table->string('gender', 16)->nullable()->after('birthday');
            $table->text('bio')->nullable()->after('gender');
            $table->boolean('show_email')->default(false)->after('bio');
            $table->boolean('is_banned')->default(false)->after('is_admin');
            $table->string('ban_reason')->nullable()->after('is_banned');
            $table->timestamp('last_activity_at')->nullable()->after('ban_reason');
            $table->timestamp('last_visit_at')->nullable()->after('last_activity_at');
            $table->string('last_location')->nullable()->after('last_visit_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_group_id');
            $table->dropConstrainedForeignId('style_id');
            $table->dropColumn([
                'custom_title', 'homepage', 'icq', 'messenger', 'birthday', 'gender', 'bio',
                'show_email', 'is_banned', 'ban_reason', 'last_activity_at', 'last_visit_at', 'last_location',
            ]);
        });

        Schema::dropIfExists('settings');
        Schema::dropIfExists('smilies');
        Schema::dropIfExists('ranks');
        Schema::dropIfExists('styles');
        Schema::dropIfExists('user_groups');
    }
};
