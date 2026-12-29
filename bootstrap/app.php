<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\StaffOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\ShareCurrentUser::class,
            \App\Http\Middleware\ModalResponse::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'staff' => StaffOnly::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // A video bigger than PHP's post_max_size is rejected before the form is ever read.
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            if ($request->is('guide-videos*')) {
                return redirect()->route('videos.create', ['too_large' => 1]);
            }
        });
    })->create();
