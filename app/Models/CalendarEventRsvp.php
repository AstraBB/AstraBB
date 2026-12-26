<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEventRsvp extends Model
{
    public const STATUS_GOING = 'going';
    public const STATUS_MAYBE = 'maybe';
    public const STATUS_DECLINED = 'declined';

    protected $fillable = [
        'calendar_event_id',
        'user_id',
        'status',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class, 'calendar_event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
