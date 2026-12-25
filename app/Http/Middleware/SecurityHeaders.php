<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Auto-upgrade generated URLs to HTTPS when accessed securely (even if APP_URL/board_url still has http://)
        $isHttps = $request->isSecure()
            || strtolower((string) $request->header('X-Forwarded-Proto', '')) === 'https';

        if ($isHttps) {
            URL::forceScheme('https');

            $currentAppUrl = trim((string) config('app.url', ''));
            if (str_starts_with(strtolower($currentAppUrl), 'http://')) {
                $reqHost = strtolower($request->getHost());
                $cfgHost = strtolower((string) parse_url($currentAppUrl, PHP_URL_HOST));
                if ($cfgHost !== '' && $cfgHost === $reqHost) {
                    $upgraded = (string) preg_replace('#^http://#i', 'https://', $currentAppUrl);
                    config(['app.url' => $upgraded]);
                    URL::forceRootUrl($upgraded);
                }
            }
        }

        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($isHttps) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
