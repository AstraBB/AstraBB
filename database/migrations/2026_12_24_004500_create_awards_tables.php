<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('awards')) {
            Schema::create('awards', function (Blueprint $table): void {
                $table->id();
                $table->string('slug', 120)->unique();
                $table->string('name', 120);
                $table->string('description', 255);
                $table->string('icon', 48)->default('star');
                $table->string('color', 16)->default('#00a6f4');
                $table->string('status', 20)->default('active'); // active | paused
                $table->string('grant_mode', 20)->default('automatic'); // automatic | manual | both
                $table->json('rules')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('user_awards')) {
            Schema::create('user_awards', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('award_id')->constrained('awards')->cascadeOnDelete();
                $table->string('source', 24)->default('automatic'); // automatic | manual | backfill
                $table->foreignId('granted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason', 255)->nullable();
                $table->string('snapshot_description', 255)->nullable();
                $table->timestamp('granted_at')->useCurrent();
                $table->timestamp('revoked_at')->nullable();
                $table->foreignId('revoked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('revoke_reason', 255)->nullable();
                $table->boolean('block_auto_regrant')->default(false);
                $table->timestamps();

                $table->unique(['user_id', 'award_id']);
                $table->index(['award_id', 'revoked_at']);
                $table->index(['user_id', 'revoked_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_awards');
        Schema::dropIfExists('awards');
    }
};
