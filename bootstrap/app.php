<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->report(function (Throwable $e): bool {
            $refId = 'ERR-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
            $request = app()->bound('request') ? request() : null;

            if ($request instanceof Request) {
                $request->attributes->set('error_ref_id', $refId);
            }

            View::share('errorRefId', $refId);

            Log::channel('daily')->error("Kesalahan tak terduga [{$refId}]: {$e->getMessage()}", [
                'ref_id' => $refId,
                'user_id' => $request instanceof Request ? $request->user()?->id : null,
                'url' => $request instanceof Request ? $request->fullUrl() : null,
                'method' => $request instanceof Request ? $request->method() : null,
                'exception' => $e,
            ]);

            return false;
        });
    })->create();
