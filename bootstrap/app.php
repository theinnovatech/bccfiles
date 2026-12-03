<?php

use App\Http\Middleware\BlockWritesDuringRestore;
use App\Http\Middleware\EnsureStaffOrPageAccess;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\RedirectToAdminSetup;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/');
        // Revision 12: reject writes while a database restore is running.
        $middleware->web(append: [
            BlockWritesDuringRestore::class,
            // First-time setup: no administrator account yet -> /setup.
            RedirectToAdminSetup::class,
        ]);
        // Check for first-time setup before the sign-in check, so every page goes to /setup.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: RedirectToAdminSetup::class,
        );
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'staff_or_page' => EnsureStaffOrPageAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
