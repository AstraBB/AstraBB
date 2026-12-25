<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('boards', 'thread_prefixes')) {
            Schema::table('boards', function (Blueprint $table) {
                $table->text('thread_prefixes')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('boards', 'thread_prefixes')) {
            Schema::table('boards', function (Blueprint $table) {
                $table->dropColumn('thread_prefixes');
            });
        }
    }
};
