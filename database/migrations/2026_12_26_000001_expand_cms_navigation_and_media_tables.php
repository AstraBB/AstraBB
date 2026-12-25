<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('custom_pages')) {
            Schema::table('custom_pages', function (Blueprint $table): void {
                if (! Schema::hasColumn('custom_pages', 'subtitle')) {
                    $table->string('subtitle', 255)->nullable()->after('title');
                }
                if (! Schema::hasColumn('custom_pages', 'nav_title')) {
                    $table->string('nav_title', 120)->nullable()->after('subtitle');
                }
                if (! Schema::hasColumn('custom_pages', 'icon')) {
                    $table->string('icon', 64)->nullable()->after('nav_title');
                }
                if (! Schema::hasColumn('custom_pages', 'cover_image_id')) {
                    $table->unsignedBigInteger('cover_image_id')->nullable()->after('icon');
                }
                if (! Schema::hasColumn('custom_pages', 'content_format')) {
                    $table->string('content_format', 16)->default('bbcode')->after('content');
                }
                if (! Schema::hasColumn('custom_pages', 'status')) {
                    $table->string('status', 24)->default('published')->after('is_published');
                }
                if (! Schema::hasColumn('custom_pages', 'published_at')) {
                    $table->timestamp('published_at')->nullable()->after('status');
                }
                if (! Schema::hasColumn('custom_pages', 'draft_title')) {
                    $table->string('draft_title', 160)->nullable()->after('published_at');
                }
                if (! Schema::hasColumn('custom_pages', 'draft_subtitle')) {
                    $table->string('draft_subtitle', 255)->nullable()->after('draft_title');
                }
                if (! Schema::hasColumn('custom_pages', 'draft_content')) {
                    $table->longText('draft_content')->nullable()->after('draft_subtitle');
                }
                if (! Schema::hasColumn('custom_pages', 'draft_content_format')) {
                    $table->string('draft_content_format', 16)->nullable()->after('draft_content');
                }
                if (! Schema::hasColumn('custom_pages', 'draft_updated_at')) {
                    $table->timestamp('draft_updated_at')->nullable()->after('draft_content_format');
                }
                if (! Schema::hasColumn('custom_pages', 'draft_updated_by')) {
                    $table->unsignedBigInteger('draft_updated_by')->nullable()->after('draft_updated_at');
                }
                if (! Schema::hasColumn('custom_pages', 'layout')) {
                    $table->string('layout', 24)->default('standard')->after('draft_updated_by');
                }
                if (! Schema::hasColumn('custom_pages', 'show_title')) {
                    $table->boolean('show_title')->default(true)->after('layout');
                }
                if (! Schema::hasColumn('custom_pages', 'show_subtitle')) {
                    $table->boolean('show_subtitle')->default(true)->after('show_title');
                }
                if (! Schema::hasColumn('custom_pages', 'show_breadcrumbs')) {
                    $table->boolean('show_breadcrumbs')->default(true)->after('show_subtitle');
                }
                if (! Schema::hasColumn('custom_pages', 'show_cover_image')) {
                    $table->boolean('show_cover_image')->default(true)->after('show_breadcrumbs');
                }
                if (! Schema::hasColumn('custom_pages', 'show_toc')) {
                    $table->boolean('show_toc')->default(false)->after('show_cover_image');
                }
                if (! Schema::hasColumn('custom_pages', 'show_updated_at')) {
                    $table->boolean('show_updated_at')->default(true)->after('show_toc');
                }
                if (! Schema::hasColumn('custom_pages', 'visibility')) {
                    $table->string('visibility', 24)->default('public')->after('show_updated_at');
                }
                if (! Schema::hasColumn('custom_pages', 'allowed_group_ids')) {
                    $table->json('allowed_group_ids')->nullable()->after('visibility');
                }
                if (! Schema::hasColumn('custom_pages', 'seo_title')) {
                    $table->string('seo_title', 180)->nullable()->after('allowed_group_ids');
                }
                if (! Schema::hasColumn('custom_pages', 'meta_description')) {
                    $table->string('meta_description', 320)->nullable()->after('seo_title');
                }
                if (! Schema::hasColumn('custom_pages', 'og_image_id')) {
                    $table->unsignedBigInteger('og_image_id')->nullable()->after('meta_description');
                }
                if (! Schema::hasColumn('custom_pages', 'canonical_url')) {
                    $table->string('canonical_url', 255)->nullable()->after('og_image_id');
                }
                if (! Schema::hasColumn('custom_pages', 'is_indexable')) {
                    $table->boolean('is_indexable')->default(true)->after('canonical_url');
                }
                if (! Schema::hasColumn('custom_pages', 'content_version')) {
                    $table->unsignedInteger('content_version')->default(1)->after('is_indexable');
                }
                if (! Schema::hasColumn('custom_pages', 'created_by')) {
                    $table->unsignedBigInteger('created_by')->nullable()->after('content_version');
                }
                if (! Schema::hasColumn('custom_pages', 'updated_by')) {
                    $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
                }
                if (! Schema::hasColumn('custom_pages', 'deleted_by')) {
                    $table->unsignedBigInteger('deleted_by')->nullable()->after('updated_by');
                }
                if (! Schema::hasColumn('custom_pages', 'deleted_at')) {
                    $table->softDeletes();
                }
            });

            // Backfill status & published_at for existing pages without overwriting content
            DB::table('custom_pages')
                ->where('is_published', true)
                ->whereNull('published_at')
                ->update([
                    'status' => 'published',
                    'published_at' => now(),
                ]);

            DB::table('custom_pages')
                ->where('is_published', false)
                ->update([
                    'status' => 'draft',
                ]);
        }

        if (! Schema::hasTable('cms_page_revisions')) {
            Schema::create('cms_page_revisions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('custom_page_id')->constrained('custom_pages')->cascadeOnDelete();
                $table->unsignedInteger('revision_number');
                $table->string('title', 160);
                $table->string('subtitle', 255)->nullable();
                $table->longText('content');
                $table->string('content_format', 16)->default('html');
                $table->string('status', 24)->default('draft');
                $table->string('change_summary', 255)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['custom_page_id', 'revision_number']);
            });
        }

        if (! Schema::hasTable('cms_page_redirects')) {
            Schema::create('cms_page_redirects', function (Blueprint $table): void {
                $table->id();
                $table->string('old_slug', 120)->unique();
                $table->foreignId('custom_page_id')->constrained('custom_pages')->cascadeOnDelete();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('cms_media')) {
            Schema::create('cms_media', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('original_name', 255);
                $table->string('display_name', 255);
                $table->string('stored_path', 500);
                $table->string('mime_type', 120);
                $table->string('file_type', 24)->default('image');
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->unsignedInteger('width')->nullable();
                $table->unsignedInteger('height')->nullable();
                $table->string('alt_text', 255)->nullable();
                $table->string('caption', 500)->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();

                $table->index('file_type');
                $table->index('created_at');
            });
        }

        if (! Schema::hasTable('navigation_items')) {
            Schema::create('navigation_items', function (Blueprint $table): void {
                $table->id();
                $table->string('location', 24)->default('main'); // main | footer | user
                $table->foreignId('parent_id')->nullable()->constrained('navigation_items')->cascadeOnDelete();
                $table->string('title', 120);
                $table->string('type', 24); // system | module | page | board | category | external | internal | dropdown
                $table->string('target_key', 120)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->string('target_url', 500)->nullable();
                $table->string('icon', 64)->nullable();
                $table->boolean('open_in_new_tab')->default(false);
                $table->boolean('is_active')->default(true);
                $table->string('visibility', 24)->default('all'); // all | guests | members | team | groups
                $table->json('allowed_group_ids')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index(['location', 'parent_id', 'sort_order']);
            });
        }

        // Grant the 11 new granular CMS/Navigation/Media permissions to groups that already hold admin.access
        if (Schema::hasTable('group_permissions')) {
            $adminGroupIds = DB::table('group_permissions')
                ->where('permission_key', 'admin.access')
                ->where('value', 'allow')
                ->pluck('user_group_id')
                ->unique()
                ->all();

            $newPerms = [
                'admin.pages.view',
                'admin.pages.create',
                'admin.pages.edit',
                'admin.pages.publish',
                'admin.pages.delete',
                'admin.pages.restore',
                'admin.pages.revisions',
                'admin.media.view',
                'admin.media.upload',
                'admin.media.delete',
                'admin.navigation.manage',
            ];

            $now = now();
            foreach ($adminGroupIds as $gid) {
                foreach ($newPerms as $perm) {
                    DB::table('group_permissions')->updateOrInsert(
                        ['user_group_id' => $gid, 'permission_key' => $perm],
                        ['value' => 'allow', 'created_at' => $now, 'updated_at' => $now]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_items');
        Schema::dropIfExists('cms_media');
        Schema::dropIfExists('cms_page_redirects');
        Schema::dropIfExists('cms_page_revisions');
    }
};
