<?php

use App\Http\Middleware\NormalizeLineEndings;
use DH\AuditorLaravel\Http\Middleware\LogViewerAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // the access log comes before the "web" group, as in the routes of the viewer: the middleware priority of
            // Laravel would otherwise move "auth" before it, and the refused requests would not be logged
            Route::middleware([
                ...(config('auditor.viewer.access_log.enabled') ? [LogViewerAccess::class] : []),
                'web',
                'auth',
                'can:viewAudit',
            ])->group(base_path('routes/audit.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // the textareas of the forms submit "\r\n": an untouched text must not be recorded as a change
        $middleware->web(append: NormalizeLineEndings::class);
        // the journal searches a value as typed: a stored text keeps its spaces (global middleware: no route yet)
        $middleware->trimStrings(except: [fn (Request $request): bool => $request->is('history')]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
