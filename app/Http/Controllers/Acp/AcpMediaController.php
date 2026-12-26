<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CmsMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AcpMediaController extends Controller
{
    /**
     * Strict server-side MIME -> extension allowlist (actual file content verified via finfo).
     *
     * @var array<string, array{ext: string, type: string}>
     */
    protected const ALLOWED_MIMES = [
        'image/jpeg' => ['ext' => 'jpg', 'type' => 'image'],
        'image/png' => ['ext' => 'png', 'type' => 'image'],
        'image/gif' => ['ext' => 'gif', 'type' => 'image'],
        'image/webp' => ['ext' => 'webp', 'type' => 'image'],
        'image/svg+xml' => ['ext' => 'svg', 'type' => 'image'],
        'application/pdf' => ['ext' => 'pdf', 'type' => 'document'],
        'text/plain' => ['ext' => 'txt', 'type' => 'document'],
        'application/zip' => ['ext' => 'zip', 'type' => 'document'],
    ];

    protected const MAX_BYTES = 10 * 1024 * 1024; // 10 MB

    public function index(Request $request): View
    {
        $query = CmsMedia::query()->with('uploader:id,name');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('display_name', 'like', '%'.$search.'%')
                    ->orWhere('original_name', 'like', '%'.$search.'%')
                    ->orWhere('alt_text', 'like', '%'.$search.'%');
            });
        }

        $type = (string) $request->query('type', 'all');
        if (in_array($type, ['image', 'document'], true)) {
            $query->where('file_type', $type);
        }

        $collection = trim((string) $request->query('collection', ''));
        if ($collection !== '' && \Illuminate\Support\Facades\Schema::hasColumn('cms_media', 'collection')) {
            $query->where('collection', $collection);
        }

        $sort = (string) $request->query('sort', 'newest');
        match ($sort) {
            'oldest' => $query->orderBy('created_at'),
            'name' => $query->orderBy('display_name'),
            'size' => $query->orderByDesc('size_bytes'),
            default => $query->orderByDesc('created_at'),
        };

        $media = $query->paginate(24)->withQueryString();
        $viewMode = $request->query('view', 'grid') === 'list' ? 'list' : 'grid';
        $collections = \Illuminate\Support\Facades\Schema::hasColumn('cms_media', 'collection')
            ? CmsMedia::query()->distinct()->orderBy('collection')->pluck('collection')->filter()->values()
            : collect();

        return view('acp.media.index', compact('media', 'search', 'type', 'collection', 'collections', 'sort', 'viewMode'));
    }

    /**
     * JSON endpoint for the WYSIWYG editor media picker modal.
     */
    public function listJson(Request $request): JsonResponse
    {
        $query = CmsMedia::query()->orderByDesc('created_at');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('display_name', 'like', '%'.$search.'%')
                    ->orWhere('alt_text', 'like', '%'.$search.'%');
            });
        }

        $type = (string) $request->query('type', 'image');
        if (in_array($type, ['image', 'document'], true)) {
            $query->where('file_type', $type);
        }

        $items = $query->paginate(24);

        return response()->json([
            'items' => $items->getCollection()->map(fn (CmsMedia $m): array => $this->serializeMedia($m))->values(),
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
            'total' => $items->total(),
        ]);
    }

    public function upload(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'files' => ['nullable', 'array', 'max:20'],
            'files.*' => ['file', 'max:10240'],
            'file' => ['nullable', 'file', 'max:10240'],
        ]);

        /** @var list<UploadedFile> $uploadedFiles */
        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            $uploadedFiles = array_values((array) $request->file('files'));
        } elseif ($request->hasFile('file')) {
            $uploadedFiles = [$request->file('file')];
        }

        if ($uploadedFiles === []) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Keine Datei ausgewählt.'], 422);
            }

            return back()->withErrors(['files' => 'Bitte wähle mindestens eine Datei zum Hochladen aus.']);
        }

        $created = [];
        $errors = [];

        foreach ($uploadedFiles as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                $errors[] = 'Ungültiger Datei-Upload.';

                continue;
            }

            $res = $this->storeSingleFile($file);
            if (is_string($res)) {
                $errors[] = $file->getClientOriginalName().': '.$res;
            } else {
                $created[] = $res;
            }
        }

        if ($request->expectsJson()) {
            if ($created === [] && $errors !== []) {
                return response()->json(['message' => implode(' ', $errors), 'errors' => $errors], 422);
            }

            return response()->json([
                'uploaded' => array_map(fn (CmsMedia $m): array => $this->serializeMedia($m), $created),
                'errors' => $errors,
            ], 201);
        }

        if ($errors !== [] && $created === []) {
            return back()->withErrors(['files' => implode(' ', $errors)]);
        }

        $msg = count($created).' Datei(en) erfolgreich hochgeladen.';
        if ($errors !== []) {
            $msg .= ' Übersprungen: '.implode(' | ', $errors);
        }

        return redirect()->route('acp.media.index')->with('status', $msg);
    }

    public function update(Request $request, CmsMedia $media): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'display_name' => ['required', 'string', 'min:1', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
        ]);

        $media->update([
            'display_name' => trim($validated['display_name']),
            'alt_text' => ($validated['alt_text'] ?? null) !== null ? trim((string) $validated['alt_text']) : null,
            'caption' => ($validated['caption'] ?? null) !== null ? trim((string) $validated['caption']) : null,
        ]);

        AuditLog::record('admin', 'media.update', 'Medium „'.$media->display_name.'“ bearbeitet.', $media);

        if ($request->expectsJson()) {
            return response()->json(['media' => $this->serializeMedia($media->fresh())]);
        }

        return back()->with('status', 'Dateiinformationen für „'.$media->display_name.'“ gespeichert.');
    }

    /**
     * Replace the file binary of an existing CmsMedia item without losing its UUID/references,
     * bumping asset_version for cache-busting.
     */
    public function replace(Request $request, CmsMedia $media): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $origName = (string) $file->getClientOriginalName();
        $origExt = strtolower((string) pathinfo($origName, PATHINFO_EXTENSION));
        $blockedExts = ['php', 'phtml', 'php3', 'php4', 'php5', 'phar', 'sh', 'bash', 'exe', 'bat', 'cmd', 'com', 'js', 'mjs', 'html', 'htm', 'htaccess', 'jsp', 'asp', 'aspx', 'cgi', 'pl', 'py'];
        if (in_array($origExt, $blockedExts, true) || preg_match('/\.php\d*\./i', $origName)) {
            return back()->withErrors(['file' => 'Ausführbare oder sicherheitskritische Dateitypen sind nicht erlaubt.']);
        }

        $detectedMime = strtolower((string) $file->getMimeType());
        if ($detectedMime === 'text/xml' || $detectedMime === 'application/xml') {
            $rawPeek = (string) file_get_contents($file->getRealPath(), false, null, 0, 2048);
            if ($origExt === 'svg' && str_contains(strtolower($rawPeek), '<svg')) {
                $detectedMime = 'image/svg+xml';
            }
        }
        if (! isset(self::ALLOWED_MIMES[$detectedMime])) {
            return back()->withErrors(['file' => 'Dateityp nicht erlaubt (erkannt: '.$detectedMime.').']);
        }

        $spec = self::ALLOWED_MIMES[$detectedMime];
        $subDir = 'cms-media/'.gmdate('Y/m');
        $storedName = $media->uuid.'-v'.(((int) ($media->asset_version ?? 1)) + 1).'.'.$spec['ext'];
        $storedPath = $subDir.'/'.$storedName;
        $width = null;
        $height = null;
        $size = (int) $file->getSize();

        if ($detectedMime === 'image/svg+xml') {
            $sanitizedSvg = static::sanitizeSvg((string) file_get_contents($file->getRealPath()));
            if ($sanitizedSvg === null) {
                return back()->withErrors(['file' => 'SVG enthält unsichere Elemente und wurde abgelehnt.']);
            }
            Storage::disk('public')->put($storedPath, $sanitizedSvg);
            $size = strlen($sanitizedSvg);
        } else {
            if ($spec['type'] === 'image') {
                $info = @getimagesize($file->getRealPath());
                if (! is_array($info) || empty($info[0]) || empty($info[1])) {
                    return back()->withErrors(['file' => 'Bilddatei ist beschädigt oder kein gültiges Rasterbild.']);
                }
                $width = (int) $info[0];
                $height = (int) $info[1];
            }
            Storage::disk('public')->putFileAs($subDir, $file, $storedName);
        }

        $oldPath = $media->stored_path;
        $update = [
            'original_name' => mb_substr($origName, 0, 255),
            'stored_path' => $storedPath,
            'mime_type' => $detectedMime,
            'file_type' => $spec['type'],
            'size_bytes' => $size,
            'width' => $width,
            'height' => $height,
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('cms_media', 'asset_version')) {
            $update['asset_version'] = ((int) ($media->asset_version ?? 1)) + 1;
        }
        $media->update($update);

        if ($oldPath && $oldPath !== $storedPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        AuditLog::record('admin', 'media.replace', 'Datei für Medium „'.$media->display_name.'“ ohne Referenzverlust ersetzt.', $media);

        return back()->with('status', 'Datei für „'.$media->display_name.'“ wurde ersetzt (Referenzen bleiben erhalten).');
    }

    public function usages(CmsMedia $media): JsonResponse
    {
        return response()->json([
            'media_id' => $media->id,
            'usages' => $media->findUsages(),
        ]);
    }

    public function destroy(Request $request, CmsMedia $media): JsonResponse|RedirectResponse
    {
        $usages = $media->findUsages();
        if ($usages !== []) {
            $titles = implode(', ', array_slice(array_column($usages, 'title'), 0, 5));
            $msg = 'Datei wird noch verwendet und kann nicht gelöscht werden ('.count($usages).' Verwendung(en): '.$titles.').';

            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'usages' => $usages], 422);
            }

            return back()->withErrors(['media' => $msg]);
        }

        $name = $media->display_name;
        if (Storage::disk('public')->exists($media->stored_path)) {
            Storage::disk('public')->delete($media->stored_path);
        }
        $media->delete();

        AuditLog::record('admin', 'media.delete', 'Medium „'.$name.'“ gelöscht.');

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()->route('acp.media.index')->with('status', 'Medium „'.$name.'“ wurde gelöscht.');
    }

    protected function storeSingleFile(UploadedFile $file): CmsMedia|string
    {
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return 'Dateigröße überschreitet das Limit von 10 MB.';
        }

        // Block dangerous/executable extensions regardless of MIME spoofing
        $origName = (string) $file->getClientOriginalName();
        $origExt = strtolower((string) pathinfo($origName, PATHINFO_EXTENSION));
        $blockedExts = ['php', 'phtml', 'php3', 'php4', 'php5', 'phar', 'sh', 'bash', 'exe', 'bat', 'cmd', 'com', 'js', 'mjs', 'html', 'htm', 'htaccess', 'jsp', 'asp', 'aspx', 'cgi', 'pl', 'py'];
        if (in_array($origExt, $blockedExts, true) || preg_match('/\.php\d*\./i', $origName)) {
            return 'Ausführbare oder sicherheitskritische Dateitypen sind nicht erlaubt.';
        }

        // Verify actual file content MIME type via PHP finfo (never trust client MIME)
        $detectedMime = strtolower((string) $file->getMimeType());
        if ($detectedMime === 'text/xml' || $detectedMime === 'application/xml') {
            $rawPeek = (string) file_get_contents($file->getRealPath(), false, null, 0, 2048);
            if ($origExt === 'svg' && str_contains(strtolower($rawPeek), '<svg')) {
                $detectedMime = 'image/svg+xml';
            }
        }

        if (! isset(self::ALLOWED_MIMES[$detectedMime])) {
            return 'Dateityp nicht erlaubt (erkannt: '.$detectedMime.').';
        }

        $spec = self::ALLOWED_MIMES[$detectedMime];
        $uuid = (string) Str::uuid();
        $subDir = 'cms-media/'.gmdate('Y/m');
        $storedName = $uuid.'.'.$spec['ext'];
        $storedPath = $subDir.'/'.$storedName;

        $width = null;
        $height = null;

        if ($detectedMime === 'image/svg+xml') {
            $rawSvg = (string) file_get_contents($file->getRealPath());
            $sanitizedSvg = static::sanitizeSvg($rawSvg);
            if ($sanitizedSvg === null) {
                return 'SVG enthält unsichere Elemente (z. B. Skripte oder Event-Handler) und wurde abgelehnt.';
            }
            Storage::disk('public')->put($storedPath, $sanitizedSvg);
            $size = strlen($sanitizedSvg);
        } else {
            if ($spec['type'] === 'image') {
                $info = @getimagesize($file->getRealPath());
                if (! is_array($info) || empty($info[0]) || empty($info[1])) {
                    return 'Bilddatei ist beschädigt oder kein gültiges Rasterbild.';
                }
                $width = (int) $info[0];
                $height = (int) $info[1];
            }
            Storage::disk('public')->putFileAs($subDir, $file, $storedName);
        }

        $cleanDisplay = trim((string) pathinfo($origName, PATHINFO_FILENAME));
        if ($cleanDisplay === '') {
            $cleanDisplay = $storedName;
        }

        $media = CmsMedia::create([
            'uuid' => $uuid,
            'original_name' => mb_substr($origName, 0, 255),
            'display_name' => mb_substr($cleanDisplay, 0, 255),
            'stored_path' => $storedPath,
            'mime_type' => $detectedMime,
            'file_type' => $spec['type'],
            'size_bytes' => $size,
            'width' => $width,
            'height' => $height,
            'alt_text' => $spec['type'] === 'image' ? mb_substr($cleanDisplay, 0, 255) : null,
            'uploaded_by' => Auth::id(),
        ]);

        AuditLog::record('admin', 'media.upload', 'Medium „'.$media->display_name.'“ ('.$media->mime_type.') hochgeladen.', $media);

        return $media;
    }

    /**
     * Strict SVG validator & sanitizer: rejects scripts, foreignObject, event handlers, and unsafe URIs.
     */
    public static function sanitizeSvg(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '' || ! str_contains(strtolower($raw), '<svg')) {
            return null;
        }
        if (preg_match('/<(?:script|foreignObject|iframe|object|embed|applet|meta|link)\b/i', $raw)) {
            return null;
        }
        if (preg_match('/\bon[a-z]+\s*=/i', $raw)) {
            return null;
        }
        if (preg_match('/(?:javascript|vbscript|data\s*:\s*text\/html)\s*:/i', $raw)) {
            return null;
        }

        return $raw;
    }

    /**
     * @return array<string, mixed>
     */
    protected function serializeMedia(CmsMedia $m): array
    {
        return [
            'id' => $m->id,
            'uuid' => $m->uuid,
            'display_name' => $m->display_name,
            'original_name' => $m->original_name,
            'url' => $m->url(),
            'mime_type' => $m->mime_type,
            'file_type' => $m->file_type,
            'is_image' => $m->isImage(),
            'size_bytes' => $m->size_bytes,
            'human_size' => $m->humanSize(),
            'width' => $m->width,
            'height' => $m->height,
            'alt_text' => $m->alt_text ?? '',
            'caption' => $m->caption ?? '',
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }
}
