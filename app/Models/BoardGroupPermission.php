<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardGroupPermission extends Model
{
    protected $fillable = [
        'board_id',
        'user_group_id',
        'can_view',
        'can_start_thread',
        'can_reply',
    ];

    protected function casts(): array
    {
        return [
            'can_view' => 'boolean',
            'can_start_thread' => 'boolean',
            'can_reply' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $sync = function (BoardGroupPermission $perm): void {
            if (! \Illuminate\Support\Facades\Schema::hasTable('board_permission_overrides')) {
                return;
            }
            $now = now();
            $map = [
                'can_view' => ['board.view', 'board.read_threads'],
                'can_start_thread' => ['thread.create'],
                'can_reply' => ['post.reply'],
            ];
            foreach ($map as $col => $keys) {
                $val = $perm->{$col};
                foreach ($keys as $key) {
                    if ($val === null) {
                        \Illuminate\Support\Facades\DB::table('board_permission_overrides')
                            ->where('board_id', $perm->board_id)
                            ->where('user_group_id', $perm->user_group_id)
                            ->where('permission_key', $key)
                            ->delete();
                    } else {
                        \Illuminate\Support\Facades\DB::table('board_permission_overrides')->updateOrInsert(
                            [
                                'board_id' => $perm->board_id,
                                'user_group_id' => $perm->user_group_id,
                                'permission_key' => $key,
                            ],
                            ['value' => $val ? 'allow' : 'deny', 'updated_at' => $now, 'created_at' => $now]
                        );
                    }
                }
            }
            \App\Permissions\PermissionResolver::flushCache();
        };

        static::saved($sync);
        static::deleted(function (BoardGroupPermission $perm): void {
            if (\Illuminate\Support\Facades\Schema::hasTable('board_permission_overrides')) {
                \Illuminate\Support\Facades\DB::table('board_permission_overrides')
                    ->where('board_id', $perm->board_id)
                    ->where('user_group_id', $perm->user_group_id)
                    ->whereIn('permission_key', ['board.view', 'board.read_threads', 'thread.create', 'post.reply'])
                    ->delete();
                \App\Permissions\PermissionResolver::flushCache();
            }
        });
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class);
    }
}
