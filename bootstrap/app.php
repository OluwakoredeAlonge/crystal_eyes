<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'permission' => \App\Http\Middleware\EnsurePermission::class,
            'owner' => \App\Http\Middleware\EnsureOwner::class,
        ]);
        $middleware->web(append: [\App\Http\Middleware\EnforceAccountState::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A page (or its session) outlived the security token: send people somewhere useful with an explanation.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null; // Laravel turns a token mismatch into a 419; everything else keeps its normal page
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your session has expired.', 'code' => 'session_expired'], 419);
            }
            $keep = $request->except('password', 'password_confirmation', 'current_password', '_token');
            if ($request->is('login', 'register', 'forgot-password', 'reset-password')) {
                return redirect()->back(fallback: route('login'))->withInput($keep)
                    ->with('notice', 'This page had been open for a while, so we refreshed it. Please try again.');
            }

            return redirect()->route('login')->with('notice', 'Your session timed out for your security, so please sign in again. Nothing was lost.');
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
