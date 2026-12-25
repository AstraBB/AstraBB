<?php

namespace App\Awards;

use App\Models\User;

interface AwardMetricProviderInterface
{
    public function sourceKey(): string;

    public function sourceLabel(): string;

    public function isAvailable(): bool;

    public function unavailableReason(): ?string;

    /**
     * @return array<string, array{label: string, summary_template: string, unit: string, supports_board_filter?: bool}>
     */
    public function metrics(): array;

    /**
     * Evaluate the metric for the given user. Returns null when the source is unavailable (non-evaluatable).
     *
     * @param  array<string, mixed>  $condition
     */
    public function evaluate(User $user, string $metric, array $condition = []): ?int;
}
