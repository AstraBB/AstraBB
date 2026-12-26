<?php

namespace App\Updater;

use App\Models\Setting;

/**
 * Versioned, idempotent upgrade steps for data transformations across AstraBB releases.
 * Never re-runs completed steps and never invokes CleanInstallSeeder.
 */
class UpgradeStepRegistry
{
    /**
     * Define versioned upgrade callbacks here when a future release needs data migrations
     * beyond standard Laravel schema migrations.
     *
     * @return array<string, array{version: string, description: string, handler: callable}>
     */
    public static function steps(): array
    {
        return [
            // Example for future releases:
            // '1.0.1-normalize-foo' => [
            //     'version' => '1.0.1',
            //     'description' => 'Normalisiert Beispiel-Daten',
            //     'handler' => fn () => ...,
            // ],
        ];
    }

    /**
     * Execute all pending idempotent upgrade steps up to $targetVersion.
     *
     * @return list<string> Executed step keys
     */
    public static function runPending(string $targetVersion): array
    {
        $completedRaw = Setting::getValue('completed_upgrade_steps', '[]');
        $completed = json_decode((string) $completedRaw, true);
        if (! is_array($completed)) {
            $completed = [];
        }

        $executed = [];

        foreach (static::steps() as $stepKey => $spec) {
            if (in_array($stepKey, $completed, true)) {
                continue;
            }
            if (version_compare((string) $spec['version'], $targetVersion, '>')) {
                continue;
            }

            ($spec['handler'])();
            $completed[] = $stepKey;
            $executed[] = $stepKey;
        }

        if ($executed !== []) {
            Setting::setValue('completed_upgrade_steps', (string) json_encode(array_values(array_unique($completed))), 'internal');
        }

        return $executed;
    }
}
