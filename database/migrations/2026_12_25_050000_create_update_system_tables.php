<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('update_runs')) {
            Schema::create('update_runs', function (Blueprint $table) {
                $table->id();
                $table->string('from_version', 32);
                $table->string('to_version', 32);
                $table->string('channel', 32)->default('stable');
                $table->string('status', 32)->default('pending'); // pending|running|completed|failed|rolled_back
                $table->string('current_step', 48)->default('prepare');
                $table->json('step_progress')->nullable();
                $table->json('log')->nullable();
                $table->string('backup_path', 512)->nullable();
                $table->string('staging_path', 512)->nullable();
                $table->text('error_message')->nullable();
                $table->foreignId('started_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
            });
        }

        // Seed installed_version & installed_at idempotently (never overwrites existing values)
        if (Schema::hasTable('settings')) {
            $now = now();
            $codeVersion = (string) config('astrabb.version', '1.0.0');

            $defaults = [
                'installed_version' => [$codeVersion, 'system', 'Installierte AstraBB-Version', 'string'],
                'installed_at' => [$now->toIso8601String(), 'system', 'Letzter erfolgreicher Update-Zeitpunkt', 'string'],
                'completed_upgrade_steps' => ['[]', 'system', 'Abgeschlossene Upgrade-Schritte', 'text'],
            ];

            foreach ($defaults as $key => [$value, $group, $label, $type]) {
                if (! DB::table('settings')->where('key', $key)->exists()) {
                    DB::table('settings')->insert([
                        'key' => $key,
                        'value' => $value,
                        'group' => $group,
                        'label' => $label,
                        'type' => $type,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // Grant new 'admin.updates' permission to existing ACP-enabled admin groups (without touching others)
        if (Schema::hasTable('group_permissions') && Schema::hasTable('user_groups')) {
            $now = now();
            $adminGroupIds = DB::table('user_groups')
                ->where('can_access_acp', true)
                ->pluck('id');

            foreach ($adminGroupIds as $gid) {
                $exists = DB::table('group_permissions')
                    ->where('user_group_id', $gid)
                    ->where('permission_key', 'admin.updates')
                    ->exists();
                if (! $exists) {
                    DB::table('group_permissions')->insert([
                        'user_group_id' => $gid,
                        'permission_key' => 'admin.updates',
                        'value' => 'allow',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('update_runs');
    }
};
