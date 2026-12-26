<?php

namespace App\Awards;

use App\Models\Award;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserAward;
use App\Models\UserNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class AwardService
{
    public function __construct(
        private readonly AwardRuleEngine $engine = new AwardRuleEngine,
    ) {}

    public function engine(): AwardRuleEngine
    {
        return $this->engine;
    }

    /**
     * Compute honest, measurable progress for a user toward an automatic award.
     * Never invents fake percentages for manual or unavailable-module awards.
     *
     * @return array{measurable: bool, pct: int, current: ?int, target: ?int, label: ?string}
     */
    public function progressForUser(Award $award, User $user): array
    {
        if (! $award->isAutomatic() || ! is_array($award->rules) || empty($award->rules['conditions'])) {
            return ['measurable' => false, 'pct' => 0, 'current' => null, 'target' => null, 'label' => 'Manuelle Vergabe'];
        }

        $match = ($award->rules['match'] ?? 'all') === 'any' ? 'any' : 'all';
        $ratios = [];
        $singleCurrent = null;
        $singleTarget = null;

        foreach ((array) $award->rules['conditions'] as $cond) {
            if (! is_array($cond) || ($cond['type'] ?? 'metric') !== 'metric') {
                continue;
            }
            $provider = $this->engine->provider((string) ($cond['source'] ?? ''));
            if ($provider === null || ! $provider->isAvailable()) {
                return ['measurable' => false, 'pct' => 0, 'current' => null, 'target' => null, 'label' => null];
            }
            $target = max(1, (int) ($cond['value'] ?? 1));
            $evaluated = $provider->evaluate($user, (string) ($cond['metric'] ?? ''), $cond);
            if ($evaluated === null) {
                return ['measurable' => false, 'pct' => 0, 'current' => null, 'target' => null, 'label' => null];
            }
            $current = $evaluated;
            $ratios[] = min(1.0, max(0.0, $current / $target));
            if (count($ratios) === 1) {
                $singleCurrent = min($current, $target);
                $singleTarget = $target;
            }
        }

        if ($ratios === []) {
            return ['measurable' => false, 'pct' => 0, 'current' => null, 'target' => null, 'label' => null];
        }

        $combined = $match === 'any'
            ? max($ratios)
            : (array_sum($ratios) / count($ratios));

        $pct = (int) round($combined * 100);
        $label = count($ratios) === 1 && $singleCurrent !== null && $singleTarget !== null
            ? number_format($singleCurrent, 0, ',', '.').' / '.number_format($singleTarget, 0, ',', '.')
            : $pct.' %';

        return [
            'measurable' => true,
            'pct' => $pct,
            'current' => count($ratios) === 1 ? $singleCurrent : null,
            'target' => count($ratios) === 1 ? $singleTarget : null,
            'label' => $label,
        ];
    }

    public static function isEnabled(): bool
    {
        return Schema::hasTable('awards')
            && Schema::hasTable('user_awards')
            && Setting::featureEnabled('feature_awards');
    }

    /**
     * Install all 16 default awards ONCE on fresh installation or first module migration.
     * Never recreates deleted defaults or overwrites edited definitions on subsequent updates.
     */
    public function seedDefaultAwardsOnce(): void
    {
        if (! Schema::hasTable('awards') || ! Schema::hasTable('settings')) {
            return;
        }

        if (Setting::getValue('awards_defaults_seeded') === '1') {
            return;
        }

        foreach (self::defaultDefinitions() as $idx => $def) {
            Award::query()->firstOrCreate(
                ['slug' => $def['slug']],
                [
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'icon' => $def['icon'],
                    'color' => $def['color'],
                    'status' => 'active',
                    'grant_mode' => $def['grant_mode'],
                    'rules' => $def['rules'],
                    'sort_order' => ($idx + 1) * 10,
                ]
            );
        }

        Setting::setValue('awards_defaults_seeded', '1', 'internal', 'Standard-Auszeichnungen installiert', 'boolean');
    }

    /**
     * Evaluate all active automatic awards for a single user.
     * Returns number of newly granted awards.
     */
    public function evaluateUser(User $user, bool $notify = true, ?string $onlySource = null): int
    {
        if (! self::isEnabled() || $user->is_banned) {
            return 0;
        }

        $awards = Award::query()
            ->where('status', 'active')
            ->whereIn('grant_mode', ['automatic', 'both'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($awards->isEmpty()) {
            return 0;
        }

        $existing = UserAward::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('award_id');

        $granted = 0;

        foreach ($awards as $award) {
            if ($onlySource !== null && ! $this->engine->usesSource($award->rules, $onlySource)) {
                continue;
            }

            /** @var UserAward|null $record */
            $record = $existing->get($award->id);
            if ($record !== null) {
                // Already actively granted OR manually revoked with auto-regrant block
                if (! $record->isRevoked() || $record->block_auto_regrant) {
                    continue;
                }
            }

            if ($this->engine->evaluate($user, $award->rules) !== true) {
                continue;
            }

            if ($this->persistAutoGrant($award, $user, $notify ? 'automatic' : 'backfill', $notify)) {
                $granted++;
            }
        }

        return $granted;
    }

    /**
     * Resumable chunked batch recalculation for existing members (default: silent, no notification wave).
     */
    public function recalculateAll(bool $notify = false, ?string $onlySource = null): int
    {
        if (! self::isEnabled()) {
            return 0;
        }

        $totalGranted = 0;
        User::query()
            ->where('is_banned', false)
            ->orderBy('id')
            ->chunkById(50, function ($users) use (&$totalGranted, $notify, $onlySource): void {
                foreach ($users as $user) {
                    $totalGranted += $this->evaluateUser($user, $notify, $onlySource);
                }
            });

        return $totalGranted;
    }

    public function grantManual(Award $award, User $user, User $actor, ?string $reason = null, bool $notify = true): UserAward
    {
        $existing = UserAward::query()
            ->where('user_id', $user->id)
            ->where('award_id', $award->id)
            ->first();

        $wasActive = $existing !== null && ! $existing->isRevoked();

        $record = UserAward::query()->updateOrCreate(
            ['user_id' => $user->id, 'award_id' => $award->id],
            [
                'source' => 'manual',
                'granted_by_user_id' => $actor->id,
                'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
                'snapshot_description' => $award->description,
                'granted_at' => now(),
                'revoked_at' => null,
                'revoked_by_user_id' => null,
                'revoke_reason' => null,
                'block_auto_regrant' => false,
            ]
        );

        if ($notify && ! $wasActive && self::isEnabled()) {
            UserNotification::notifyUser(
                $user,
                'award',
                'Neue Auszeichnung erhalten: '.$award->name,
                $award->description,
                route('members.show', $user),
                $actor->id !== $user->id ? $actor : null
            );
        }

        return $record;
    }

    public function revokeManual(Award $award, User $user, User $actor, ?string $reason = null): bool
    {
        $record = UserAward::query()
            ->where('user_id', $user->id)
            ->where('award_id', $award->id)
            ->whereNull('revoked_at')
            ->first();

        if ($record === null) {
            return false;
        }

        $record->update([
            'revoked_at' => now(),
            'revoked_by_user_id' => $actor->id,
            'revoke_reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            'block_auto_regrant' => true,
        ]);

        return true;
    }

    public function unblockAutoGrant(Award $award, User $user): bool
    {
        return UserAward::query()
            ->where('user_id', $user->id)
            ->where('award_id', $award->id)
            ->whereNotNull('revoked_at')
            ->delete() > 0;
    }

    private function persistAutoGrant(Award $award, User $user, string $source, bool $notify): bool
    {
        try {
            $existing = UserAward::query()
                ->where('user_id', $user->id)
                ->where('award_id', $award->id)
                ->first();

            if ($existing !== null) {
                if (! $existing->isRevoked() || $existing->block_auto_regrant) {
                    return false;
                }
                $existing->update([
                    'source' => $source,
                    'snapshot_description' => $award->description,
                    'granted_at' => now(),
                    'revoked_at' => null,
                    'revoked_by_user_id' => null,
                    'revoke_reason' => null,
                ]);
            } else {
                UserAward::query()->create([
                    'user_id' => $user->id,
                    'award_id' => $award->id,
                    'source' => $source,
                    'snapshot_description' => $award->description,
                    'granted_at' => now(),
                    'block_auto_regrant' => false,
                ]);
            }
        } catch (QueryException) {
            // Concurrent duplicate grant caught cleanly by unique (user_id, award_id)
            return false;
        }

        if ($notify) {
            UserNotification::notifyUser(
                $user,
                'award',
                'Neue Auszeichnung erhalten: '.$award->name,
                $award->description,
                route('members.show', $user),
                null
            );
        }

        return true;
    }

    /**
     * Exact 16 starter award definitions for every fresh installation.
     *
     * @return list<array<string, mixed>>
     */
    public static function defaultDefinitions(): array
    {
        $single = static fn (string $source, string $metric, int $value): array => [
            'match' => 'all',
            'conditions' => [
                ['type' => 'metric', 'source' => $source, 'metric' => $metric, 'operator' => 'gte', 'value' => $value],
            ],
        ];

        return [
            [
                'slug' => 'erster-funke',
                'name' => 'Erster Funke',
                'description' => 'Dein erster Beitrag ist online.',
                'icon' => 'sparkles',
                'color' => '#0ea5e9',
                'grant_mode' => 'automatic',
                'rules' => $single('core', 'posts_count', 1),
            ],
            [
                'slug' => 'aktiv-dabei',
                'name' => 'Aktiv dabei',
                'description' => 'Schon 10 Beiträge geschrieben.',
                'icon' => 'star',
                'color' => '#00a6f4',
                'grant_mode' => 'automatic',
                'rules' => $single('core', 'posts_count', 10),
            ],
            [
                'slug' => 'impulsgeber',
                'name' => 'Impulsgeber',
                'description' => '5 Diskussionen angestoßen.',
                'icon' => 'lightbulb',
                'color' => '#ff6118',
                'grant_mode' => 'automatic',
                'rules' => $single('core', 'threads_started', 5),
            ],
            [
                'slug' => 'eisbrecher',
                'name' => 'Eisbrecher',
                'description' => 'Fünfmal die erste Antwort geliefert.',
                'icon' => 'snowflake',
                'color' => '#06b6d4',
                'grant_mode' => 'automatic',
                'rules' => $single('core', 'first_replies_other_threads', 5),
            ],
            [
                'slug' => 'gespraechsstoff',
                'name' => 'Gesprächsstoff',
                'description' => 'Dein Thema hat 10 Leute ins Gespräch gebracht.',
                'icon' => 'messages-square',
                'color' => '#6366f1',
                'grant_mode' => 'automatic',
                'rules' => $single('core', 'max_distinct_repliers_in_own_thread', 10),
            ],
            [
                'slug' => 'stammgast',
                'name' => 'Stammgast',
                'description' => 'An 30 Tagen mitdiskutiert.',
                'icon' => 'calendar',
                'color' => '#14b8a6',
                'grant_mode' => 'automatic',
                'rules' => $single('core', 'active_days', 30),
            ],
            [
                'slug' => 'querbeet',
                'name' => 'Querbeet',
                'description' => 'In fünf Foren mitgemischt.',
                'icon' => 'signpost',
                'color' => '#10b981',
                'grant_mode' => 'automatic',
                'rules' => $single('core', 'distinct_counting_boards', 5),
            ],
            [
                'slug' => 'comeback',
                'name' => 'Comeback',
                'description' => 'Nach einer Pause wieder am Start.',
                'icon' => 'rotate-ccw',
                'color' => '#f59e0b',
                'grant_mode' => 'automatic',
                'rules' => $single('core', 'max_comeback_gap_days', 90),
            ],
            [
                'slug' => 'inventar',
                'name' => 'Inventar',
                'description' => 'Seit einem Jahr dabei und immer noch aktiv.',
                'icon' => 'armchair',
                'color' => '#8b5cf6',
                'grant_mode' => 'automatic',
                'rules' => [
                    'match' => 'all',
                    'conditions' => [
                        ['type' => 'metric', 'source' => 'core', 'metric' => 'membership_years', 'operator' => 'gte', 'value' => 1],
                        ['type' => 'metric', 'source' => 'core', 'metric' => 'active_days', 'operator' => 'gte', 'value' => 30],
                    ],
                ],
            ],
            [
                'slug' => 'urgestein',
                'name' => 'Urgestein',
                'description' => 'Seit fünf Jahren Teil der Community.',
                'icon' => 'mountain',
                'color' => '#e8a30b',
                'grant_mode' => 'automatic',
                'rules' => $single('core', 'membership_years', 5),
            ],
            [
                'slug' => 'danke-sagen',
                'name' => 'Danke sagen',
                'description' => 'Zehn Leuten eine Freude gemacht.',
                'icon' => 'heart',
                'color' => '#ec4899',
                'grant_mode' => 'automatic',
                'rules' => $single('thanks', 'distinct_thanked_users', 10),
            ],
            [
                'slug' => 'hilfsbereit',
                'name' => 'Hilfsbereit',
                'description' => '10 Bedankungen erhalten.',
                'icon' => 'hand-helping',
                'color' => '#00b261',
                'grant_mode' => 'automatic',
                'rules' => $single('thanks', 'thanks_received', 10),
            ],
            [
                'slug' => 'volltreffer',
                'name' => 'Volltreffer',
                'description' => 'Ein Beitrag, fünf Fans.',
                'icon' => 'target',
                'color' => '#ef4444',
                'grant_mode' => 'automatic',
                'rules' => $single('thanks', 'max_distinct_thankers_single_post', 5),
            ],
            [
                'slug' => 'geheimtipp',
                'name' => 'Geheimtipp',
                'description' => 'Gleich mehrfach weitergeholfen.',
                'icon' => 'gem',
                'color' => '#a855f7',
                'grant_mode' => 'automatic',
                'rules' => $single('thanks', 'posts_with_3_plus_thankers', 5),
            ],
            [
                'slug' => 'publikumsliebling',
                'name' => 'Publikumsliebling',
                'description' => 'Deine Themen kommen an.',
                'icon' => 'trophy',
                'color' => '#f97316',
                'grant_mode' => 'automatic',
                'rules' => [
                    'match' => 'all',
                    'conditions' => [
                        ['type' => 'metric', 'source' => 'core', 'metric' => 'threads_started', 'operator' => 'gte', 'value' => 5],
                        ['type' => 'metric', 'source' => 'thanks', 'metric' => 'distinct_thankers', 'operator' => 'gte', 'value' => 10],
                    ],
                ],
            ],
            [
                'slug' => 'goldener-stern',
                'name' => 'Goldener Stern',
                'description' => 'Für außergewöhnliches Engagement und besondere Verdienste um die Community.',
                'icon' => 'star',
                'color' => '#eab308',
                'grant_mode' => 'manual',
                'rules' => null,
            ],
        ];
    }
}
