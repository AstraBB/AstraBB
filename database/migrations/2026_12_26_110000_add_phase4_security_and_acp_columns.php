<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('smilies')) {
            Schema::table('smilies', function (Blueprint $table): void {
                if (! Schema::hasColumn('smilies', 'category')) {
                    $table->string('category', 40)->default('Standard')->after('title');
                }
                if (! Schema::hasColumn('smilies', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('sort_order');
                }
            });
        }

        if (Schema::hasTable('cms_media')) {
            Schema::table('cms_media', function (Blueprint $table): void {
                if (! Schema::hasColumn('cms_media', 'collection')) {
                    $table->string('collection', 64)->default('Allgemein')->after('file_type')->index();
                }
                if (! Schema::hasColumn('cms_media', 'asset_version')) {
                    $table->unsignedInteger('asset_version')->default(1)->after('collection');
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'email_verification_token')) {
                    $table->string('email_verification_token', 64)->nullable()->after('email_verified_at')->index();
                }
                if (! Schema::hasColumn('users', 'email_verification_expires_at')) {
                    $table->timestamp('email_verification_expires_at')->nullable()->after('email_verification_token');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                $cols = array_filter(
                    ['email_verification_token', 'email_verification_expires_at'],
                    fn (string $c) => Schema::hasColumn('users', $c)
                );
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('cms_media')) {
            Schema::table('cms_media', function (Blueprint $table): void {
                $cols = array_filter(
                    ['collection', 'asset_version'],
                    fn (string $c) => Schema::hasColumn('cms_media', $c)
                );
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('smilies')) {
            Schema::table('smilies', function (Blueprint $table): void {
                $cols = array_filter(['category', 'is_active'], fn (string $c) => Schema::hasColumn('smilies', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
