<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bounded, idempotent transition migration for existing installations upgrading to AstraBB.
 *
 * Updates ONLY unmodified system default styles, template_pack keys, and unmodified
 * default board settings. Custom operator board names, custom styles, and all user
 * content (posts, threads, PMs, uploads) remain completely untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Update system-shipped default style names & template_pack JSON value safely
        if (Schema::hasTable('styles')) {
            $styleNameMap = [
                'OriginBB V1' => 'AstraBB V1',
                'OriginBB Classic Orange' => 'AstraBB Classic Orange',
                'OriginBB Atelier' => 'AstraBB Atelier',
                'OriginBB Nova' => 'AstraBB Nova',
            ];

            $styles = DB::table('styles')->get(['id', 'name', 'css_vars', 'logo_path']);
            foreach ($styles as $style) {
                $updates = [];

                if (isset($styleNameMap[$style->name])) {
                    $updates['name'] = $styleNameMap[$style->name];
                }

                if (is_string($style->css_vars) && $style->css_vars !== '') {
                    $vars = json_decode($style->css_vars, true);
                    if (is_array($vars) && ($vars['template_pack'] ?? null) === 'origin-v1') {
                        $vars['template_pack'] = 'astra-v1';
                        $updates['css_vars'] = json_encode($vars, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    }
                }

                if ($style->logo_path === 'images/originbb-logo.png' || $style->logo_path === '/images/originbb-logo.png') {
                    $updates['logo_path'] = null;
                }

                if ($updates !== []) {
                    $updates['updated_at'] = now();
                    DB::table('styles')->where('id', $style->id)->update($updates);
                }
            }
        }

        // 2. Update ONLY unmodified system default settings (never overwrite custom operator titles)
        if (Schema::hasTable('settings')) {
            $exactSettingMap = [
                'board_title' => [
                    'OriginBB' => 'AstraBB',
                    'OriginBB 1.0.0' => 'AstraBB 1.0.0',
                ],
                'board_subtitle' => [
                    'Austausch, Hilfe und Diskussionen rund um OriginBB' => 'Austausch, Hilfe und Diskussionen rund um AstraBB',
                ],
            ];

            foreach ($exactSettingMap as $key => $valueMap) {
                $row = DB::table('settings')->where('key', $key)->first(['value']);
                if ($row !== null && isset($valueMap[$row->value])) {
                    DB::table('settings')->where('key', $key)->update([
                        'value' => $valueMap[$row->value],
                        'updated_at' => now(),
                    ]);
                }
            }

            // Update default rules_text header only if it contains the unmodified default header
            $rules = DB::table('settings')->where('key', 'rules_text')->first(['value']);
            if ($rules !== null && is_string($rules->value) && str_contains($rules->value, '[b]Forenregeln – OriginBB 1.0.0[/b]')) {
                DB::table('settings')->where('key', 'rules_text')->update([
                    'value' => str_replace('[b]Forenregeln – OriginBB 1.0.0[/b]', '[b]Forenregeln – AstraBB 1.0.0[/b]', $rules->value),
                    'updated_at' => now(),
                ]);
            }

            // Update system setting label if present
            DB::table('settings')
                ->where('key', 'installed_version')
                ->where('label', 'Installierte OriginBB-Version')
                ->update(['label' => 'Installierte AstraBB-Version', 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: do not revert rebranded operator data
    }
};
