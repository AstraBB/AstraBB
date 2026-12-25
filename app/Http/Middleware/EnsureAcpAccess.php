<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAcpAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null || ! $user->canAccessAcp()) {
            abort(403, 'Kein Zugriff auf das Admin Control Panel (ACP).');
        }

        return $next($request);
    }
}
