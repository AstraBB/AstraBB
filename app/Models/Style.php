<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Style extends Model
{
    protected $fillable = [
        'name',
        'is_default',
        'is_active',
        'css_vars',
        'bg_images',
        'custom_css',
        'logo_path',
        'icon_pack_dir',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'css_vars' => 'array',
            'bg_images' => 'array',
        ];
    }

    public function resolvedLogoUrl(): ?string
    {
        $raw = trim((string) ($this->logo_path ?? ''));
        if ($raw === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $raw) || str_starts_with($raw, '/')) {
            return $raw;
        }

        if (str_starts_with($raw, 'logos/') && Storage::disk('public')->exists($raw)) {
            return route('logos.show', ['filename' => basename($raw)]);
        }

        if (is_file(public_path($raw))) {
            return asset($raw);
        }

        return null;
    }

    public function templatePack(): ?string
    {
        $raw = trim((string) ($this->resolvedVars()['template_pack'] ?? ''));
        if ($raw === '' || ! preg_match('/^[a-z0-9_-]{1,40}$/i', $raw)) {
            return null;
        }

        return $raw;
    }

    /**
     * Discover available template-pack directories under resources/views/themes/.
     *
     * @return array<string, array{name: string, count: int}>
     */
    public static function availableTemplatePacks(): array
    {
        $root = resource_path('views/themes');
        if (! is_dir($root)) {
            return [];
        }

        $packs = [];
        foreach (scandir($root) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || ! preg_match('/^[a-z0-9_-]{1,40}$/i', $entry)) {
                continue;
            }
            $dir = $root.DIRECTORY_SEPARATOR.$entry;
            if (! is_dir($dir)) {
                continue;
            }

            $count = 0;
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                    $count++;
                }
            }

            $packs[$entry] = [
                'name' => $entry,
                'count' => $count,
            ];
        }

        ksort($packs);

        return $packs;
    }

    public static function resolveActive(): ?self
    {
        if (! Schema::hasTable('styles')) {
            return null;
        }

        $available = static::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $desiredId = session('obb_style_id') ?? Auth::user()?->style_id;
        if ($desiredId) {
            $found = $available->firstWhere('id', (int) $desiredId);
            if ($found !== null) {
                return $found;
            }
        }

        return $available->firstWhere('is_default', true) ?? $available->first();
    }

    /**
     * @return array<string, string>
     */
    public function resolvedVars(): array
    {
        $defaults = [
            'template_pack' => '',
            'shell_max_width' => '100%',
            'content_max_width' => '1160px',
            'page_bg' => '#cdcdcd',
            'content_bg' => '#ffffff',
            'surface_bg' => '#f8f8f8',
            'text_color' => '#000000',
            'link_color' => '#000000',
            'link_hover' => '#b45309',
            'border_outer' => '#333333',
            'border_inner' => '#666666',
            'tabletitle_from' => '#fbd098',
            'tabletitle_mid' => '#fabf79',
            'tabletitle_to' => '#f3b16c',
            'tabletitle_text' => '#000000',
            'tablecat_from' => '#b4b4b4',
            'tablecat_to' => '#ababab',
            'tablecat_text' => '#000000',
            'tablea_bg' => '#f3f3f3',
            'tableb_bg' => '#e8e8e8',
            'header_from' => '#e2e2e2',
            'header_to' => '#dedede',
            'btn_from' => '#ffffff',
            'btn_mid' => '#e4e4e4',
            'btn_to' => '#cfcfcf',
            'btn_text' => '#000000',
            'btn_border' => '#666666',
            'btn_highlight' => '#ffffff',
            'input_bg' => '#ffffff',
            'input_text' => '#000000',
        ];

        return array_merge($defaults, $this->css_vars ?? []);
    }

    /**
     * @return array<string, string>
     */
    public function resolvedBgImages(): array
    {
        $defaults = [
            'page_bg' => '',
            'header_bg' => '',
            'tabletitle_bg' => '',
            'tablecat_bg' => '',
        ];

        return array_merge($defaults, array_map(fn ($v) => (string) ($v ?? ''), $this->bg_images ?? []));
    }

    /**
     * @return array<string, mixed>
     */
    public function toExportArray(): array
    {
        return [
            'format' => 'obb-1.0.0-style-v1',
            'name' => $this->name,
            'logo_path' => $this->logo_path,
            'icon_pack_dir' => $this->icon_pack_dir,
            'css_vars' => $this->resolvedVars(),
            'bg_images' => $this->resolvedBgImages(),
            'custom_css' => $this->custom_css,
        ];
    }
}
