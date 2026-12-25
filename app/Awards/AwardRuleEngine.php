<?php

namespace App\Awards;

use App\Models\User;

class AwardRuleEngine
{
    /** @var array<string, AwardMetricProviderInterface> */
    private array $providers = [];

    public function __construct()
    {
        $this->registerProvider(new CoreAwardMetricProvider);
        $this->registerProvider(new ThanksAwardMetricProvider);
    }

    public function registerProvider(AwardMetricProviderInterface $provider): void
    {
        $this->providers[$provider->sourceKey()] = $provider;
    }

    /**
     * @return array<string, AwardMetricProviderInterface>
     */
    public function providers(): array
    {
        return $this->providers;
    }

    public function provider(string $sourceKey): ?AwardMetricProviderInterface
    {
        return $this->providers[$sourceKey] ?? null;
    }

    /**
     * Flat catalog of all registered metrics (with availability flag) for the ACP rule editor.
     *
     * @return array<string, array{source: string, source_label: string, available: bool, unavailable_reason: ?string, metrics: array<string, array<string, mixed>>}>
     */
    public function catalog(): array
    {
        $out = [];
        foreach ($this->providers as $key => $provider) {
            $out[$key] = [
                'source' => $key,
                'source_label' => $provider->sourceLabel(),
                'available' => $provider->isAvailable(),
                'unavailable_reason' => $provider->unavailableReason(),
                'metrics' => $provider->metrics(),
            ];
        }

        return $out;
    }

    /**
     * Validate and normalize a rule tree submitted from the ACP.
     *
     * @return array{valid: bool, rules: ?array<string, mixed>, error: ?string}
     */
    public function validateRules(?array $raw, int $depth = 0): array
    {
        if (! is_array($raw)) {
            return ['valid' => false, 'rules' => null, 'error' => 'Mindestens eine Bedingung ist für automatische Vergaben erforderlich.'];
        }

        $match = ($raw['match'] ?? 'all') === 'any' ? 'any' : 'all';
        $items = $raw['conditions'] ?? [];
        if (! is_array($items) || $items === []) {
            return ['valid' => false, 'rules' => null, 'error' => 'Eine Bedingungsgruppe darf nicht leer sein.'];
        }

        $normalized = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $type = (string) ($item['type'] ?? 'metric');
            if ($type === 'group') {
                if ($depth >= 1) {
                    return ['valid' => false, 'rules' => null, 'error' => 'Es wird maximal eine Verschachtelungsebene für Bedingungsgruppen unterstützt.'];
                }
                $sub = $this->validateRules($item, $depth + 1);
                if (! $sub['valid']) {
                    return $sub;
                }
                $normalized[] = array_merge(['type' => 'group'], $sub['rules']);
                continue;
            }

            $source = trim((string) ($item['source'] ?? ''));
            $metric = trim((string) ($item['metric'] ?? ''));
            $operator = (string) ($item['operator'] ?? 'gte');
            $value = filter_var($item['value'] ?? null, FILTER_VALIDATE_INT);

            $provider = $this->provider($source);
            if ($provider === null || ! array_key_exists($metric, $provider->metrics())) {
                return ['valid' => false, 'rules' => null, 'error' => 'Unbekannte Kennzahl in den Bedingungen: '.$source.'.'.$metric];
            }

            if ($operator !== 'gte') {
                return ['valid' => false, 'rules' => null, 'error' => 'Nicht erlaubter Vergleichsoperator.'];
            }

            if ($value === false || $value < 1 || $value > 1000000) {
                return ['valid' => false, 'rules' => null, 'error' => 'Zielwerte müssen positive ganze Zahlen (mindestens 1) sein.'];
            }

            $entry = [
                'type' => 'metric',
                'source' => $source,
                'metric' => $metric,
                'operator' => 'gte',
                'value' => (int) $value,
            ];

            if (! empty($item['board_ids']) && is_array($item['board_ids'])) {
                $entry['board_ids'] = array_values(array_unique(array_filter(array_map('intval', $item['board_ids']), fn (int $id): bool => $id > 0)));
            }

            $normalized[] = $entry;
        }

        if ($normalized === []) {
            return ['valid' => false, 'rules' => null, 'error' => 'Mindestens eine gültige Bedingung ist erforderlich.'];
        }

        return [
            'valid' => true,
            'rules' => [
                'match' => $match,
                'conditions' => $normalized,
            ],
            'error' => null,
        ];
    }

    /**
     * Evaluate a rule tree with tri-state logic:
     * true  = satisfied
     * false = not satisfied
     * null  = non-evaluatable (missing/disabled source blocked resolution)
     */
    public function evaluate(User $user, ?array $rules): ?bool
    {
        if (! is_array($rules) || empty($rules['conditions'])) {
            return false;
        }

        $match = ($rules['match'] ?? 'all') === 'any' ? 'any' : 'all';
        $hasUnknown = false;

        foreach ($rules['conditions'] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $result = (($item['type'] ?? 'metric') === 'group')
                ? $this->evaluate($user, $item)
                : $this->evaluateMetricCondition($user, $item);

            if ($match === 'all') {
                if ($result === false) {
                    return false;
                }
                if ($result === null) {
                    $hasUnknown = true;
                }
            } else {
                // 'any' (OR): a single proven true branch satisfies the group even if another branch is unavailable!
                if ($result === true) {
                    return true;
                }
                if ($result === null) {
                    $hasUnknown = true;
                }
            }
        }

        if ($match === 'all') {
            return $hasUnknown ? null : true;
        }

        return $hasUnknown ? null : false;
    }

    private function evaluateMetricCondition(User $user, array $condition): ?bool
    {
        $source = (string) ($condition['source'] ?? '');
        $metric = (string) ($condition['metric'] ?? '');
        $target = (int) ($condition['value'] ?? 0);

        $provider = $this->provider($source);
        if ($provider === null || ! $provider->isAvailable()) {
            return null;
        }

        $actual = $provider->evaluate($user, $metric, $condition);
        if ($actual === null) {
            return null;
        }

        return $actual >= $target;
    }

    /**
     * Collect human-readable reasons for any unavailable module dependencies in a rule tree.
     *
     * @return list<string>
     */
    public function missingDependencies(?array $rules): array
    {
        if (! is_array($rules) || empty($rules['conditions'])) {
            return [];
        }

        $missing = [];
        $walk = function (array $node) use (&$walk, &$missing): void {
            foreach ((array) ($node['conditions'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                if (($item['type'] ?? 'metric') === 'group') {
                    $walk($item);
                    continue;
                }
                $source = (string) ($item['source'] ?? '');
                $provider = $this->provider($source);
                if ($provider === null) {
                    $missing['Unbekannte Quelle ('.$source.')'] = true;
                } elseif (! $provider->isAvailable()) {
                    $missing[$provider->unavailableReason() ?? ($provider->sourceLabel().' deaktiviert')] = true;
                }
            }
        };

        $walk($rules);

        return array_keys($missing);
    }

    public function usesSource(?array $rules, string $sourceKey): bool
    {
        if (! is_array($rules) || empty($rules['conditions'])) {
            return false;
        }

        foreach ($rules['conditions'] as $item) {
            if (! is_array($item)) {
                continue;
            }
            if (($item['type'] ?? 'metric') === 'group') {
                if ($this->usesSource($item, $sourceKey)) {
                    return true;
                }
            } elseif (($item['source'] ?? '') === $sourceKey) {
                return true;
            }
        }

        return false;
    }

    public function describeRules(?array $rules): string
    {
        if (! is_array($rules) || empty($rules['conditions'])) {
            return 'Keine automatische Regel';
        }

        $joiner = (($rules['match'] ?? 'all') === 'any') ? ' ODER ' : ' UND ';
        $parts = [];

        foreach ($rules['conditions'] as $item) {
            if (! is_array($item)) {
                continue;
            }
            if (($item['type'] ?? 'metric') === 'group') {
                $parts[] = '('.$this->describeRules($item).')';
                continue;
            }

            $source = (string) ($item['source'] ?? '');
            $metric = (string) ($item['metric'] ?? '');
            $val = (int) ($item['value'] ?? 0);
            $provider = $this->provider($source);
            $meta = $provider?->metrics()[$metric] ?? null;

            if ($meta !== null) {
                $formattedVal = number_format($val, 0, ',', '.');
                $langKey = 'astrabb.award_summary.'.$metric;
                if (\Illuminate\Support\Facades\Lang::has($langKey)) {
                    $text = trans_choice($langKey, $val, ['value' => $formattedVal]);
                } else {
                    $text = str_replace(':value', $formattedVal, $meta['summary_template']);
                }
                if ($source !== 'core') {
                    $text = $provider->sourceLabel().': '.$text;
                }
                $parts[] = $text;
            } else {
                $parts[] = $source.'.'.$metric.' >= '.$val;
            }
        }

        return implode($joiner, $parts);
    }
}
