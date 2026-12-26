<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'two_factor_secret')) {
                    $table->text('two_factor_secret')->nullable()->after('password');
                }
                if (! Schema::hasColumn('users', 'two_factor_recovery_codes')) {
                    $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
                }
                if (! Schema::hasColumn('users', 'two_factor_confirmed_at')) {
                    $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
                }
            });
        }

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
    }

    public function down(): void
    {
        if (Schema::hasTable('smilies')) {
            Schema::table('smilies', function (Blueprint $table): void {
                $cols = array_filter(['category', 'is_active'], fn (string $c) => Schema::hasColumn('smilies', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                $cols = array_filter(
                    ['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'],
                    fn (string $c) => Schema::hasColumn('users', $c)
                );
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
