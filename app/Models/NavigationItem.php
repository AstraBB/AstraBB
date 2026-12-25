<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NavigationItem extends Model
{
    public const LOCATION_MAIN = 'main';

    public const LOCATION_FOOTER = 'footer';

    public const LOCATION_USER = 'user';

    public const TYPE_SYSTEM = 'system';

    public const TYPE_MODULE = 'module';

    public const TYPE_PAGE = 'page';

    public const TYPE_BOARD = 'board';

    public const TYPE_CATEGORY = 'category';

    public const TYPE_EXTERNAL = 'external';

    public const TYPE_INTERNAL = 'internal';

    public const TYPE_DROPDOWN = 'dropdown';

    protected $fillable = [
        'location',
        'parent_id',
        'title',
        'type',
        'target_key',
        'target_id',
        'target_url',
        'icon',
        'open_in_new_tab',
        'is_active',
        'visibility',
        'allowed_group_ids',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'target_id' => 'integer',
            'open_in_new_tab' => 'boolean',
            'is_active' => 'boolean',
            'allowed_group_ids' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function isVisibleFor(?User $user): bool
    {
        return match ($this->visibility) {
            'guests' => $user === null,
            'members' => $user !== null,
            'team' => $user !== null && ($user->is_admin || $user->canAccessAcp() || (bool) $user->group?->is_team),
            'groups' => $this->matchesAllowedGroups($user),
            default => true, // 'all'
        };
    }

    protected function matchesAllowedGroups(?User $user): bool
    {
        $allowed = array_map('intval', (array) ($this->allowed_group_ids ?? []));
        if ($allowed === []) {
            return false;
        }
        if ($user === null) {
            return false;
        }
        if ($user->is_admin) {
            return true;
        }

        $userGroupIds = array_map('intval', $user->allGroupIds());

        return array_intersect($allowed, $userGroupIds) !== [];
    }
}
