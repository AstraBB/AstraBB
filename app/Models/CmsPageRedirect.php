<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsPageRedirect extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'old_slug',
        'custom_page_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(CustomPage::class, 'custom_page_id');
    }
}
