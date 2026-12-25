<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_approved')->default(true)->after('is_banned');
        });

        Schema::table('threads', function (Blueprint $table) {
            $table->string('icon', 32)->nullable()->after('prefix');
            $table->decimal('rating_avg', 3, 2)->default(0)->after('views_count');
            $table->unsignedInteger('rating_count')->default(0)->after('rating_avg');
        });

        Schema::create('board_group_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('boards')->cascadeOnDelete();
            $table->foreignId('user_group_id')->constrained('user_groups')->cascadeOnDelete();
            $table->boolean('can_view')->nullable();
            $table->boolean('can_start_thread')->nullable();
            $table->boolean('can_reply')->nullable();
            $table->timestamps();
            $table->unique(['board_id', 'user_group_id']);
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->date('event_date')->index();
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });

        Schema::create('shoutbox_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('body', 500);
            $table->timestamps();
        });

        Schema::create('post_thanks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['post_id', 'user_id']);
        });

        Schema::create('thread_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('threads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->timestamps();
            $table->unique(['thread_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thread_ratings');
        Schema::dropIfExists('post_thanks');
        Schema::dropIfExists('shoutbox_messages');
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('board_group_permissions');

        Schema::table('threads', function (Blueprint $table) {
            $table->dropColumn(['icon', 'rating_avg', 'rating_count']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_approved');
        });
    }
};
