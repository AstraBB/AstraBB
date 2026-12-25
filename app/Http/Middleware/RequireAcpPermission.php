<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireAcpPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::user();

        if ($user === null || ! $user->canAccessAcp() || ! $user->canPermission($permission)) {
            abort(403, 'Keine ausreichende Berechtigung ('.$permission.') für diesen ACP-Bereich.');
        }

        return $next($request);
    }
}
