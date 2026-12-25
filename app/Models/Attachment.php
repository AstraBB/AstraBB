<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    protected $fillable = [
        'post_id',
        'user_id',
        'original_name',
        'stored_path',
        'mime_type',
        'size_bytes',
        'downloads_count',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isImage(): bool
    {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];
        if ($this->mime_type && in_array(strtolower($this->mime_type), $allowedMimes, true)) {
            return true;
        }

        $ext = strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    }

    public function previewUrl(): string
    {
        return route('attachments.preview', $this);
    }

    public function humanSize(): string
    {
        if ($this->size_bytes >= 1048576) {
            return number_format($this->size_bytes / 1048576, 2, ',', '.').' MB';
        }

        if ($this->size_bytes >= 1024) {
            return number_format($this->size_bytes / 1024, 1, ',', '.').' KB';
        }

        return $this->size_bytes.' Bytes';
    }
}
