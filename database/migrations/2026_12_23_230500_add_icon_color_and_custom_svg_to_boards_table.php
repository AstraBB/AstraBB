<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boards', function (Blueprint $table) {
            if (! Schema::hasColumn('boards', 'icon_color')) {
                $table->string('icon_color', 20)->nullable()->after('icon');
            }
            if (! Schema::hasColumn('boards', 'custom_icon_path')) {
                $table->string('custom_icon_path', 255)->nullable()->after('icon_color');
            }
        });
    }

    public function down(): void
    {
        Schema::table('boards', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('boards', 'icon_color') ? 'icon_color' : null,
                Schema::hasColumn('boards', 'custom_icon_path') ? 'custom_icon_path' : null,
            ]));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
