<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'thread_id',
        'user_id',
        'title',
        'body',
        'ip_address',
        'edited_at',
        'edited_by_user_id',
        'edit_reason',
        'show_signature',
        'parse_bbcode',
        'parse_smilies',
        'deleted_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
            'show_signature' => 'boolean',
            'parse_bbcode' => 'boolean',
            'parse_smilies' => 'boolean',
        ];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(Thread::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function editedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by_user_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(PostReport::class);
    }

    public function thanks(): HasMany
    {
        return $this->hasMany(PostThank::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PostRevision::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(PostBookmark::class);
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by_user_id');
    }

    public function pageNumber(?int $perPage = null): int
    {
        $perPage = max(1, $perPage ?? (int) Setting::getValue('posts_per_page', 15));

        $positionBefore = static::query()
            ->where('thread_id', $this->thread_id)
            ->where(function ($q): void {
                $q->where('created_at', '<', $this->created_at)
                    ->orWhere(function ($q2): void {
                        $q2->where('created_at', '=', $this->created_at)
                            ->where('id', '<', $this->id);
                    });
            })
            ->count();

        return (int) floor($positionBefore / $perPage) + 1;
    }

    public function permalinkUrl(?int $perPage = null): string
    {
        $page = $this->pageNumber($perPage);
        $params = ['thread' => $this->thread_id];
        if ($page > 1) {
            $params['page'] = $page;
        }

        return route('forum.thread', $params).'#post-'.$this->id;
    }
}
