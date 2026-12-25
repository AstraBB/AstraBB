<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('private_messages', 'is_system')) {
            Schema::table('private_messages', function (Blueprint $table) {
                $table->boolean('is_system')->default(false)->after('is_read');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('private_messages', 'is_system')) {
            Schema::table('private_messages', function (Blueprint $table) {
                $table->dropColumn('is_system');
            });
        }
    }
};
