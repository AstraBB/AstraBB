<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boards', function (Blueprint $table) {
            $table->boolean('is_hidden')->default(false)->after('is_closed');
            $table->boolean('count_user_posts')->default(true)->after('is_hidden');
            $table->boolean('allow_bbcode')->default(true)->after('count_user_posts');
            $table->boolean('allow_smilies')->default(true)->after('allow_bbcode');
            $table->boolean('allow_attachments')->default(true)->after('allow_smilies');
        });

        Schema::table('threads', function (Blueprint $table) {
            $table->string('prefix', 40)->nullable()->after('title');
            $table->boolean('is_announcement')->default(false)->after('is_pinned');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->foreignId('edited_by_user_id')->nullable()->after('edited_at')->constrained('users')->nullOnDelete();
            $table->string('edit_reason')->nullable()->after('edited_by_user_id');
            $table->boolean('show_signature')->default(true)->after('edit_reason');
            $table->boolean('parse_bbcode')->default(true)->after('show_signature');
            $table->boolean('parse_smilies')->default(true)->after('parse_bbcode');
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedInteger('downloads_count')->default(0);
            $table->timestamps();
        });

        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->unique()->constrained('threads')->cascadeOnDelete();
            $table->string('question');
            $table->boolean('is_multiple')->default(false);
            $table->timestamp('closes_at')->nullable();
            $table->timestamps();
        });

        Schema::create('poll_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('votes_count')->default(0);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->foreignId('poll_option_id')->constrained('poll_options')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['poll_option_id', 'user_id']);
        });

        Schema::create('private_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject');
            $table->text('body');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->boolean('sender_deleted')->default(false);
            $table->boolean('recipient_deleted')->default(false);
            $table->timestamps();
        });

        Schema::create('thread_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('thread_id')->constrained('threads')->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->unique(['user_id', 'thread_id']);
        });

        Schema::create('thread_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('thread_id')->constrained('threads')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'thread_id']);
        });

        Schema::create('user_relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 16); // buddy | ignore
            $table->timestamps();
            $table->unique(['user_id', 'target_user_id', 'type']);
        });

        Schema::create('post_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('reason');
            $table->string('status', 16)->default('open'); // open | resolved
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_reports');
        Schema::dropIfExists('user_relations');
        Schema::dropIfExists('thread_subscriptions');
        Schema::dropIfExists('thread_reads');
        Schema::dropIfExists('private_messages');
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('polls');
        Schema::dropIfExists('attachments');

        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('edited_by_user_id');
            $table->dropColumn(['edit_reason', 'show_signature', 'parse_bbcode', 'parse_smilies']);
        });

        Schema::table('threads', function (Blueprint $table) {
            $table->dropColumn(['prefix', 'is_announcement']);
        });

        Schema::table('boards', function (Blueprint $table) {
            $table->dropColumn(['is_hidden', 'count_user_posts', 'allow_bbcode', 'allow_smilies', 'allow_attachments']);
        });
    }
};
