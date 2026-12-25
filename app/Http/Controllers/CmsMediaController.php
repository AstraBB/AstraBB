<?php

namespace App\Http\Controllers;

use App\Models\CmsMedia;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Publicly serves CMS media files by stable UUID with strict security headers
 * (no executable files in webroot, nosniff, sandbox CSP for SVG/PDF).
 */
class CmsMediaController extends Controller
{
    public function show(string $uuid): Response
    {
        $media = CmsMedia::query()->where('uuid', $uuid)->firstOrFail();

        if (! Storage::disk('public')->exists($media->stored_path)) {
            abort(404);
        }

        $fullPath = Storage::disk('public')->path($media->stored_path);

        $headers = [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ];

        // Force sandbox CSP on SVG and non-raster files to neutralize any embedded scripts
        if ($media->mime_type === 'image/svg+xml' || ! str_starts_with($media->mime_type, 'image/')) {
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
        }

        return response()->file($fullPath, $headers);
    }
}
