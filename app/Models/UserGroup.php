<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserGroup extends Model
{
    protected $fillable = [
        'title',
        'singular_title',
        'badge_color',
        'badge_color_dark',
        'can_view_board',
        'can_start_thread',
        'can_reply',
        'can_edit_own_posts',
        'can_delete_own_posts',
        'can_upload_attachments',
        'can_use_pm',
        'can_vote_polls',
        'can_moderate',
        'can_access_acp',
        'is_team',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'can_view_board' => 'boolean',
            'can_start_thread' => 'boolean',
            'can_reply' => 'boolean',
            'can_edit_own_posts' => 'boolean',
            'can_delete_own_posts' => 'boolean',
            'can_upload_attachments' => 'boolean',
            'can_use_pm' => 'boolean',
            'can_vote_polls' => 'boolean',
            'can_moderate' => 'boolean',
            'can_access_acp' => 'boolean',
            'is_team' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (UserGroup $group): void {
            if (\Illuminate\Support\Facades\Schema::hasTable('group_permissions')
                && ! \Illuminate\Support\Facades\DB::table('group_permissions')->where('user_group_id', $group->id)->exists()
            ) {
                \App\Permissions\GroupPermissionSync::seedFromLegacyBooleans($group);
            }
        });

        static::deleted(function (): void {
            \App\Permissions\PermissionResolver::flushCache();
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function ranks(): HasMany
    {
        return $this->hasMany(Rank::class);
    }

    public function resolvedSingularTitle(): string
    {
        $custom = trim((string) ($this->singular_title ?? ''));
        if ($custom !== '') {
            return $custom;
        }

        $lower = mb_strtolower(trim((string) $this->title));

        return match (true) {
            str_contains($lower, 'administrat') => 'Administrator',
            str_contains($lower, 'super-mod') || str_contains($lower, 'super mod') => 'Super-Moderator',
            str_contains($lower, 'moderat') => 'Moderator',
            str_contains($lower, 'registrierte') || str_contains($lower, 'mitglieder') => 'Mitglied',
            str_contains($lower, 'gäste') || $lower === 'gast' => 'Gast',
            default => (string) $this->title,
        };
    }

    public function resolvedLightColor(): string
    {
        $raw = trim((string) ($this->badge_color ?? ''));
        if ($raw === '' || in_array(strtolower($raw), ['#000', '#000000', 'inherit'], true)) {
            return '#061b31';
        }

        return $raw;
    }

    public function resolvedDarkColor(): string
    {
        $custom = trim((string) ($this->badge_color_dark ?? ''));
        if ($custom !== '') {
            return $custom;
        }

        $lower = mb_strtolower(trim((string) $this->title));

        if ($this->can_access_acp || str_contains($lower, 'administrat')) {
            return '#f87171';
        }
        if (str_contains($lower, 'super-mod') || str_contains($lower, 'super mod')) {
            return '#4ade80';
        }
        if ($this->can_moderate || str_contains($lower, 'moderat')) {
            return '#60a5fa';
        }

        $raw = trim((string) ($this->badge_color ?? ''));
        if ($raw === '' || in_array(strtolower($raw), ['#000', '#000000', '#111111', '#061b31'], true)) {
            return '#F1F5F9';
        }

        return '#38bdf8';
    }

    public function roleCssVars(): string
    {
        return '--role-light: '.$this->resolvedLightColor().'; --role-dark: '.$this->resolvedDarkColor().';';
    }

    public function mentionCssVars(): string
    {
        $raw = strtolower(trim((string) ($this->badge_color ?? '')));
        $hasGroupAccent = $raw !== '' && ! in_array($raw, ['#000', '#000000', '#111111', '#061b31', 'inherit'], true);

        $light = $hasGroupAccent ? $this->resolvedLightColor() : '#0069a8';
        $dark = $hasGroupAccent ? $this->resolvedDarkColor() : '#38bdf8';

        return '--mention-light: '.$light.'; --mention-dark: '.$dark.';';
    }
}
