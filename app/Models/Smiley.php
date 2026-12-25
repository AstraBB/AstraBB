<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Smiley extends Model
{
    protected $table = 'smilies';

    protected $fillable = [
        'code',
        'title',
        'fallback_glyph',
        'image_path',
        'sort_order',
    ];

    /**
     * @return Collection<int, object{id: int, code: string, title: string, fallback_glyph: string, image_path: ?string, sort_order: int}>
     */
    public static function allCached(): Collection
    {
        if (! Schema::hasTable('smilies')) {
            return collect();
        }

        /** @var array<int, array{id: int, code: string, title: string, fallback_glyph: string, image_path: ?string, sort_order: int}> $rows */
        $rows = Cache::remember('obb.smilies.list', 300, function (): array {
            return static::query()
                ->orderBy('sort_order')
                ->get(['id', 'code', 'title', 'fallback_glyph', 'image_path', 'sort_order'])
                ->toArray();
        });

        return collect($rows)->map(fn (array $row): object => (object) $row);
    }

    public static function forgetCache(): void
    {
        Cache::forget('obb.smilies.list');
        Cache::forget('obb.smilies');
    }
}
