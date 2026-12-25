<?php

namespace App\Http\Middleware;

use App\Models\Style;
use App\Support\InstallerState;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\View\FileViewFinder;
use Symfony\Component\HttpFoundation\Response;

class ApplyStyleTemplatePack
{
    public function handle(Request $request, Closure $next): Response
    {
        $finder = View::getFinder();
        if ($finder instanceof FileViewFinder) {
            $themesRoot = rtrim(str_replace('\\', '/', resource_path('views/themes')), '/');
            $cleanPaths = array_values(array_filter(
                $finder->getPaths(),
                fn (string $path): bool => ! str_starts_with(str_replace('\\', '/', $path), $themesRoot.'/')
            ));
            $finder->setPaths($cleanPaths);
            $finder->flush();

            // Never override ACP or Web-Installer templates so an admin can never be locked out
            if (! $request->is('acp', 'acp/*', 'install', 'install/*') && (app()->runningUnitTests() || InstallerState::isInstalled())) {
                try {
                    $style = Style::resolveActive();
                    $pack = $style?->templatePack();
                    if ($pack !== null) {
                        $themePath = resource_path('views/themes/'.$pack);
                        if (is_dir($themePath)) {
                            $finder->prependLocation($themePath);
                        }
                    }
                } catch (\Throwable) {
                    // Fallback silently to default templates if DB is unavailable
                }
            }
        }

        return $next($request);
    }
}
