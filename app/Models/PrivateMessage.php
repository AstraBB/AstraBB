<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrivateMessage extends Model
{
    protected $fillable = [
        'sender_id',
        'recipient_id',
        'subject',
        'body',
        'is_read',
        'is_system',
        'read_at',
        'sender_deleted',
        'recipient_deleted',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'is_system' => 'boolean',
            'read_at' => 'datetime',
            'sender_deleted' => 'boolean',
            'recipient_deleted' => 'boolean',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
