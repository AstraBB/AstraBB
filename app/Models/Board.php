<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Board extends Model
{
    protected $fillable = [
        'parent_id',
        'title',
        'slug',
        'description',
        'icon',
        'icon_color',
        'custom_icon_path',
        'thread_prefixes',
        'prefix_colors',
        'is_category',
        'is_closed',
        'is_hidden',
        'show_active_threads',
        'count_user_posts',
        'allow_best_answer',
        'thread_template',
        'allow_bbcode',
        'allow_smilies',
        'allow_attachments',
        'external_url',
        'sort_order',
        'threads_count',
        'posts_count',
        'last_post_id',
    ];

    protected function casts(): array
    {
        return [
            'is_category' => 'boolean',
            'is_closed' => 'boolean',
            'is_hidden' => 'boolean',
            'show_active_threads' => 'boolean',
            'count_user_posts' => 'boolean',
            'allow_best_answer' => 'boolean',
            'allow_bbcode' => 'boolean',
            'allow_smilies' => 'boolean',
            'allow_attachments' => 'boolean',
            'prefix_colors' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Board $board): void {
            if ($board->is_category && trim((string) $board->slug) === '') {
                $board->slug = static::generateUniqueSlug((string) $board->title);
            }
        });
    }

    public static function slugifyTitle(string $source): string
    {
        $transliterated = str_replace(
            ['Ä', 'Ö', 'Ü', 'ä', 'ö', 'ü', 'ß'],
            ['Ae', 'Oe', 'Ue', 'ae', 'oe', 'ue', 'ss'],
            $source
        );

        return \Illuminate\Support\Str::slug($transliterated);
    }

    public static function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = static::slugifyTitle($source);
        if ($base === '') {
            $base = $ignoreId !== null ? 'kategorie-'.$ignoreId : 'kategorie';
        }

        $candidate = $base;
        $suffix = 2;
        while (static::query()
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function resolvedSlug(): string
    {
        $slug = trim((string) ($this->slug ?? ''));
        if ($slug !== '') {
            return $slug;
        }

        $generated = static::generateUniqueSlug((string) $this->title, $this->id);
        if ($this->exists && \Illuminate\Support\Facades\Schema::hasColumn('boards', 'slug')) {
            $this->forceFill(['slug' => $generated])->saveQuietly();
        }

        return $generated;
    }

    public function publicUrl(): string
    {
        if ($this->is_category) {
            return route('forum.category', ['slug' => $this->resolvedSlug()]);
        }

        return route('forum.board', $this);
    }

    /**
     * Collect visible ancestor breadcrumb items (from top-most ancestor down to direct parent).
     *
     * @return array<int, array{label: string, url: string}>
     */
    public function ancestorBreadcrumbs(?User $viewer): array
    {
        $chain = [];
        $visited = [$this->id => true];
        $cursor = $this->parent;
        $canSeeHidden = $viewer !== null && ($viewer->is_admin || $viewer->canAccessAcp());

        while ($cursor !== null && ! isset($visited[$cursor->id])) {
            $visited[$cursor->id] = true;
            if ((! $cursor->is_hidden || $canSeeHidden) && $cursor->userCan($viewer, 'can_view')) {
                $chain[] = [
                    'label' => $cursor->title,
                    'url' => $cursor->publicUrl(),
                ];
            }
            $cursor = $cursor->parent;
        }

        return array_reverse($chain);
    }

    /**
     * Collect all visible, non-hidden, non-category descendant board IDs (forums + subforums).
     *
     * @return array<int, int>
     */
    public function collectVisibleDescendantBoardIds(?User $viewer): array
    {
        $ids = [];
        $all = static::query()
            ->where('is_hidden', false)
            ->with('groupPermissions')
            ->get()
            ->groupBy('parent_id');

        $walk = function (int $parentId) use (&$walk, &$ids, $all, $viewer): void {
            foreach ($all->get($parentId, collect()) as $child) {
                if (! $child->userCan($viewer, 'can_view')) {
                    continue;
                }
                if (! $child->is_category && empty($child->external_url)) {
                    $ids[] = (int) $child->id;
                }
                $walk((int) $child->id);
            }
        };

        $walk((int) $this->id);

        return array_values(array_unique($ids));
    }

    public function resolvedIconKey(): string
    {
        if (! empty($this->icon) && array_key_exists($this->icon, \App\Support\BoardIcons::catalog())) {
            return $this->icon;
        }

        return \App\Support\BoardIcons::inferFromTitle(
            (string) $this->title,
            ! empty($this->external_url),
            (bool) $this->is_closed
        );
    }

    public function resolvedIconColor(): ?string
    {
        $raw = trim((string) ($this->icon_color ?? ''));
        if ($raw !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $raw)) {
            return strtolower($raw);
        }

        return null;
    }

    public function hasCustomIcon(): bool
    {
        return ! empty($this->custom_icon_path) && is_file(public_path($this->custom_icon_path));
    }

    public function renderIconSvg(string $class = 'w-5 h-5', float $strokeWidth = 1.8): \Illuminate\Support\HtmlString
    {
        if (! empty($this->custom_icon_path)) {
            $custom = \App\Support\BoardIcons::renderCustomSvgFile($this->custom_icon_path, $class);
            if ($custom !== null) {
                return $custom;
            }
        }

        return \App\Support\BoardIcons::svg($this->resolvedIconKey(), $class, $strokeWidth);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Board::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Board::class, 'parent_id')->orderBy('sort_order');
    }

    public function threads(): HasMany
    {
        return $this->hasMany(Thread::class);
    }

    public function lastPost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'last_post_id');
    }

    public function groupPermissions(): HasMany
    {
        return $this->hasMany(BoardGroupPermission::class);
    }

    /**
     * Check board-specific permission (can_view, can_start_thread, can_reply) with fallback to UserGroup.
     */
    public function userCan(?User $user, string $ability): bool
    {
        return \App\Permissions\PermissionResolver::can($user, $ability, $this);
    }

    /**
     * Parse raw comma- or newline-separated prefixes into a clean, deduplicated list.
     *
     * @return list<string>
     */
    public static function parsePrefixes(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/[\r\n,]+/', $raw) ?: [];
        $result = [];

        foreach ($parts as $part) {
            $clean = trim($part);
            $clean = trim($clean, " \t\n\r\0\x0B[]");
            if ($clean === '') {
                continue;
            }
            $clean = mb_substr($clean, 0, 40);
            if (! in_array($clean, $result, true)) {
                $result[] = $clean;
            }
        }

        return $result;
    }

    /**
     * Normalize a raw prefix input string for storage.
     */
    public static function normalizePrefixes(?string $raw): ?string
    {
        $parsed = self::parsePrefixes($raw);

        return $parsed === [] ? null : implode(', ', $parsed);
    }

    /**
     * Get the configured thread prefixes for this board.
     *
     * @return list<string>
     */
    public function availablePrefixes(): array
    {
        return self::parsePrefixes($this->thread_prefixes);
    }

    public function recalculateStats(): void
    {
        $threadsCount = $this->threads()->count();
        $postsCount = Post::query()->whereIn('thread_id', $this->threads()->select('id'))->count();
        $lastPost = Post::query()
            ->whereIn('thread_id', $this->threads()->select('id'))
            ->latest('created_at')
            ->latest('id')
            ->first();

        $this->update([
            'threads_count' => $threadsCount,
            'posts_count' => $postsCount,
            'last_post_id' => $lastPost?->id,
        ]);
    }

    /**
     * Build a deterministic, cycle-safe, depth-annotated flat hierarchy from real parent_id links (Phase 1.3).
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function flatHierarchy(array $columns = ['id', 'parent_id', 'title', 'is_category', 'sort_order']): \Illuminate\Support\Collection
    {
        $all = static::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get($columns);

        $byParent = [];
        $byId = [];
        foreach ($all as $board) {
            $byId[$board->id] = $board;
            $pid = $board->parent_id ? (int) $board->parent_id : 0;
            $byParent[$pid][] = $board;
        }

        $ordered = collect();
        $visited = [];

        $walk = function (int $parentId, int $depth) use (&$walk, &$byParent, &$ordered, &$visited): void {
            if ($depth > 20 || ! isset($byParent[$parentId])) {
                return;
            }
            foreach ($byParent[$parentId] as $node) {
                if (isset($visited[$node->id])) {
                    continue;
                }
                $visited[$node->id] = true;
                $node->setAttribute('tree_depth', $depth);
                $ordered->push($node);
                $walk((int) $node->id, $depth + 1);
            }
        };

        $walk(0, 0);

        // Append any orphaned or cyclic nodes safely at root level so nothing is silently lost
        foreach ($all as $node) {
            if (! isset($visited[$node->id])) {
                $visited[$node->id] = true;
                $node->setAttribute('tree_depth', 0);
                $ordered->push($node);
                $walk((int) $node->id, 1);
            }
        }

        return $ordered;
    }
}
