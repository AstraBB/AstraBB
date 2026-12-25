<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('boards', 'icon')) {
            Schema::table('boards', function (Blueprint $table): void {
                $table->string('icon', 48)->nullable()->after('description');
            });
        }

        Schema::table('threads', function (Blueprint $table): void {
            if (! Schema::hasColumn('threads', 'is_solved')) {
                $table->boolean('is_solved')->default(false)->after('is_closed');
            }
            if (! Schema::hasColumn('threads', 'deleted_at')) {
                $table->softDeletes();
            }
            if (! Schema::hasColumn('threads', 'deleted_by_user_id')) {
                $table->unsignedBigInteger('deleted_by_user_id')->nullable()->after('deleted_at');
            }
        });

        Schema::table('posts', function (Blueprint $table): void {
            if (! Schema::hasColumn('posts', 'deleted_at')) {
                $table->softDeletes();
            }
            if (! Schema::hasColumn('posts', 'deleted_by_user_id')) {
                $table->unsignedBigInteger('deleted_by_user_id')->nullable()->after('deleted_at');
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'board_view_mode')) {
                $table->string('board_view_mode', 16)->nullable()->after('style_id');
            }
            if (! Schema::hasColumn('users', 'banner_url')) {
                $table->string('banner_url', 255)->nullable()->after('avatar_url');
            }
            if (! Schema::hasColumn('users', 'guestbook_enabled')) {
                $table->boolean('guestbook_enabled')->default(true)->after('show_email');
            }
            if (! Schema::hasColumn('users', 'custom_fields')) {
                $table->json('custom_fields')->nullable()->after('bio');
            }
        });

        if (! Schema::hasTable('post_revisions')) {
            Schema::create('post_revisions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
                $table->foreignId('editor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->longText('old_body');
                $table->string('edit_reason', 255)->nullable();
                $table->timestamps();
                $table->index(['post_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('post_bookmarks')) {
            Schema::create('post_bookmarks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
                $table->string('note', 255)->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'post_id']);
            });
        }

        if (! Schema::hasTable('portal_modules')) {
            Schema::create('portal_modules', function (Blueprint $table): void {
                $table->id();
                $table->string('key', 64);
                $table->string('title', 120);
                $table->string('type', 32)->default('builtin'); // builtin, html, bbcode
                $table->string('column', 16)->default('left'); // left, center, right
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->longText('content')->nullable();
                $table->json('config')->nullable();
                $table->timestamps();
                $table->index(['column', 'sort_order']);
            });
        }

        if (! Schema::hasTable('profile_guestbook_entries')) {
            Schema::create('profile_guestbook_entries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('profile_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('author_user_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->timestamps();
                $table->index(['profile_user_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('custom_profile_fields')) {
            Schema::create('custom_profile_fields', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 80);
                $table->string('slug', 64)->unique();
                $table->string('type', 24)->default('text'); // text, textarea, url, select
                $table->text('options')->nullable();
                $table->string('placeholder', 120)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('show_in_postbit')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_profile_fields');
        Schema::dropIfExists('profile_guestbook_entries');
        Schema::dropIfExists('portal_modules');
        Schema::dropIfExists('post_bookmarks');
        Schema::dropIfExists('post_revisions');
    }
};
