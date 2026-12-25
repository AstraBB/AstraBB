<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomProfileField extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'type',
        'options',
        'placeholder',
        'sort_order',
        'is_active',
        'show_in_postbit',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_in_postbit' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public function parsedOptions(): array
    {
        if (empty($this->options)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $this->options) ?: [])));
    }
}
