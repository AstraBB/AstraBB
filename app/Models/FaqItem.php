<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FaqItem extends Model
{
    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_GUESTS = 'guests';

    public const VISIBILITY_MEMBERS = 'members';

    public const VISIBILITY_TEAM = 'team';

    public const VISIBILITY_GROUPS = 'groups';

    protected $fillable = [
        'faq_category_id',
        'slug',
        'question',
        'answer_html',
        'sort_order',
        'is_published',
        'visibility',
        'allowed_group_ids',
        'required_module',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'faq_category_id' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
            'allowed_group_ids' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FaqCategory::class, 'faq_category_id');
    }

    public function redirects(): HasMany
    {
        return $this->hasMany(FaqSlugRedirect::class, 'faq_item_id');
    }

    public function publicUrl(): string
    {
        return route('faq').'#'.$this->slug;
    }

    public function isVisibleFor(?User $user, bool $allowUnpublishedForEditors = false): bool
    {
        $canManage = $user !== null && (
            $user->is_admin
            || $user->canPermission('admin.faq.view')
            || $user->canPermission('admin.faq.edit')
            || $user->canPermission('admin.faq.publish')
        );

        if (! $this->is_published) {
            return $allowUnpublishedForEditors && $canManage;
        }

        if ($this->required_module !== null && $this->required_module !== '' && ! Setting::featureEnabled($this->required_module)) {
            return false;
        }

        if ($user !== null && $user->is_admin) {
            return true;
        }

        return match ($this->visibility ?? self::VISIBILITY_PUBLIC) {
            self::VISIBILITY_GUESTS => $user === null || $canManage,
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
