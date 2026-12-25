<?php

namespace App\Http\Middleware;

use App\Support\InstallerState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfNotInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests()) {
            return $next($request);
        }

        if (! InstallerState::isInstalled() && ! $request->is('install*') && ! $request->is('up')) {
            return redirect()->route('install.index');
        }

        return $next($request);
    }
}
