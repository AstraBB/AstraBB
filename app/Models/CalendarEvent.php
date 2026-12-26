<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalendarEvent extends Model
{
    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_PRIVATE = 'private';
    public const VISIBILITY_GROUP = 'group';

    public const RECURRENCE_NONE = 'none';
    public const RECURRENCE_WEEKLY = 'weekly';
    public const RECURRENCE_MONTHLY = 'monthly';
    public const RECURRENCE_YEARLY = 'yearly';

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'event_date',
        'end_date',
        'is_all_day',
        'start_time',
        'end_time',
        'recurrence',
        'recurrence_until',
        'is_public',
        'visibility',
        'user_group_id',
        'thread_id',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'end_date' => 'date',
            'recurrence_until' => 'date',
            'is_all_day' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'user_group_id');
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(Thread::class);
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(CalendarEventRsvp::class);
    }

    public function isVisibleTo(?User $viewer): bool
    {
        $vis = $this->visibility ?: ($this->is_public ? self::VISIBILITY_PUBLIC : self::VISIBILITY_PRIVATE);

        if ($vis === self::VISIBILITY_PUBLIC) {
            return true;
        }

        if ($viewer === null) {
            return false;
        }

        if ($viewer->canModerate() || $viewer->id === $this->user_id) {
            return true;
        }

        if ($vis === self::VISIBILITY_GROUP) {
            return $this->user_group_id !== null && (int) $viewer->user_group_id === (int) $this->user_group_id;
        }

        return false;
    }

    /**
     * Expand bounded occurrence dates within [$windowStart, $windowEnd] (max 60 iterations).
     *
     * @return array<int, Carbon>
     */
    public function occurrenceDatesInWindow(Carbon $windowStart, Carbon $windowEnd): array
    {
        $start = $this->event_date->copy()->startOfDay();
        $end = ($this->end_date && $this->end_date->gte($start))
            ? $this->end_date->copy()->startOfDay()
            : $start->copy();
        $spanDays = max(0, (int) $start->diffInDays($end));
        $recurrence = $this->recurrence ?: self::RECURRENCE_NONE;
        $until = $this->recurrence_until ? $this->recurrence_until->copy()->endOfDay() : $windowEnd->copy()->endOfDay();
        $hardEnd = $until->lt($windowEnd) ? $until : $windowEnd->copy()->endOfDay();

        $dates = [];
        $cursor = $start->copy();
        $guard = 0;

        while ($cursor->lte($hardEnd) && $guard < 120) {
            $guard++;
            $occEnd = $cursor->copy()->addDays($spanDays);
            if ($occEnd->gte($windowStart) && $cursor->lte($windowEnd)) {
                $day = $cursor->copy();
                $dayGuard = 0;
                while ($day->lte($occEnd) && $day->lte($windowEnd) && $dayGuard < 62) {
                    $dayGuard++;
                    if ($day->gte($windowStart)) {
                        $dates[] = $day->copy();
                    }
                    $day->addDay();
                }
            }

            if ($recurrence === self::RECURRENCE_WEEKLY) {
                $cursor->addWeek();
            } elseif ($recurrence === self::RECURRENCE_MONTHLY) {
                $cursor->addMonthNoOverflow();
            } elseif ($recurrence === self::RECURRENCE_YEARLY) {
                $cursor->addYearNoOverflow();
            } else {
                break;
            }
        }

        return $dates;
    }
}
