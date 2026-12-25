<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaqSlugRedirect extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'old_slug',
        'faq_item_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'faq_item_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(FaqItem::class, 'faq_item_id');
    }
}
