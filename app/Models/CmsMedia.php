<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsMedia extends Model
{
    protected $table = 'cms_media';

    protected $fillable = [
        'uuid',
        'original_name',
        'display_name',
        'stored_path',
        'mime_type',
        'file_type',
        'collection',
        'asset_version',
        'size_bytes',
        'width',
        'height',
        'alt_text',
        'caption',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'asset_version' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return $this->file_type === 'image' && str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Stable public serving URL by UUID so display_name changes never break embedded media.
     */
    public function url(): string
    {
        $base = route('cms.media.show', ['uuid' => $this->uuid], false);
        $ver = (int) ($this->asset_version ?? 1);

        return $ver > 1 ? $base.'?v='.$ver : $base;
    }

    public function absoluteUrl(): string
    {
        return route('cms.media.show', ['uuid' => $this->uuid]);
    }

    public function humanSize(): string
    {
        $bytes = max(0, (int) $this->size_bytes);
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return number_format($bytes / 1048576, 2, ',', '.').' MB';
    }

    /**
     * Locate all CMS pages (published, drafts, cover/OG images) and recent revisions referencing this media item.
     *
     * @return list<array{type: string, id: int, title: string, status: string, url: string|null}>
     */
    public function findUsages(): array
    {
        $usages = [];
        $needle = '/media/'.$this->uuid;
        $altNeedle = $this->uuid;

        $pages = CustomPage::withTrashed()
            ->where(function ($q) use ($needle, $altNeedle): void {
                $q->where('cover_image_id', $this->id)
                    ->orWhere('og_image_id', $this->id)
                    ->orWhere('content', 'like', '%'.$needle.'%')
                    ->orWhere('draft_content', 'like', '%'.$needle.'%')
                    ->orWhere('content', 'like', '%'.$altNeedle.'%')
                    ->orWhere('draft_content', 'like', '%'.$altNeedle.'%');
            })
            ->get(['id', 'slug', 'title', 'status', 'deleted_at']);

        foreach ($pages as $p) {
            $statusLabel = $p->trashed() ? 'Papierkorb' : match ($p->status) {
                'published' => 'Veröffentlicht',
                'unpublished' => 'Nicht veröffentlicht',
                default => 'Entwurf',
            };
            $usages[] = [
                'type' => 'page',
                'id' => $p->id,
                'title' => $p->title,
                'status' => $statusLabel,
                'url' => $p->trashed() ? null : route('acp.pages.edit', $p),
            ];
        }

        $revisions = CmsPageRevision::query()
            ->with('page:id,slug,title')
            ->where('content', 'like', '%'.$altNeedle.'%')
            ->latest('id')
            ->limit(15)
            ->get();

        foreach ($revisions as $rev) {
            $usages[] = [
                'type' => 'revision',
                'id' => $rev->id,
                'title' => ($rev->page?->title ?? 'Seite #'.$rev->custom_page_id).' (Revision #'.$rev->revision_number.')',
                'status' => 'Revision',
                'url' => $rev->page ? route('acp.pages.edit', $rev->page) : null,
            ];
        }

        return $usages;
    }
}
