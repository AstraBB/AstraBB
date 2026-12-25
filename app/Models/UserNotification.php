<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class UserNotification extends Model
{
    protected $fillable = [
        'user_id',
        'actor_id',
        'type',
        'title',
        'message',
        'url',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function notifyUser(
        int|User $recipient,
        string $type,
        string $title,
        ?string $message = null,
        ?string $url = null,
        int|User|null $actor = null,
    ): void {
        try {
            if (! Schema::hasTable('user_notifications')) {
                return;
            }

            $recipientId = $recipient instanceof User ? $recipient->id : $recipient;
            $actorId = $actor instanceof User ? $actor->id : $actor;

            if ($recipientId <= 0 || ($actorId !== null && $actorId === $recipientId)) {
                return;
            }

            static::query()->create([
                'user_id' => $recipientId,
                'actor_id' => $actorId,
                'type' => $type,
                'title' => mb_substr($title, 0, 180),
                'message' => $message !== null ? mb_substr($message, 0, 255) : null,
                'url' => $url !== null ? mb_substr($url, 0, 255) : null,
            ]);
        } catch (\Throwable) {
            // Never disrupt core actions if notifications table is unavailable
        }
    }

    /**
     * Find all valid @username mentions in a post/message and notify those users.
     *
     * @param  array<int, int>  $excludeUserIds
     * @return list<int> Notified user IDs
     */
    public static function notifyMentions(
        string $text,
        string $contextTitle,
        string $url,
        ?User $actor = null,
        array $excludeUserIds = [],
    ): array {
        try {
            if (! Schema::hasTable('user_notifications')) {
                return [];
            }

            // Strip [code] and [quote] blocks so we don't re-ping quoted mentions
            $cleaned = (string) preg_replace('/\[(code|quote)(?:=[^\]]*)?\].*?\[\/\1\]/is', '', $text);

            if (! preg_match_all('/(?<![A-Za-z0-9_.-])@([A-Za-z0-9_.\-]{2,32})/u', $cleaned, $matches)) {
                return [];
            }

            $rawNames = array_values(array_unique(array_map('mb_strtolower', $matches[1])));
            if ($rawNames === []) {
                return [];
            }

            $users = User::query()
                ->whereRaw('LOWER(name) IN ('.implode(',', array_fill(0, count($rawNames), '?')).')', $rawNames)
                ->limit(15)
                ->get();

            $notifiedIds = [];
            $actorName = $actor?->name ?? 'Ein Mitglied';

            foreach ($users as $mentioned) {
                if ($actor !== null && $mentioned->id === $actor->id) {
                    continue;
                }
                if (in_array($mentioned->id, $excludeUserIds, true)) {
                    continue;
                }

                static::notifyUser(
                    $mentioned,
                    'mention',
                    $actorName.' hat dich erwähnt',
                    'In „'.$contextTitle.'“',
                    $url,
                    $actor
                );
                $notifiedIds[] = $mentioned->id;
            }

            return $notifiedIds;
        } catch (\Throwable) {
            return [];
        }
    }

    public function badgeMeta(): array
    {
        return match ($this->type) {
            'mention' => ['label' => '@', 'bg' => '#f0f9ff', 'border' => '#b8e6fe', 'color' => '#0069a8'],
            'reply' => ['label' => '↩', 'bg' => '#e0f2fe', 'border' => '#bae6fd', 'color' => '#0284c7'],
            'thanks' => ['label' => '♥', 'bg' => '#fce7f3', 'border' => '#fbcfe8', 'color' => '#db2777'],
            'award' => ['label' => '★', 'bg' => '#fff2d8', 'border' => '#fde68a', 'color' => '#b45309'],
            'pm' => ['label' => '✉', 'bg' => '#e6f9ef', 'border' => '#b6f2c7', 'color' => '#046c3a'],
            'warning' => ['label' => '!', 'bg' => '#fee8eb', 'border' => '#f9c2cb', 'color' => '#d8351e'],
            default => ['label' => '•', 'bg' => '#f1f5f9', 'border' => '#e2e8f0', 'color' => '#475569'],
        };
    }
}
