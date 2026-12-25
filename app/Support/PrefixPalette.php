<?php

namespace App\Support;

use App\Models\Board;

/**
 * Semantic, WCAG-AA-calibrated Light & Dark color palette for thread prefixes.
 */
class PrefixPalette
{
    /**
     * @return array<string, array{label: string, light_bg: string, light_text: string, light_border: string, dark_bg: string, dark_text: string, dark_border: string}>
     */
    public static function presets(): array
    {
        return [
            'green' => [
                'label' => 'Grün',
                'light_bg' => '#e8f8ef',
                'light_text' => '#0a6c3a',
                'light_border' => '#b7ebc9',
                'dark_bg' => 'rgba(101, 217, 154, 0.16)',
                'dark_text' => '#65D99A',
                'dark_border' => 'rgba(101, 217, 154, 0.38)',
            ],
            'blue' => [
                'label' => 'Blau (Standard)',
                'light_bg' => '#f0f9ff',
                'light_text' => '#0069a8',
                'light_border' => '#b8e6fe',
                'dark_bg' => 'rgba(0, 188, 255, 0.16)',
                'dark_text' => '#74d4ff',
                'dark_border' => 'rgba(0, 188, 255, 0.38)',
            ],
            'violet' => [
                'label' => 'Violett',
                'light_bg' => '#f2efff',
                'light_text' => '#4931d6',
                'light_border' => '#d8d0ff',
                'dark_bg' => 'rgba(165, 150, 255, 0.18)',
                'dark_text' => '#A596FF',
                'dark_border' => 'rgba(165, 150, 255, 0.42)',
            ],
            'red' => [
                'label' => 'Rot',
                'light_bg' => '#feecec',
                'light_text' => '#b91c1c',
                'light_border' => '#fbc7c7',
                'dark_bg' => 'rgba(255, 133, 133, 0.16)',
                'dark_text' => '#FF8585',
                'dark_border' => 'rgba(255, 133, 133, 0.38)',
            ],
            'teal' => [
                'label' => 'Türkis',
                'light_bg' => '#e6f7f7',
                'light_text' => '#0e6b73',
                'light_border' => '#b2e4e6',
                'dark_bg' => 'rgba(79, 219, 219, 0.16)',
                'dark_text' => '#5EEAD4',
                'dark_border' => 'rgba(79, 219, 219, 0.38)',
            ],
            'pink' => [
                'label' => 'Pink',
                'light_bg' => '#fdecf6',
                'light_text' => '#b0186f',
                'light_border' => '#f9c6e4',
                'dark_bg' => 'rgba(244, 114, 182, 0.18)',
                'dark_text' => '#F472B6',
                'dark_border' => 'rgba(244, 114, 182, 0.40)',
            ],
            'orange' => [
                'label' => 'Orange',
                'light_bg' => '#fff1e6',
                'light_text' => '#b54708',
                'light_border' => '#fed3b0',
                'dark_bg' => 'rgba(251, 169, 98, 0.18)',
                'dark_text' => '#FDBA74',
                'dark_border' => 'rgba(251, 169, 98, 0.40)',
            ],
            'slate' => [
                'label' => 'Neutral',
                'light_bg' => '#f1f5f9',
                'light_text' => '#334155',
                'light_border' => '#d4dee9',
                'dark_bg' => 'rgba(167, 180, 202, 0.16)',
                'dark_text' => '#CBD5E1',
                'dark_border' => 'rgba(167, 180, 202, 0.34)',
            ],
        ];
    }

    public static function resolveColorKey(string $prefix, ?Board $board = null): string
    {
        $presets = static::presets();
        $clean = trim($prefix);

        if ($board !== null && is_array($board->prefix_colors)) {
            foreach ($board->prefix_colors as $pName => $cKey) {
                if (mb_strtolower(trim((string) $pName)) === mb_strtolower($clean) && isset($presets[$cKey])) {
                    return (string) $cKey;
                }
            }
        }

        return 'blue';
    }

    public static function inlineCssVars(string $prefix, ?Board $board = null): string
    {
        $key = static::resolveColorKey($prefix, $board);
        $p = static::presets()[$key] ?? static::presets()['blue'];

        return sprintf(
            '--pfx-l-bg:%s;--pfx-l-fg:%s;--pfx-l-bd:%s;--pfx-d-bg:%s;--pfx-d-fg:%s;--pfx-d-bd:%s;',
            $p['light_bg'],
            $p['light_text'],
            $p['light_border'],
            $p['dark_bg'],
            $p['dark_text'],
            $p['dark_border']
        );
    }
}
