<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Thread extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'board_id',
        'user_id',
        'title',
        'prefix',
        'icon',
        'is_pinned',
        'is_announcement',
        'is_closed',
        'is_solved',
        'best_answer_post_id',
        'views_count',
        'rating_avg',
        'rating_count',
        'replies_count',
        'last_post_id',
        'last_post_at',
        'deleted_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_announcement' => 'boolean',
            'is_closed' => 'boolean',
            'is_solved' => 'boolean',
            'last_post_at' => 'datetime',
        ];
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class)->orderBy('created_at')->orderBy('id');
    }

    public function firstPost(): HasOne
    {
        return $this->hasOne(Post::class)->oldestOfMany('id');
    }

    public function lastPost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'last_post_id');
    }

    public function bestAnswerPost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'best_answer_post_id');
    }

    public function poll(): HasOne
    {
        return $this->hasOne(Poll::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(ThreadRead::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ThreadSubscription::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(ThreadRating::class);
    }

    public function recalculateRating(): void
    {
        $count = $this->ratings()->count();
        $avg = $count > 0 ? round((float) $this->ratings()->avg('rating'), 2) : 0;

        $this->update([
            'rating_count' => $count,
            'rating_avg' => $avg,
        ]);
    }

    public function isUnreadFor(?User $user): bool
    {
        if ($user === null || $this->last_post_at === null) {
            return false;
        }

        $read = ThreadRead::query()
            ->where('user_id', $user->id)
            ->where('thread_id', $this->id)
            ->first();

        if ($read === null) {
            return $user->last_visit_at === null || $this->last_post_at->gt($user->last_visit_at);
        }

        return $this->last_post_at->gt($read->read_at);
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by_user_id');
    }

    public function lastPostUrl(?int $perPage = null): string
    {
        $perPage = max(1, $perPage ?? (int) Setting::getValue('posts_per_page', 15));

        if ($this->relationLoaded('lastPost') && $this->lastPost !== null) {
            return $this->lastPost->permalinkUrl($perPage);
        }

        if ($this->last_post_id) {
            $post = Post::query()->find($this->last_post_id);
            if ($post !== null) {
                return $post->permalinkUrl($perPage);
            }
        }

        return route('forum.thread', $this);
    }

    public function firstUnreadUrl(?User $user, ?int $perPage = null): string
    {
        if ($user === null) {
            return route('forum.thread', $this);
        }

        $read = ThreadRead::query()
            ->where('user_id', $user->id)
            ->where('thread_id', $this->id)
            ->first();

        $cutoff = $read?->read_at ?? $user->last_visit_at;
        if ($cutoff === null) {
            return route('forum.thread', $this);
        }

        $firstUnread = $this->posts()
            ->where('created_at', '>', $cutoff)
            ->first();

        if ($firstUnread !== null) {
            return $firstUnread->permalinkUrl($perPage);
        }

        return $this->lastPostUrl($perPage);
    }

    public function recalculateStats(): void
    {
        $postsCount = $this->posts()->count();
        $lastPost = $this->posts()->reorder('created_at', 'desc')->orderByDesc('id')->first();

        $this->update([
            'replies_count' => max(0, $postsCount - 1),
            'last_post_id' => $lastPost?->id,
            'last_post_at' => $lastPost?->created_at ?? $this->created_at,
        ]);
    }
}
