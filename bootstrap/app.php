<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'tenant' => \App\Http\Middleware\TenantMiddleware::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'outreach/auto-find-email-free',
            'outreach/generate-template',
            'outreach/generate-ai-template',
            'dashboard/outreach/auto-find-email-free',
            'dashboard/outreach/generate-template',
            'dashboard/outreach/generate-ai-template',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
