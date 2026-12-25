<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FaqCategory extends Model
{
    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_GUESTS = 'guests';

    public const VISIBILITY_MEMBERS = 'members';

    public const VISIBILITY_TEAM = 'team';

    public const VISIBILITY_GROUPS = 'groups';

    protected $fillable = [
        'slug',
        'title',
        'description',
        'icon',
        'sort_order',
        'is_active',
        'visibility',
        'allowed_group_ids',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'allowed_group_ids' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FaqItem::class, 'faq_category_id')->orderBy('sort_order')->orderBy('id');
    }

    public function isVisibleFor(?User $user): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($user !== null && $user->is_admin) {
            return true;
        }

        return match ($this->visibility ?? self::VISIBILITY_PUBLIC) {
            self::VISIBILITY_GUESTS => $user === null,
            self::VISIBILITY_MEMBERS => $user !== null,
            self::VISIBILITY_TEAM => $user !== null && ($user->canAccessAcp() || (bool) $user->group?->is_team),
            self::VISIBILITY_GROUPS => $this->matchesAllowedGroups($user),
            default => true,
        };
    }

    protected function matchesAllowedGroups(?User $user): bool
    {
        $allowed = array_map('intval', (array) ($this->allowed_group_ids ?? []));
        if ($allowed === [] || $user === null) {
            return false;
        }

        return array_intersect($allowed, $user->allGroupIds()) !== [];
    }
}
