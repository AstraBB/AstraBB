<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('boards')) {
            Schema::table('boards', function (Blueprint $table): void {
                if (! Schema::hasColumn('boards', 'allow_best_answer')) {
                    $table->boolean('allow_best_answer')->default(false)->after('count_user_posts');
                }
                if (! Schema::hasColumn('boards', 'thread_template')) {
                    $table->text('thread_template')->nullable()->after('allow_best_answer');
                }
            });
        }

        if (Schema::hasTable('threads')) {
            Schema::table('threads', function (Blueprint $table): void {
                if (! Schema::hasColumn('threads', 'best_answer_post_id')) {
                    $table->unsignedBigInteger('best_answer_post_id')->nullable()->after('is_solved')->index();
                }
            });
        }

        if (Schema::hasTable('calendar_events')) {
            Schema::table('calendar_events', function (Blueprint $table): void {
                if (! Schema::hasColumn('calendar_events', 'end_date')) {
                    $table->date('end_date')->nullable()->after('event_date');
                }
                if (! Schema::hasColumn('calendar_events', 'is_all_day')) {
                    $table->boolean('is_all_day')->default(true)->after('end_date');
                }
                if (! Schema::hasColumn('calendar_events', 'start_time')) {
                    $table->string('start_time', 5)->nullable()->after('is_all_day');
                }
                if (! Schema::hasColumn('calendar_events', 'end_time')) {
                    $table->string('end_time', 5)->nullable()->after('start_time');
                }
                if (! Schema::hasColumn('calendar_events', 'recurrence')) {
                    $table->string('recurrence', 20)->default('none')->after('end_time');
                }
                if (! Schema::hasColumn('calendar_events', 'recurrence_until')) {
                    $table->date('recurrence_until')->nullable()->after('recurrence');
                }
                if (! Schema::hasColumn('calendar_events', 'visibility')) {
                    $table->string('visibility', 20)->default('public')->after('is_public');
                }
                if (! Schema::hasColumn('calendar_events', 'user_group_id')) {
                    $table->unsignedBigInteger('user_group_id')->nullable()->after('visibility')->index();
                }
                if (! Schema::hasColumn('calendar_events', 'thread_id')) {
                    $table->unsignedBigInteger('thread_id')->nullable()->after('user_group_id')->index();
                }
            });
        }

        if (! Schema::hasTable('calendar_event_rsvps')) {
            Schema::create('calendar_event_rsvps', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('calendar_event_id')->constrained('calendar_events')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('status', 20)->default('going'); // going, maybe, declined
                $table->timestamps();

                $table->unique(['calendar_event_id', 'user_id']);
            });
        }

        if (Schema::hasTable('awards')) {
            Schema::table('awards', function (Blueprint $table): void {
                if (! Schema::hasColumn('awards', 'is_secret')) {
                    $table->boolean('is_secret')->default(false)->after('status');
                }
            });
        }

        if (Schema::hasTable('user_awards')) {
            Schema::table('user_awards', function (Blueprint $table): void {
                if (! Schema::hasColumn('user_awards', 'is_pinned_profile')) {
                    $table->boolean('is_pinned_profile')->default(false)->after('block_auto_regrant');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_event_rsvps');

        if (Schema::hasTable('user_awards') && Schema::hasColumn('user_awards', 'is_pinned_profile')) {
            Schema::table('user_awards', function (Blueprint $table): void {
                $table->dropColumn('is_pinned_profile');
            });
        }

        if (Schema::hasTable('awards') && Schema::hasColumn('awards', 'is_secret')) {
            Schema::table('awards', function (Blueprint $table): void {
                $table->dropColumn('is_secret');
            });
        }

        if (Schema::hasTable('calendar_events')) {
            Schema::table('calendar_events', function (Blueprint $table): void {
                $cols = array_filter([
                    'end_date', 'is_all_day', 'start_time', 'end_time',
                    'recurrence', 'recurrence_until', 'visibility', 'user_group_id', 'thread_id',
                ], fn (string $c) => Schema::hasColumn('calendar_events', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('threads') && Schema::hasColumn('threads', 'best_answer_post_id')) {
            Schema::table('threads', function (Blueprint $table): void {
                $table->dropColumn('best_answer_post_id');
            });
        }

        if (Schema::hasTable('boards')) {
            Schema::table('boards', function (Blueprint $table): void {
                $cols = array_filter(['allow_best_answer', 'thread_template'], fn (string $c) => Schema::hasColumn('boards', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
