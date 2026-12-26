<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'user_group_id',
    'style_id',
    'board_view_mode',
    'name',
    'email',
    'password',
    'rank_title',
    'rank_stars',
    'custom_title',
    'signature',
    'location',
    'homepage',
    'icq',
    'messenger',
    'birthday',
    'gender',
    'bio',
    'custom_fields',
    'show_email',
    'guestbook_enabled',
    'avatar_url',
    'banner_url',
    'posts_count',
    'is_admin',
    'is_banned',
    'is_approved',
    'ban_reason',
    'last_activity_at',
    'last_visit_at',
    'last_location',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birthday' => 'date',
            'show_email' => 'boolean',
            'guestbook_enabled' => 'boolean',
            'custom_fields' => 'array',
            'is_admin' => 'boolean',
            'is_banned' => 'boolean',
            'is_approved' => 'boolean',
            'last_activity_at' => 'datetime',
            'last_visit_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'user_group_id');
    }

    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    public function threads(): HasMany
    {
        return $this->hasMany(Thread::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function receivedMessages(): HasMany
    {
        return $this->hasMany(PrivateMessage::class, 'recipient_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(PrivateMessage::class, 'sender_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ThreadSubscription::class);
    }

    public function relations(): HasMany
    {
        return $this->hasMany(UserRelation::class);
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(UserWarning::class);
    }

    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(PostBookmark::class)->latest();
    }

    public function guestbookEntries(): HasMany
    {
        return $this->hasMany(ProfileGuestbookEntry::class, 'profile_user_id')->latest();
    }

    /**
     * @return list<int>
     */
    public function ignoredUserIds(): array
    {
        static $cache = [];
        if (isset($cache[$this->id])) {
            return $cache[$this->id];
        }

        return $cache[$this->id] = $this->relations()
            ->where('type', 'ignore')
            ->pluck('target_user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function resolvedBannerUrl(): ?string
    {
        $raw = trim((string) ($this->banner_url ?? ''));
        if ($raw === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $raw) || str_starts_with($raw, '/')) {
            return $raw;
        }
        if (Storage::disk('public')->exists($raw)) {
            return route('avatars.show', ['filename' => basename($raw)]);
        }

        return null;
    }

    public function activeWarningPoints(): int
    {
        if (! Schema::hasTable('user_warnings')) {
            return 0;
        }

        return (int) $this->warnings()->active()->sum('points');
    }

    public function isWarningMuted(): bool
    {
        if ($this->is_admin || $this->canModerate()) {
            return false;
        }

        if (! Setting::featureEnabled('feature_warnings')) {
            return false;
        }

        $threshold = (int) Setting::getValue('warning_mute_points', 5);
        if ($threshold <= 0) {
            return false;
        }

        return $this->activeWarningPoints() >= $threshold;
    }

    public function unreadNotificationsCount(): int
    {
        if (! Schema::hasTable('user_notifications')) {
            return 0;
        }

        return $this->userNotifications()->whereNull('read_at')->count();
    }

    public function isOnline(): bool
    {
        return $this->last_activity_at !== null && $this->last_activity_at->gt(now()->subMinutes(15));
    }

    /**
     * Privacy-aware online status check for UI indicators (reuses isOnline() + global module setting).
     */
    public function isVisibleOnlineTo(?User $viewer = null): bool
    {
        if (! \App\Models\Setting::featureEnabled('feature_online_list')) {
            return false;
        }

        if ($this->is_banned || ! $this->isOnline()) {
            return false;
        }

        // Respect optional invisibility flag if present on user record
        if (! empty($this->is_invisible)) {
            return $viewer !== null && ($viewer->id === $this->id || $viewer->is_admin || $viewer->canModerate());
        }

        return true;
    }

    public function secondaryGroups(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, 'user_group_memberships');
    }

    /**
     * All group IDs belonging to this user (primary + secondary groups).
     *
     * @return list<int>
     */
    public function allGroupIds(): array
    {
        $ids = [];
        if ($this->user_group_id) {
            $ids[] = (int) $this->user_group_id;
        }
        $secondary = $this->relationLoaded('secondaryGroups')
            ? $this->secondaryGroups->pluck('id')->all()
            : $this->secondaryGroups()->pluck('user_groups.id')->all();
        foreach ($secondary as $sid) {
            $ids[] = (int) $sid;
        }

        return array_values(array_unique(array_filter($ids)));
    }

    public function canPermission(string $permission, ?Board $board = null): bool
    {
        return \App\Permissions\PermissionResolver::can($this, $permission, $board);
    }

    public function permissionLimit(string $limitKey): int
    {
        return \App\Permissions\PermissionResolver::resolveLimit($this, $limitKey)['value'];
    }

    public function canModerate(?Board $board = null): bool
    {
        if ($this->is_banned || ! $this->is_approved) {
            return false;
        }
        if ($this->is_admin) {
            return true;
        }

        foreach (['mod.pin', 'mod.close', 'mod.move', 'mod.merge', 'mod.split', 'mod.edit_posts', 'mod.delete_posts', 'mod.warn', 'mod.ban', 'mod.reports', 'mod.trash'] as $key) {
            if (\App\Permissions\PermissionResolver::can($this, $key, $board)) {
                return true;
            }
        }

        return $this->canAccessAcp();
    }

    public function canAccessAcp(): bool
    {
        return ! $this->is_banned && ($this->is_admin || \App\Permissions\PermissionResolver::can($this, 'admin.access'));
    }

    /**
     * @return array{title: string, stars: int, icon_path: string|null}
     */
    public function resolvedRank(): array
    {
        if ($this->custom_title) {
            return [
                'title' => $this->custom_title,
                'stars' => (int) ($this->rank_stars ?: 1),
                'icon_path' => null,
            ];
        }

        if ($this->user_group_id) {
            $groupRank = Rank::query()
                ->where('user_group_id', $this->user_group_id)
                ->orderByDesc('min_posts')
                ->first();

            if ($groupRank !== null) {
                return [
                    'title' => $groupRank->title,
                    'stars' => (int) $groupRank->stars,
                    'icon_path' => $groupRank->icon_path,
                ];
            }
        }

        $postRank = Rank::query()
            ->whereNull('user_group_id')
            ->where('min_posts', '<=', $this->posts_count)
            ->orderByDesc('min_posts')
            ->first();

        if ($postRank !== null) {
            return [
                'title' => $postRank->title,
                'stars' => (int) $postRank->stars,
                'icon_path' => $postRank->icon_path,
            ];
        }

        return [
            'title' => $this->rank_title ?: 'Mitglied',
            'stars' => (int) ($this->rank_stars ?: 1),
            'icon_path' => null,
        ];
    }

    public function unreadPmCount(): int
    {
        return $this->receivedMessages()
            ->where('recipient_deleted', false)
            ->where('is_read', false)
            ->count();
    }

    public function localAvatarFilename(): ?string
    {
        $raw = trim((string) ($this->avatar_url ?? ''));
        if ($raw === '') {
            return null;
        }

        $path = str_starts_with($raw, '/')
            ? $raw
            : (string) (parse_url($raw, PHP_URL_PATH) ?? '');

        if (preg_match('#(?:^|/)(?:storage/)?avatars/([A-Za-z0-9._-]+\.(?:jpg|jpeg|png|gif|webp))$#i', $path, $matches)) {
            $filename = basename($matches[1]);
            if (str_starts_with($raw, '/avatars/') || Storage::disk('public')->exists('avatars/'.$filename)) {
                return $filename;
            }
        }

        return null;
    }

    public function resolvedAvatarUrl(): ?string
    {
        $raw = trim((string) ($this->avatar_url ?? ''));
        if ($raw === '') {
            return null;
        }

        $localFile = $this->localAvatarFilename();
        if ($localFile !== null) {
            return route('avatars.show', ['filename' => $localFile]);
        }

        return $raw;
    }

    /**
     * Up to two uppercase initials for the central initials avatar component.
     */
    public function initials(): string
    {
        $name = trim((string) ($this->name ?? ''));
        if ($name === '') {
            return '?';
        }

        $parts = preg_split('/[\s._-]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($name, 0, 1));
    }

    /**
     * Deterministic WCAG-AA contrast color pair (bg/fg) for this user's initials avatar.
     *
     * @return array{bg: string, fg: string}
     */
    public function avatarPalette(): array
    {
        $seed = $this->id !== null
            ? 'user:'.$this->id.':'.mb_strtolower((string) $this->name)
            : mb_strtolower((string) $this->name);

        return static::avatarPaletteForSeed($seed);
    }

    /**
     * @return array{bg: string, fg: string}
     */
    public static function avatarPaletteForSeed(string $seed): array
    {
        // All backgrounds meet WCAG AA (>= 4.5:1) against #FFFFFF text
        $palettes = [
            ['bg' => '#0069a8', 'fg' => '#ffffff'], // Astra Sky 700
            ['bg' => '#0f766e', 'fg' => '#ffffff'], // Teal 700
            ['bg' => '#1d4ed8', 'fg' => '#ffffff'], // Blue 700
            ['bg' => '#4338ca', 'fg' => '#ffffff'], // Indigo 700
            ['bg' => '#7e22ce', 'fg' => '#ffffff'], // Purple 700
            ['bg' => '#be123c', 'fg' => '#ffffff'], // Rose 700
            ['bg' => '#b45309', 'fg' => '#ffffff'], // Amber 700
            ['bg' => '#047857', 'fg' => '#ffffff'], // Emerald 700
        ];

        $hash = abs(crc32($seed));

        return $palettes[$hash % count($palettes)];
    }

    public function externalAvatarUrl(): ?string
    {
        if ($this->localAvatarFilename() !== null) {
            return null;
        }

        return $this->avatar_url ?: null;
    }

    public static function normalizeLocalAvatarUrls(): int
    {
        $updated = 0;

        static::query()
            ->whereNotNull('avatar_url')
            ->where('avatar_url', '!=', '')
            ->chunkById(100, function ($users) use (&$updated): void {
                foreach ($users as $user) {
                    $localFile = $user->localAvatarFilename();
                    if ($localFile === null) {
                        continue;
                    }

                    $relative = route('avatars.show', ['filename' => $localFile], false);
                    if ($user->avatar_url !== $relative) {
                        $user->update(['avatar_url' => $relative]);
                        $updated++;
                    }
                }
            });

        return $updated;
    }
}
