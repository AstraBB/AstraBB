<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'category',
        'action',
        'summary',
        'target_type',
        'target_id',
        'meta',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an admin or moderation audit entry safely.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function record(
        string $category,
        string $action,
        string $summary,
        ?Model $target = null,
        array $meta = [],
        ?int $actorId = null,
    ): void {
        try {
            if (! Schema::hasTable('audit_logs')) {
                return;
            }

            static::query()->create([
                'user_id' => $actorId ?? Auth::id(),
                'category' => $category,
                'action' => $action,
                'summary' => mb_substr($summary, 0, 255),
                'target_type' => $target ? class_basename($target) : null,
                'target_id' => $target?->getKey(),
                'meta' => $meta !== [] ? $meta : null,
                'ip_address' => request()?->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Never disrupt core forum/ACP actions if audit table isn't migrated yet
        }
    }
}
