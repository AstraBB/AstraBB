<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('faq_categories')) {
            Schema::create('faq_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 120)->unique();
                $table->string('title', 160);
                $table->text('description')->nullable();
                $table->string('icon', 64)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->string('visibility', 24)->default('public'); // public|guests|members|team|groups
                $table->json('allowed_group_ids')->nullable();
                $table->timestamps();

                $table->index(['is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('faq_items')) {
            Schema::create('faq_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('faq_category_id')->constrained('faq_categories')->cascadeOnDelete();
                $table->string('slug', 140)->unique();
                $table->string('question', 255);
                $table->longText('answer_html');
                $table->integer('sort_order')->default(0);
                $table->boolean('is_published')->default(true);
                $table->string('visibility', 24)->default('public'); // public|guests|members|team|groups
                $table->json('allowed_group_ids')->nullable();
                $table->string('required_module', 64)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['faq_category_id', 'is_published', 'sort_order'], 'faq_items_cat_pub_sort_idx');
            });
        }

        if (! Schema::hasTable('faq_slug_redirects')) {
            Schema::create('faq_slug_redirects', function (Blueprint $table): void {
                $table->id();
                $table->string('old_slug', 140)->unique();
                $table->foreignId('faq_item_id')->constrained('faq_items')->cascadeOnDelete();
                $table->timestamp('created_at')->nullable();
            });
        }

        // Grant new granular FAQ ACP permissions to groups that already hold admin.access
        if (Schema::hasTable('group_permissions')) {
            $adminGroupIds = DB::table('group_permissions')
                ->where('permission_key', 'admin.access')
                ->where('value', 'allow')
                ->pluck('user_group_id')
                ->unique()
                ->all();

            $newPerms = [
                'admin.faq.view',
                'admin.faq.edit',
                'admin.faq.publish',
                'admin.faq.delete',
                'admin.faq.categories',
                'admin.faq.settings',
            ];

            $now = now();
            foreach ($adminGroupIds as $groupId) {
                foreach ($newPerms as $perm) {
                    $exists = DB::table('group_permissions')
                        ->where('user_group_id', $groupId)
                        ->where('permission_key', $perm)
                        ->exists();
                    if (! $exists) {
                        DB::table('group_permissions')->insert([
                            'user_group_id' => $groupId,
                            'permission_key' => $perm,
                            'value' => 'allow',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_slug_redirects');
        Schema::dropIfExists('faq_items');
        Schema::dropIfExists('faq_categories');
    }
};
