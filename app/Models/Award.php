<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Award extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'icon',
        'color',
        'status',
        'is_secret',
        'grant_mode',
        'rules',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'rules' => 'array',
            'sort_order' => 'integer',
            'is_secret' => 'boolean',
        ];
    }

    public function userAwards(): HasMany
    {
        return $this->hasMany(UserAward::class);
    }

    public function activeUserAwards(): HasMany
    {
        return $this->hasMany(UserAward::class)->whereNull('revoked_at');
    }

    public function isAutomatic(): bool
    {
        return in_array($this->grant_mode, ['automatic', 'both'], true);
    }

    public function isManualAllowed(): bool
    {
        return in_array($this->grant_mode, ['manual', 'both'], true);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $transliterated = str_replace(
            ['Ä', 'Ö', 'Ü', 'ä', 'ö', 'ü', 'ß'],
            ['Ae', 'Oe', 'Ue', 'ae', 'oe', 'ue', 'ss'],
            $name
        );
        $base = Str::slug($transliterated) ?: 'auszeichnung';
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

    public function renderIconSvg(string $class = 'w-4 h-4'): \Illuminate\Support\HtmlString
    {
        $key = array_key_exists((string) $this->icon, \App\Support\BoardIcons::catalog())
            ? (string) $this->icon
            : 'star';

        return \App\Support\BoardIcons::svg($key, $class, 1.9);
    }
}
