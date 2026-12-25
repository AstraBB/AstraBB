<?php

use App\Http\Middleware\ApplyStyleTemplatePack;
use App\Http\Middleware\EnsureAcpAccess;
use App\Http\Middleware\RedirectIfNotInstalled;
use App\Http\Middleware\RequireAcpPermission;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackUserActivity;
use App\Support\InstallerState;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SecurityHeaders::class,
            RedirectIfNotInstalled::class,
            TrackUserActivity::class,
            ApplyStyleTemplatePack::class,
        ]);

        $middleware->alias([
            'acp' => EnsureAcpAccess::class,
            'acp.perm' => RequireAcpPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! app()->runningUnitTests() && ! InstallerState::isInstalled() && ! $request->expectsJson()) {
                return redirect()->route('install.index');
            }

            return null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
